<?php

declare(strict_types=1);

namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:clear-test-data',
    description: 'Очищает тестовые данные из базы данных'
)]
class ClearTestDataCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Принудительное удаление без подтверждения')
            ->setHelp('
Эта команда удаляет все тестовые данные из таблиц:
- validation_jobs
- communications  
- criteria

Используйте после завершения стресс-тестирования.

Примеры:
  php bin/console app:clear-test-data
  php bin/console app:clear-test-data --force
            ');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = $input->getOption('force');

        $io->title('🧹 Очистка тестовых данных');

        try {
            // Получаем статистику перед удалением
            $stats = $this->getStatistics();
            
            $io->section('Текущее состояние базы данных:');
            $io->table(
                ['Таблица', 'Количество записей'],
                [
                    ['ValidationJobs', $stats['validation_jobs']],
                    ['Communications', $stats['communications']],
                    ['Criteria', $stats['criteria']],
                ]
            );

            if ($stats['validation_jobs'] === 0 && $stats['communications'] === 0 && $stats['criteria'] === 0) {
                $io->info('База данных уже пуста');
                return Command::SUCCESS;
            }

            if (!$force && !$io->confirm('Удалить все тестовые данные?', false)) {
                $io->info('Очистка отменена');
                return Command::SUCCESS;
            }

            // Удаляем данные в правильном порядке (из-за foreign keys)
            $io->text('Удаление Criteria...');
            $criteriaDeleted = $this->entityManager->createQuery(
                'DELETE FROM App\Thread\Domain\Entity\Criterion'
            )->execute();

            $io->text('Удаление Communications...');
            $communicationsDeleted = $this->entityManager->createQuery(
                'DELETE FROM App\Thread\Domain\Entity\Communication'
            )->execute();

            $io->text('Удаление ValidationJobs...');
            $jobsDeleted = $this->entityManager->createQuery(
                'DELETE FROM App\Thread\Domain\Entity\ValidationJob'
            )->execute();

            $io->success('✅ Тестовые данные успешно удалены');
            $io->table(
                ['Удалено', 'Количество'],
                [
                    ['ValidationJobs', $jobsDeleted],
                    ['Communications', $communicationsDeleted],
                    ['Criteria', $criteriaDeleted],
                ]
            );

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('❌ Ошибка при очистке данных: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function getStatistics(): array
    {
        return [
            'validation_jobs' => (int) $this->entityManager->createQuery(
                'SELECT COUNT(vj.id) FROM App\Thread\Domain\Entity\ValidationJob vj'
            )->getSingleScalarResult(),
            
            'communications' => (int) $this->entityManager->createQuery(
                'SELECT COUNT(c.id) FROM App\Thread\Domain\Entity\Communication c'
            )->getSingleScalarResult(),
            
            'criteria' => (int) $this->entityManager->createQuery(
                'SELECT COUNT(cr.id) FROM App\Thread\Domain\Entity\Criterion cr'
            )->getSingleScalarResult(),
        ];
    }
}
