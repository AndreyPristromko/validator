<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Добавление индексов для оптимизации производительности таблиц Thread модуля
 */
final class Version20250814160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавляет индексы для таблиц communications, criteria и validation_jobs';
    }

    public function up(Schema $schema): void
    {
        // Критически важные индексы для основных запросов

        // Составной индекс для поиска communications по validation_job_id и статусу
        // Покрывает также простые запросы по validation_job_id
        // Используется в QolioBackendNotifierService::communicationRepository->findBy(['validation_job_id' => $validationJob->getId()])
        $this->addSql('CREATE INDEX IDX_E1E1A0C6_VJID_STATUS ON communications (validation_job_id, status)');

        // Индекс для поиска communications по analyze_job_id 
        // Может быть полезен для поиска по analyze_job_id
        $this->addSql('CREATE INDEX IDX_E1E1A0C6_ANALYZE_JOB ON communications (analyze_job_id)');

        // Составной индекс для поиска criteria по communication_id и статусу
        // Покрывает также простые запросы по communication_id
        // Используется в AIResultValidationService и AICallbackService: criterionRepository->findBy(['communication_id' => $communication->getId()])
        $this->addSql('CREATE INDEX IDX_B61F9B81_COMM_STATUS ON criteria (communication_id, status)');

        // Индекс для поиска criteria по prompt_id
        // Полезен для аналитики и поиска по типам критериев
        $this->addSql('CREATE INDEX IDX_B61F9B81_PROMPT_ID ON criteria (prompt_id)');

        // Индексы по статусам для мониторинга и управления
        $this->addSql('CREATE INDEX IDX_E1E1A0C6_STATUS ON communications (status)');
        $this->addSql('CREATE INDEX IDX_B61F9B81_STATUS ON criteria (status)');
        $this->addSql('CREATE INDEX IDX_VAL_JOBS_STATUS ON validation_jobs (status)');
    }

    public function down(Schema $schema): void
    {
        // Удаляем все созданные индексы
        $this->addSql('DROP INDEX IDX_E1E1A0C6_VJID_STATUS');
        $this->addSql('DROP INDEX IDX_E1E1A0C6_ANALYZE_JOB');
        $this->addSql('DROP INDEX IDX_B61F9B81_COMM_STATUS');
        $this->addSql('DROP INDEX IDX_B61F9B81_PROMPT_ID');
        $this->addSql('DROP INDEX IDX_E1E1A0C6_STATUS');
        $this->addSql('DROP INDEX IDX_B61F9B81_STATUS');
        $this->addSql('DROP INDEX IDX_VAL_JOBS_STATUS');
    }
}
