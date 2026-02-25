<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Добавление столбцов created_at и updated_at в таблицы validation_jobs, communications и criteria
 */
final class Version20250805143200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add created_at and updated_at columns to validation_jobs, communications and criteria tables';
    }

    public function up(Schema $schema): void
    {
        // Добавляем столбцы created_at и updated_at в таблицу validation_jobs
        $this->addSql('ALTER TABLE validation_jobs ADD created_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE validation_jobs ADD updated_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL');

        // Добавляем столбцы created_at и updated_at в таблицу communications
        $this->addSql('ALTER TABLE communications ADD created_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE communications ADD updated_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL');

        // Добавляем столбцы created_at и updated_at в таблицу criteria
        $this->addSql('ALTER TABLE criteria ADD created_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE criteria ADD updated_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Удаляем столбцы created_at и updated_at из таблицы validation_jobs
        $this->addSql('ALTER TABLE validation_jobs DROP COLUMN created_at');
        $this->addSql('ALTER TABLE validation_jobs DROP COLUMN updated_at');

        // Удаляем столбцы created_at и updated_at из таблицы communications
        $this->addSql('ALTER TABLE communications DROP COLUMN created_at');
        $this->addSql('ALTER TABLE communications DROP COLUMN updated_at');

        // Удаляем столбцы created_at и updated_at из таблицы criteria
        $this->addSql('ALTER TABLE criteria DROP COLUMN created_at');
        $this->addSql('ALTER TABLE criteria DROP COLUMN updated_at');
    }
}
