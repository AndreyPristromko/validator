<?php

declare(strict_types=1);

namespace App\TextAnalysis\Application\Command;

use App\TextAnalysis\Infrastructure\Http\SymfonyExternalHttpClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:test-webhook',
    description: 'Test webhook endpoint with POST request'
)]
class TestWebhookCommand extends Command
{
    private const WEBHOOK_URL = 'https://webhook.site/c218e7a5-e47b-4706-830e-50168516c865';

    public function __construct(
        private readonly SymfonyExternalHttpClient $httpClient
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Testing Webhook Endpoint');

        try {
            $testData = [
                'test_id' => uniqid('test_', true),
                'timestamp' => (new \DateTimeImmutable())->format('c'),
                'message' => 'This is a test message from QolioAIValidation service',
                'metadata' => [
                    'service' => 'QolioAIValidation',
                    'version' => '1.0.0',
                    'environment' => $_ENV['APP_ENV'] ?? 'dev'
                ]
            ];

            $io->info('Sending test request to: ' . self::WEBHOOK_URL);
            $io->writeln('Request body:');
            $io->writeln(json_encode($testData, JSON_PRETTY_PRINT));

            $response = $this->httpClient->post(self::WEBHOOK_URL, [
                'json' => $testData,
                'headers' => [
                    'Content-Type' => 'application/json'
                ]
            ]);

            $io->success('Request sent successfully!');
            $io->writeln('Response:');
            $io->writeln(json_encode($response, JSON_PRETTY_PRINT));

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Error sending request: ' . $e->getMessage());
            $io->writeln('Stack trace:');
            $io->writeln($e->getTraceAsString());

            return Command::FAILURE;
        }
    }
} 