<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Добавление столбца rules в таблицу validation_jobs
 */
final class Version20250804144700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add rules column to validation_jobs table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE validation_jobs ADD COLUMN rules JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE validation_jobs DROP COLUMN rules');
    }
}
