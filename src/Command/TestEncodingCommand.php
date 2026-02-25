<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Psr\Log\LoggerInterface;

class TestEncodingCommand extends Command
{
    protected static $defaultName = 'app:test-encoding';

    public function __construct(
        private readonly LoggerInterface $logger
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Проверяем настройки PHP
        $io->writeln('PHP Settings:');
        $io->writeln('default_charset: ' . ini_get('default_charset'));
        $io->writeln('mbstring.internal_encoding: ' . ini_get('mbstring.internal_encoding'));
        $io->writeln('mbstring.http_output: ' . ini_get('mbstring.http_output'));
        
        // Тестовое сообщение
        $message = 'Тестовое сообщение на русском языке';
        
        // Логируем напрямую
        $this->logger->info($message);
        
        // Логируем через mb_convert_encoding
        $this->logger->info(mb_convert_encoding($message, 'UTF-8', 'UTF-8'));
        
        // Логируем через json_encode/decode
        $this->logger->info(json_decode(json_encode($message, JSON_UNESCAPED_UNICODE)));
        
        return Command::SUCCESS;
    }
} 