<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Изменение типа поля analyze_job_id с string на UUID в таблице communications
 */
final class Version20250805090200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change analyze_job_id column type from string to UUID in communications table';
    }

    public function up(Schema $schema): void
    {
        // Изменяем тип колонки analyze_job_id с string на UUID
        $this->addSql('ALTER TABLE communications ALTER COLUMN analyze_job_id TYPE UUID USING analyze_job_id::UUID');
    }

    public function down(Schema $schema): void
    {
        // Возвращаем тип колонки analyze_job_id обратно к string
        $this->addSql('ALTER TABLE communications ALTER COLUMN analyze_job_id TYPE VARCHAR(255) USING analyze_job_id::VARCHAR(255)');
    }
}
