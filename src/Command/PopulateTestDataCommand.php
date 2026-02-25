<?php

declare(strict_types=1);

namespace App\Command;

use App\Thread\Domain\Constant\CommunicationStatus;
use App\Thread\Domain\Constant\CriterionStatus;
use App\Thread\Domain\Constant\ValidationJobStatus;
use App\Thread\Domain\Entity\Communication;
use App\Thread\Domain\Entity\Criterion;
use App\Thread\Domain\Entity\ValidationJob;
use Doctrine\ORM\EntityManagerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:populate-test-data',
    description: 'Заполняет БД тестовыми данными для стресс-тестирования'
)]
class PopulateTestDataCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('communications', 'c', InputOption::VALUE_OPTIONAL, 'Количество Communication записей для создания', 100)
            ->addOption('criteria', 'r', InputOption::VALUE_OPTIONAL, 'Количество Criterion записей на communication', 6)
            ->addOption('clear', null, InputOption::VALUE_NONE, 'Очистить таблицы перед заполнением')
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Пропустить подтверждение и выполнить автоматически')
            ->setHelp('
Эта команда создает тестовые данные в БД для стресс-тестирования:
- ValidationJob + Communication (1:1) - по одному ValidationJob на каждую Communication
- По 6 Criteria на каждую communication (статус: awaiting_ai_callback)
- Prompt IDs критериев совпадают с ключами в rules ValidationJob

Примеры использования:
  php bin/console app:populate-test-data -c 2    # 2 пары ValidationJob+Communication
  php bin/console app:populate-test-data --validation-jobs=50 
  php bin/console app:populate-test-data --clear
            ');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Получаем только количество коммуникаций - остальное автоматически
        $communicationsCount = (int) $input->getOption('communications');
        $criteriaPerCommunication = (int) $input->getOption('criteria');
        $shouldClear = $input->getOption('clear');
        $force = $input->getOption('force');

        $totalCriteria = $communicationsCount * $criteriaPerCommunication;

        if (!$force) {
            $io->title('Заполнение БД тестовыми данными');
            $io->table(
                ['Параметр', 'Значение'],
                [
                    ['Communications', $communicationsCount],
                    ['ValidationJobs', $communicationsCount . ' (1:1 с Communications)'],
                    ['Criteria (на communication)', $criteriaPerCommunication],
                    ['Criteria (всего)', $totalCriteria],
                    ['Очистка таблиц', $shouldClear ? 'Да' : 'Нет'],
                ]
            );

            if (!$io->confirm('Продолжить заполнение данными?', true)) {
                $io->info('❌ Операция отменена');
                return Command::SUCCESS;
            }
        }

        try {
            if ($shouldClear) {
                $this->clearTables($io);
            }

            // Создаем пары ValidationJob+Communication (1:1)
            $communications = $this->createValidationJobsAndCommunications($communicationsCount, $io);
            
            // Создаем критерии для всех коммуникаций
            $this->createCriteria($communications, $criteriaPerCommunication, $io);
            
            // ВАЖНО: Обновляем rules в ValidationJob на основе созданных Criterion
            $this->updateValidationJobRules($io);

            $io->success(sprintf(
                '✅ Успешно создано: %d ValidationJobs, %d Communications, %d Criteria',
                $communicationsCount,
                $communicationsCount,
                $totalCriteria
            ));

            // Показываем статистику
            $this->showStatistics($io);

            // Автоматически обновляем Postman коллекцию
            $this->updatePostmanCollection($io);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('❌ Ошибка при заполнении данных: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Создает пары ValidationJob+Communication (1:1 соотношение)
     */
    private function createValidationJobsAndCommunications(int $count, SymfonyStyle $io): array
    {
        $io->section("🏗️  Создание {$count} пар ValidationJob+Communication");
        $progressBar = $io->createProgressBar($count);
        
        $communicationIds = []; // Сохраняем только ID
        $batchSize = 20;

        for ($i = 1; $i <= $count; $i++) {
            // Создаем ValidationJob
            $validationJob = new ValidationJob();
            $validationJob->setStatus('awaiting_ai_completion');
            
            // Создаем пустую структуру rules - заполним позже на основе реальных Criterion
            $rules = [
                'questions_count' => 0, // Обновим позже
                'answer_rules' => [] // Заполним после создания Criterion
            ];
            
            $validationJob->setRules($rules);
            $this->entityManager->persist($validationJob);

            // Создаем Communication для этого ValidationJob
            $communication = new Communication();
            $communication->setValidationJobId($validationJob->getId());
            $communication->setAnalyzeJobId(Uuid::uuid4());
            $communication->setSpeechId((string) Uuid::uuid4()); // Обязательное поле speech_id
            $communication->setCallBackUrl('http://localhost:8888/ai-callback'); // Обязательное поле call_back_url
            $communication->setSystemPrompt('Тестовый системный промпт для валидации'); // Обязательное поле system_prompt
            $communication->setStatus(CommunicationStatus::AWAITING_AI_COMPLETION);
            $communication->setConversation($this->generateTestConversation());
            $this->entityManager->persist($communication);

            // Сохраняем только ID для последующей загрузки
            $communicationIds[] = $communication->getId();

            if ($i % $batchSize === 0) {
                $this->entityManager->flush();
                $this->entityManager->clear();
                $progressBar->advance($batchSize);
            }
        }

        // Flush оставшихся
        if ($count % $batchSize !== 0) {
            $this->entityManager->flush();
            $progressBar->advance($count % $batchSize);
        }

        $progressBar->finish();
        $io->newLine(2);
        
        // Перезагружаем Communications из БД по ID
        $communications = [];
        foreach ($communicationIds as $id) {
            $communication = $this->entityManager->find(Communication::class, $id);
            if ($communication) {
                $communications[] = $communication;
            }
        }
        
        return $communications;
    }

    private function clearTables(SymfonyStyle $io): void
    {
        $io->section('🧹 Очистка таблиц');
        
        // Очищаем в правильном порядке (с учетом FK)
        $this->entityManager->createQuery('DELETE FROM App\Thread\Domain\Entity\Criterion')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Thread\Domain\Entity\Communication')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Thread\Domain\Entity\ValidationJob')->execute();
        
        $io->info('✅ Таблицы очищены');
    }

    private function createCriteria(array $communications, int $criteriaPerCommunication, SymfonyStyle $io): void
    {
        $totalCriteria = count($communications) * $criteriaPerCommunication;
        $io->section("📋 Создание {$totalCriteria} Criterion записей");
        $progressBar = $io->createProgressBar($totalCriteria);
        
        $batchSize = 50;
        $processed = 0;

        foreach ($communications as $commIndex => $communication) {
            // Создаем критерии с уникальными prompt_id
            for ($i = 0; $i < $criteriaPerCommunication; $i++) {
                $criterion = new Criterion();
                $criterion->setCommunicationId($communication->getId());
                $criterion->setStatus(CriterionStatus::AWAITING_AI_CALLBACK);
                $criterion->setSystemPrompt($this->generateCriterionPrompt($i + 1));
                
                // Генерируем уникальный prompt_id для каждого критерия
                $promptId = $this->generatePromptId($commIndex + 1, $i + 1);
                $criterion->setPromptId($promptId);
                
                // Пока не заполняем ai_response и result - они будут заполнены при реальном тестировании
                $criterion->setAiResponse(null);
                $criterion->setResult(null);

                $this->entityManager->persist($criterion);
                $processed++;

                if ($processed % $batchSize === 0) {
                    $this->entityManager->flush();
                    $this->entityManager->clear();
                    // Перезагружаем communication так как entityManager был cleared
                    $communication = $this->entityManager->find(Communication::class, $communication->getId());
                    $progressBar->advance($batchSize);
                }
            }
        }

        // Flush оставшихся
        if ($processed % $batchSize !== 0) {
            $this->entityManager->flush();
            $progressBar->advance($processed % $batchSize);
        }

        $progressBar->finish();
        $io->newLine(2);
    }

    /**
     * Обновляет ValidationJob.rules на основе реально созданных Criterion записей
     */
    private function updateValidationJobRules(SymfonyStyle $io): void
    {
        $io->section('🔄 Обновление ValidationJob.rules на основе созданных Criterion');
        
        // Получаем все ValidationJob с их Communication и Criterion
        $query = $this->entityManager->createQuery(
            'SELECT vj.id as validation_job_id, c.id as communication_id, cr.prompt_id
             FROM App\Thread\Domain\Entity\ValidationJob vj
             JOIN App\Thread\Domain\Entity\Communication c WITH c.validation_job_id = vj.id
             JOIN App\Thread\Domain\Entity\Criterion cr WITH cr.communication_id = c.id
             ORDER BY vj.id, cr.prompt_id'
        );
        $result = $query->getArrayResult();

        if (empty($result)) {
            $io->warning('⚠️ Не найдено данных для обновления ValidationJob.rules');
            return;
        }

        // Группируем prompt_id по validation_job_id
        $jobRulesData = [];
        foreach ($result as $row) {
            $jobId = (string) $row['validation_job_id']; // Приводим UUID к строке
            if (!isset($jobRulesData[$jobId])) {
                $jobRulesData[$jobId] = [];
            }
            $jobRulesData[$jobId][] = $row['prompt_id'];
        }

        $progressBar = $io->createProgressBar(count($jobRulesData));
        $updated = 0;

        foreach ($jobRulesData as $jobIdString => $promptIds) {
            // Преобразуем строку обратно в UUID для поиска
            $jobId = Uuid::fromString($jobIdString);
            $validationJob = $this->entityManager->find(ValidationJob::class, $jobId);
            if (!$validationJob) {
                continue;
            }

            // Создаем answer_rules на основе реальных prompt_id
            $answerRules = [];
            foreach ($promptIds as $index => $promptId) {
                $answerRules[$promptId] = $this->generateAnswerRule($index + 1);
            }

            // Обновляем rules
            $rules = [
                'questions_count' => count($promptIds),
                'answer_rules' => $answerRules
            ];
            
            $validationJob->setRules($rules);
            $this->entityManager->persist($validationJob);
            $updated++;
            
            if ($updated % 10 === 0) {
                $this->entityManager->flush();
                $progressBar->advance(10);
            }
        }

        // Flush оставшихся
        if ($updated % 10 !== 0) {
            $this->entityManager->flush();
            $progressBar->advance($updated % 10);
        }

        $progressBar->finish();
        $io->newLine(2);
        $io->success("✅ Обновлено {$updated} ValidationJob.rules на основе реальных Criterion");
    }

    private function generateTestConversation(): string
    {
        $conversations = [
            "Здравствуйте! Как дела? Расскажите о вашем опыте работы.",
            "Добро пожаловать на собеседование. Почему вы выбрали нашу компанию?",
            "Опишите ваши сильные и слабые стороны как специалиста.",
            "Какие у вас планы на ближайшие 5 лет карьерного развития?",
            "Расскажите о самом сложном проекте в вашей практике.",
            "Как вы решаете конфликтные ситуации в команде?",
            "Какие технологии вы изучаете в настоящее время?",
            "Что мотивирует вас в работе больше всего?",
            "Опишите идеальную рабочую среду для вас.",
            "Какой ваш подход к изучению новых технологий?"
        ];
        
        return $conversations[array_rand($conversations)] . ' (Тестовые данные для стресс-теста)';
    }

    private function generateSystemPrompt(): string
    {
        return "Вы - AI ассистент для анализа собеседований. Оцените ответы кандидата по следующим критериям:\n" .
               "1. Профессиональные навыки\n" .
               "2. Коммуникативные способности\n" .
               "3. Мотивация\n" .
               "4. Соответствие позиции\n" .
               "5. Потенциал развития\n" .
               "Дайте оценку от 1 до 10 и подробное обоснование. (Тестовый системный промпт)";
    }

    private function generateCriterionPrompt(int $index): string
    {
        $prompts = [
            "Оцените профессиональные навыки кандидата на основе его ответов",
            "Проанализируйте коммуникативные способности и умение формулировать мысли",
            "Определите уровень мотивации и заинтересованности в позиции",
            "Оцените соответствие опыта кандидата требованиям вакансии",
            "Проанализируйте потенциал для роста и обучения",
            "Оцените способность работать в команде",
            "Определите уровень стрессоустойчивости",
            "Проанализируйте лидерские качества",
            "Оцените креативность и нестандартное мышление",
            "Определите культурное соответствие компании"
        ];
        
        $promptIndex = ($index - 1) % count($prompts);
        return $prompts[$promptIndex] . " (Критерий #$index для тестирования)";
    }

    private function showStatistics(SymfonyStyle $io): void
    {
        $io->section('📊 Статистика данных в БД');
        
        $validationJobsCount = $this->entityManager->createQuery(
            'SELECT COUNT(vj.id) FROM App\Thread\Domain\Entity\ValidationJob vj'
        )->getSingleScalarResult();
        
        $communicationsCount = $this->entityManager->createQuery(
            'SELECT COUNT(c.id) FROM App\Thread\Domain\Entity\Communication c'
        )->getSingleScalarResult();
        
        $criteriaCount = $this->entityManager->createQuery(
            'SELECT COUNT(cr.id) FROM App\Thread\Domain\Entity\Criterion cr'
        )->getSingleScalarResult();

        $io->table(
            ['Таблица', 'Количество записей'],
            [
                ['validation_jobs', $validationJobsCount],
                ['communications', $communicationsCount],
                ['criteria', $criteriaCount],
            ]
        );

        // Показываем примеры ID для использования в Postman
        $io->section('🎯 Примеры данных для использования в тестах');
        
        // Первые 5 communication_id
        $communicationIds = $this->entityManager->createQuery(
            'SELECT c.id FROM App\Thread\Domain\Entity\Communication c'
        )->setMaxResults(5)->getScalarResult();

        if (!empty($communicationIds)) {
            $io->text('📞 Communication IDs для Postman запросов:');
            foreach ($communicationIds as $row) {
                $io->text('  ' . $row['id']);
            }
            $io->newLine();
        }
        
        // Первые 5 analyze_job_id
        $analyzeJobIds = $this->entityManager->createQuery(
            'SELECT c.analyze_job_id FROM App\Thread\Domain\Entity\Communication c'
        )->setMaxResults(5)->getScalarResult();

        if (!empty($analyzeJobIds)) {
            $io->text('🔍 Примеры analyze_job_id для Postman запросов:');
            foreach ($analyzeJobIds as $row) {
                $io->text('  ' . $row['analyze_job_id']);
            }
            $io->newLine();
        }

        // Показываем примеры prompt_id из критериев  
        $promptIds = $this->entityManager->createQuery(
            'SELECT cr.prompt_id FROM App\Thread\Domain\Entity\Criterion cr'
        )->setMaxResults(5)->getScalarResult();

        if (!empty($promptIds)) {
            $io->text('📝 Примеры prompt_id из созданных критериев:');
            foreach ($promptIds as $row) {
                $io->text('  ' . $row['prompt_id']);
            }
            $io->newLine();
        }

        // Показываем пример rules из ValidationJob
        $jobWithRules = $this->entityManager->createQuery(
            'SELECT vj.rules FROM App\Thread\Domain\Entity\ValidationJob vj'
        )->setMaxResults(1)->getOneOrNullResult();

        if ($jobWithRules && $jobWithRules['rules']) {
            $io->text('📄 Пример структуры rules из ValidationJob:');
            $io->text(json_encode($jobWithRules['rules'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * Генерирует уникальный prompt_id в формате q_xxx_yyy или f_xxx_yyy
     */
    private function generatePromptId(int $jobIndex, int $criteriaIndex): string
    {
        $types = ['q', 'f']; // question или field
        $type = $types[($criteriaIndex - 1) % 2]; // Чередуем типы
        
        $randomPart1 = substr(md5("job_{$jobIndex}_criteria_{$criteriaIndex}_part1"), 0, 12);
        $randomPart2 = substr(md5("job_{$jobIndex}_criteria_{$criteriaIndex}_part2"), 0, 12);
        
        return "{$type}_{$randomPart1}_{$randomPart2}";
    }

    /**
     * Генерирует правило ответа для критерия
     */
    private function generateAnswerRule(int $criteriaIndex): array
    {
        // Все правила одинаковые чтобы гарантированно работать с AI ответами
        return [
            'type' => 'scale',
            'value' => '1,2,3,4,5,6,7,8,9,10',
            'bind' => 'question'
        ];
    }

    /**
     * Автоматически обновляет Postman коллекцию реальными communication_id и prompt_id
     */
    private function updatePostmanCollection(SymfonyStyle $io): void
    {
        $io->section('🔄 Обновление Postman коллекции');
        
        // Файл должен быть в корне проекта (в контейнере это /var/www/html)
        $collectionFile = __DIR__ . '/../../QolioAI_Validator_Stress_Test.postman_collection.json';
        
        if (!file_exists($collectionFile)) {
            $io->warning("⚠️ Файл Postman коллекции не найден: {$collectionFile}");
            return;
        }

        // Получаем все communication_id с их prompt_id
        $query = $this->entityManager->createQuery(
            'SELECT c.id as communication_id, cr.prompt_id 
             FROM App\Thread\Domain\Entity\Communication c 
             JOIN App\Thread\Domain\Entity\Criterion cr WITH cr.communication_id = c.id
             ORDER BY c.id, cr.prompt_id'
        );
        $result = $query->getArrayResult();

        if (empty($result)) {
            $io->warning('❌ Не найдено данных для обновления коллекции');
            return;
        }

        // Группируем prompt_id по communication_id
        $commData = [];
        foreach ($result as $row) {
            $commId = (string) $row['communication_id'];
            if (!isset($commData[$commId])) {
                $commData[$commId] = [];
            }
            $commData[$commId][] = $row['prompt_id'];
        }

        // Читаем и парсим JSON файл
        $content = file_get_contents($collectionFile);
        $collection = json_decode($content, true);

        if (!$collection) {
            $io->error('❌ Невозможно распарсить JSON файл коллекции');
            return;
        }

        // Формируем новый JavaScript код для prerequest
        $commIds = array_keys($commData);
        
        // Создаем новый exec массив
        $newExec = [
            "// Генерируем UUID для analyze_job_id и других полей",
            "const generateUUID = () => {",
            "    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {",
            "        const r = Math.random() * 16 | 0;",
            "        const v = c == 'x' ? r : (r & 0x3 | 0x8);",
            "        return v.toString(16);",
            "    });",
            "};",
            "",
            "// Реальные communication_id из базы данных",
            "const commIds = " . json_encode($commIds) . ";",
            "",
            "// Маппинг communication_id -> prompt_id", 
            "const promptMapping = " . json_encode($commData) . ";",
            "",
            "// Получаем или инициализируем счетчик для последовательного выбора",
            "let commIndex = pm.globals.get('commIndex') || 0;",
            "const selectedCommId = commIds[commIndex % commIds.length];", 
            "pm.globals.set('commIndex', commIndex + 1);", // Увеличиваем для следующего запроса
            "",
            "const availablePrompts = promptMapping[selectedCommId];",
            "",
            "// Генерируем случайный analyze_job_id (UUID формат)",
            "const analyzeJobId = generateUUID();",
            "",
            "// Создаем message с реальными prompt_id из базы данных",
            "const message = {};",
            "",
            "// Используем все prompt_id для выбранного communication_id",
            "availablePrompts.forEach(promptId => {",
            "    const answer = Math.floor(Math.random() * 10) + 1; // 1-10 (теперь поддерживает наши правила)",
            "    message[promptId] = { answer: answer.toString() };",
            "    ",
            "    // Добавляем комментарии только для вопросов (q_)",
            "    if (promptId.startsWith('q_')) {",
            "        const comments = [",
            "            'Коммуникация с клиентом была организована на хорошем уровне. Проблема с некорректным адресом была решена быстро, оператор убедил клиента в том, что доставка будет выполнена правильно. Объяснения были четкими и вежливыми, что повысило доверие клиента к компании.',",
            "            'Отличное качество обслуживания, вежливое общение, четкие объяснения клиенту. Проблема решена профессионально и в кратчайшие сроки.',",
            "            'Быстрое решение проблемы, оператор проявил профессионализм и терпение. Клиент получил исчерпывающие ответы на свои вопросы.',",
            "            'Хорошая коммуникация, клиент получил полную информацию о процессе решения вопроса. Рекомендуется улучшить информирование клиентов.',",
            "            'Профессиональный подход к решению вопроса, клиент остался доволен обслуживанием. Время ожидания минимальное.'",
            "        ];",
            "        message[promptId].comment = comments[Math.floor(Math.random() * comments.length)];",
            "    }",
            "});",
            "",
            "// Формируем полный payload как в реальном API",
            "const requestBody = {",
            "    model: 'gpt-4o',",
            "    tokens: Math.floor(Math.random() * 5000) + 10000, // 10000-15000",
            "    code: (() => {", // Генерируем коды ошибок с разными вероятностями
            "        const rand = Math.random();",
            "        if (rand > 0.90) return 500; // 10% - серверные ошибки",
            "        if (rand > 0.85) return 403; // 5% - ошибки доступа", 
            "        return 200; // 85% - успешные",
            "    })(),",
            "    message: message,",
            "    id: `thread_\${Math.random().toString(36).substring(2, 25)}`,",
            "    prompt_tokens: Math.floor(Math.random() * 3000) + 12000, // 12000-15000",
            "    completion_tokens: Math.floor(Math.random() * 200) + 100, // 100-300",
            "    speech_id: `t_\${Math.random().toString(16).substring(2, 12)}`,",
            "    call_creation_date: null,",
            "    source_metadata: {",
            "        analyze_job_id: analyzeJobId,",
            "        communication_id: selectedCommId,",
            "        request_id: `req_\${Math.random().toString(16).substring(2, 13)}_\${Math.random().toString(36).substring(2, 8)}`",
            "    }",
            "};",
            "",
            "pm.variables.set('requestBody', JSON.stringify(requestBody));",
            "pm.variables.set('currentAnalyzeJobId', analyzeJobId);",
            "",
            "// Логирование для отладки",
            "console.log('=== REQUEST DETAILS ===');",
            "console.log('Selected Communication ID:', selectedCommId);",
            "console.log('Generated Analyze Job ID:', analyzeJobId);",
            "console.log('Used Prompt IDs:', availablePrompts);",
            "console.log('Message criteria count:', Object.keys(message).length);",
            "console.log('========================');"
        ];

        // Обновляем exec в prerequest script
        $collection['item'][0]['event'][0]['script']['exec'] = $newExec;

        // Сохраняем обновленную коллекцию
        $newContent = json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $bytesWritten = file_put_contents($collectionFile, $newContent);
        
        if ($bytesWritten === false) {
            $io->error("❌ Не удалось сохранить файл");
            return;
        }
        
        $io->success("✅ Postman коллекция обновлена!");
        $io->text("📋 Добавлено коммуникаций: " . count($commData));
        $io->text("📋 Общее количество критериев: " . count($result));
    }
}
