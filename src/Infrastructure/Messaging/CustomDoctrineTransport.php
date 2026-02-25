<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;
use Symfony\Component\Messenger\Exception\TransportException;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;
use Symfony\Component\Messenger\Transport\TransportInterface;
use Symfony\Component\Messenger\Transport\Receiver\ListableReceiverInterface;
use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use App\TextAnalysis\Application\Messaging\AnalysisMessage;
use Symfony\Component\Serializer\SerializerInterface as SymfonySerializerInterface;

class CustomDoctrineTransport implements TransportInterface, ListableReceiverInterface, MessageCountAwareInterface
{
    private Connection $connection;
    private SerializerInterface $serializer;
    private array $options;

    public function __construct(
        Connection $connection,
        SerializerInterface $serializer,
        array $options = []
    ) {
        $this->connection = $connection;
        $this->serializer = $serializer;
        $this->options = array_merge([
            'table_name' => 'messages',
            'queue_name' => 'default',
            'redeliver_timeout' => 3600,
            'auto_setup' => true,
        ], $options);
    }

    public function get(): iterable
    {
        try {
            $this->connection->beginTransaction();

            $queryBuilder = $this->connection->createQueryBuilder();
            $queryBuilder
                ->select('*')
                ->from('messages')
                ->where('is_validated = false')
                ->orderBy('created_at', 'ASC')
                ->setMaxResults(1);

            $message = $this->connection->fetchAssociative(
                $queryBuilder->getSQL(),
                $queryBuilder->getParameters(),
                $queryBuilder->getParameterTypes()
            );

            if (!$message) {
                $this->connection->commit();
                return [];
            }

            $this->connection->commit();

            return [$this->decode([
                'body' => $message['data'],
                'headers' => [
                    'type' => 'App\TextAnalysis\Application\Messaging\AnalysisMessage'
                ]
            ])];
        } catch (\Exception $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            throw new TransportException($e->getMessage(), 0, $e);
        }
    }

    public function ack(Envelope $envelope): void
    {
        // Ничего не делаем, сообщение остается в очереди
        return;
    }

    public function reject(Envelope $envelope): void
    {
        // Ничего не делаем, сообщение остается в очереди
        return;
    }

    public function send(Envelope $envelope): Envelope
    {
        try {
            $encodedMessage = $this->encode($envelope);
            
            $this->connection->insert(
                'messages',
                [
                    'data' => $encodedMessage['body'],
                    'created_at' => new \DateTime(),
                    'is_validated' => false
                ],
                [
                    'data' => Types::JSON,
                    'created_at' => Types::DATETIME_MUTABLE,
                    'is_validated' => Types::BOOLEAN
                ]
            );
        } catch (\Exception $e) {
            throw new TransportException($e->getMessage(), 0, $e);
        }

        return $envelope;
    }

    private function encode(Envelope $envelope): array
    {
        $message = $envelope->getMessage();
        $data = [
            'body' => json_encode($message->getRawAnalysisData()),
            'headers' => [
                'type' => get_class($message)
            ]
        ];
        return $data;
    }

    private function decode(array $encodedMessage): Envelope
    {
        try {
            $data = json_decode($encodedMessage['body'], true);
            $message = new AnalysisMessage($data);
            return new Envelope($message);
        } catch (\Exception $e) {
            throw new MessageDecodingFailedException('Failed to decode message', 0, $e);
        }
    }

    private function getMessageId(Envelope $envelope): ?int
    {
        $stamps = $envelope->all();
        foreach ($stamps as $stampList) {
            foreach ($stampList as $stamp) {
                if ($stamp instanceof \Symfony\Component\Messenger\Stamp\TransportMessageIdStamp) {
                    return $stamp->getId();
                }
            }
        }
        return null;
    }

    public function all(int $limit = null): iterable
    {
        $queryBuilder = $this->connection->createQueryBuilder();
        $queryBuilder
            ->select('*')
            ->from('messages')
            ->orderBy('created_at', 'ASC');

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        $messages = $this->connection->fetchAllAssociative(
            $queryBuilder->getSQL(),
            $queryBuilder->getParameters(),
            $queryBuilder->getParameterTypes()
        );

        $envelopes = [];
        foreach ($messages as $message) {
            $envelopes[] = $this->decode([
                'body' => $message['data'],
                'headers' => [
                    'type' => 'App\TextAnalysis\Application\Messaging\AnalysisMessage'
                ]
            ]);
        }

        return $envelopes;
    }

    public function find(mixed $id): ?Envelope
    {
        $row = $this->connection->fetchAssociative(
            sprintf('SELECT * FROM %s WHERE id = ?', $this->options['table_name']),
            [$id]
        );

        if (!$row) {
            return null;
        }

        return $this->decode([
            'body' => $row['data'],
            'headers' => [
                'Content-Type' => 'application/json',
                'X-Message-Stamp-Symfony\Component\Messenger\Stamp\TransportMessageIdStamp' => json_encode(['id' => $row['id']]),
            ],
        ]);
    }

    public function getMessageCount(): int
    {
        try {
            return (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM ' . $this->options['table_name'] . ' WHERE is_validated = false'
            );
        } catch (Exception $e) {
            throw new TransportException($e->getMessage(), 0, $e);
        }
    }
} 