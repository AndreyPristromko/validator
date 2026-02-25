<?php

declare(strict_types=1);

namespace App\TextAnalysis\Application\Command;

use App\TextAnalysis\Domain\Service\ThreadService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:test-thread-service',
    description: 'Test ThreadService functionality',
)]
class TestThreadServiceCommand extends Command
{
    public function __construct(
        private readonly ThreadService $threadService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('threadId', InputArgument::REQUIRED, 'Thread ID to fetch')
            ->addArgument('delayKey', InputArgument::REQUIRED, 'Delay Key for the request')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $threadId = $input->getArgument('threadId');
        $delayKey = $input->getArgument('delayKey');

        try {
            $io->info(sprintf('Fetching thread with ID: %s', $threadId));
            $result = $this->threadService->fetchThread($threadId, $delayKey);
            
            $io->success('Thread fetched successfully!');
            $io->writeln('Response:');
            $io->writeln(json_encode($result, JSON_PRETTY_PRINT));
            
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error(sprintf('Error fetching thread: %s', $e->getMessage()));
            return Command::FAILURE;
        }
    }
} 