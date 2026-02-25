<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Добавление поля prompt_id в таблицу criteria
 */
final class Version20250814152024 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавление поля prompt_id в таблицу criteria';
    }

    public function up(Schema $schema): void
    {
        // Добавляем поле prompt_id в таблицу criteria
        $this->addSql('ALTER TABLE criteria ADD COLUMN prompt_id VARCHAR(255) NOT NULL DEFAULT \'\'');
    }

    public function down(Schema $schema): void
    {
        // Удаляем поле prompt_id из таблицы criteria
        $this->addSql('ALTER TABLE criteria DROP COLUMN prompt_id');
    }
}
