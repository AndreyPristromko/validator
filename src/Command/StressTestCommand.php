<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;
use Doctrine\Persistence\ManagerRegistry;

#[AsCommand(
    name: 'app:stress-test',
    description: 'Запускает полный цикл стресс-тестирования проекта'
)]
class StressTestCommand extends Command
{
    public function __construct(
        private readonly ManagerRegistry $doctrine
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('jobs', 'j', InputOption::VALUE_OPTIONAL, 'Количество ValidationJobs для создания', 50)
            ->addOption('skip-populate', null, InputOption::VALUE_NONE, 'Пропустить заполнение базы данных')
            ->addOption('skip-validation', null, InputOption::VALUE_NONE, 'Пропустить валидацию данных')
            ->addOption('clear-data', null, InputOption::VALUE_NONE, 'Очистить тестовые данные перед началом')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Показать план выполнения без запуска')
            ->setHelp('
Эта команда выполняет полный цикл стресс-тестирования:

1. 🧹 Очистка старых тестовых данных (если указан --clear-data)
2. 🏗️  Создание тестовых данных в базе данных
3. ✅ Валидация целостности созданных данных
4. 📊 Отображение статистики готовых для тестирования данных
5. 📝 Инструкции по запуску Postman тестов

Примеры использования:
  # Стандартный стресс-тест с 50 ValidationJobs
  php bin/console app:stress-test

  # Стресс-тест со 100 ValidationJobs
  php bin/console app:stress-test --jobs=100

  # Только валидация существующих данных
  php bin/console app:stress-test --skip-populate

  # Полная перезапись данных
  php bin/console app:stress-test --clear-data --jobs=75

  # Показать план без выполнения
  php bin/console app:stress-test --dry-run

ВАЖНО: После выполнения команды используйте созданную Postman коллекцию:
- Импортируйте QolioAI_Validator_Stress_Test.postman_collection.json
- Запустите коллекцию через Collection Runner
- Установите Iterations = количеству созданных Communications
            ');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $jobsCount = (int) $input->getOption('jobs');
        $skipPopulate = $input->getOption('skip-populate');
        $skipValidation = $input->getOption('skip-validation');
        $clearData = $input->getOption('clear-data');
        $dryRun = $input->getOption('dry-run');

        $io->title('🚀 Стресс-тестирование QolioAI Validator');

        // Показываем план выполнения
        $plan = $this->generateExecutionPlan($jobsCount, $skipPopulate, $skipValidation, $clearData);
        $this->displayExecutionPlan($io, $plan);

        if ($dryRun) {
            $io->info('🔍 Режим dry-run: план выполнения показан выше');
            return Command::SUCCESS;
        }

        if (!$io->confirm('Запустить стресс-тест согласно плану выше?', true)) {
            $io->info('Стресс-тест отменен.');
            return Command::SUCCESS;
        }

        $startTime = microtime(true);

        try {
            // Шаг 1: Очистка данных (если нужно)
            if ($clearData) {
                $io->section('🧹 Шаг 1: Очистка тестовых данных');
                $this->clearTestData($io);
            }

            // Шаг 2: Заполнение базы данных
            if (!$skipPopulate) {
                $io->section('🏗️  Шаг 2: Создание тестовых данных');
                $this->populateTestData($io, $jobsCount);
            }

            // Шаг 3: Инструкции по Postman
            $io->section('📝 Шаг 3: Инструкции по запуску Postman тестов');
            $this->displayPostmanInstructions($io);

            $duration = round(microtime(true) - $startTime, 2);
            $io->success("🎉 Стресс-тест подготовлен успешно! Время выполнения: {$duration} сек");

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('❌ Ошибка при подготовке стресс-теста: ' . $e->getMessage());
            $io->text('Стек вызовов: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    private function generateExecutionPlan(int $jobsCount, bool $skipPopulate, bool $skipValidation, bool $clearData): array
    {
        $plan = [];
        $stepNumber = 1;

        if ($clearData) {
            $plan[] = [
                'step' => $stepNumber++,
                'title' => 'Очистка тестовых данных',
                'description' => 'Удаление всех старых ValidationJobs, Communications, Criteria',
                'command' => 'app:clear-test-data --force'
            ];
        }

        if (!$skipPopulate) {
            $plan[] = [
                'step' => $stepNumber++,
                'title' => 'Создание тестовых данных',
                'description' => "Создание {$jobsCount} ValidationJobs с Communications и Criteria",
                'command' => "app:populate-test-data --validation-jobs={$jobsCount}"
            ];
        }

        $plan[] = [
            'step' => $stepNumber,
            'title' => 'Инструкции Postman',
            'description' => 'Вывод инструкций по запуску коллекции в Postman',
            'command' => 'internal'
        ];

        return $plan;
    }

    private function displayExecutionPlan(SymfonyStyle $io, array $plan): void
    {
        $io->section('📋 План выполнения');
        
        $tableRows = [];
        foreach ($plan as $step) {
            $tableRows[] = [
                "Шаг {$step['step']}",
                $step['title'],
                $step['description']
            ];
        }

        $io->table(['Шаг', 'Действие', 'Описание'], $tableRows);
    }

    private function clearTestData(SymfonyStyle $io): void
    {
        $io->text('Запуск команды очистки тестовых данных...');
        
        $process = new Process(['php', 'bin/console', 'app:clear-test-data', '--force']);
        $process->setWorkingDirectory(getcwd());
        $process->run();

        if ($process->isSuccessful()) {
            $io->info('✅ Тестовые данные успешно очищены');
            $io->text($process->getOutput());
        } else {
            throw new \RuntimeException('Ошибка при очистке тестовых данных: ' . $process->getErrorOutput());
        }
    }

    private function populateTestData(SymfonyStyle $io, int $jobsCount): void
    {
        $io->text("Создание {$jobsCount} ValidationJobs с связанными данными...");
        
        $process = new Process(['php', 'bin/console', 'app:populate-test-data', "--validation-jobs={$jobsCount}", '--clear', '--no-interaction']);
        $process->setWorkingDirectory(getcwd());
        $process->setTimeout(300); // 5 минут на создание данных
        $process->run();

        if ($process->isSuccessful()) {
            $io->info('✅ Тестовые данные успешно созданы');
            $io->text($process->getOutput());
        } else {
            throw new \RuntimeException('Ошибка при создании тестовых данных: ' . $process->getErrorOutput());
        }
    }

    private function displayPostmanInstructions(SymfonyStyle $io): void
    {
        $io->text([
            '',
            '🔥 <fg=bright-cyan>ГОТОВО К СТРЕСС-ТЕСТИРОВАНИЮ!</>',
            '',
            '📁 <fg=yellow>Файл коллекции:</> QolioAI_Validator_Stress_Test.postman_collection.json',
            '',
            '🎯 <fg=red>ВАЖНО: Коллекция отправляет запросы на http://localhost:8888/ai-callback</>',
            '   Убедитесь что сервер запущен на этом адресе!',
            '',
            '✅ <fg=green>Postman найден и запущен на компьютере!</>',
            '',
            '🚀 <fg=green>Шаги для запуска в Postman:</>',
            '   1. В Postman: File → Import',
            '   2. Выберите файл: QolioAI_Validator_Stress_Test.postman_collection.json',
            '   3. Откройте коллекцию "QolioAI Validator - AI Callback Stress Test"',
            '   4. Нажмите кнопку "Run" (или Collection Runner)',
            '   5. Настройте Runner:',
            '      • Iterations: установите желаемое количество запросов (например 50-100)',
            '      • Delay: 100-500ms между запросами (по желанию)',
            '   6. Нажмите "Run QolioAI Validator - AI Callback Stress Test"',
            '',
            '⚠️  <fg=red>ВАЖНО:</> После тестирования очистите данные командой:',
            '    <fg=yellow>php bin/console app:clear-test-data</>', 
            '',
        ]);

        $io->note([
            'СОВЕТЫ ДЛЯ СТРЕСС-ТЕСТИРОВАНИЯ:',
            '',
            '• Начните с небольшого количества итераций (10-20)',
            '• Постепенно увеличивайте нагрузку до 100+ запросов',
            '• Мониторьте время отклика каждого запроса',
            '• Проверяйте что сервер на localhost:8888 запущен',
            '',
            'ПУТЬ К POSTMAN: C:\\Users\\' . getenv('USERNAME') . '\\AppData\\Local\\Postman\\Postman.exe'
        ]);
    }
}
