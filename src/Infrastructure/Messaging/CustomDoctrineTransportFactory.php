<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;
use Symfony\Component\Messenger\Transport\TransportFactoryInterface;
use Symfony\Component\Messenger\Transport\TransportInterface;

class CustomDoctrineTransportFactory implements TransportFactoryInterface
{
    private Connection $connection;
    private SerializerInterface $serializer;

    public function __construct(
        Connection $connection,
        SerializerInterface $serializer
    ) {
        $this->connection = $connection;
        $this->serializer = $serializer;
    }

    public function createTransport(string $dsn, array $options, SerializerInterface $serializer): TransportInterface
    {
        return new CustomDoctrineTransport(
            $this->connection,
            $this->serializer,
            $options
        );
    }

    public function supports(string $dsn, array $options): bool
    {
        return str_starts_with($dsn, 'custom-doctrine://');
    }
} 