<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Добавляет столбец system_prompt обратно в таблицу criteria.
 * system_prompt был случайно удален и нужно его вернуть.
 */
final class Version20250827000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Добавление system_prompt в Communications';
    }

    public function up(Schema $schema): void
    {
        // Добавляем столбец system_prompt обратно в таблицу communications
        $this->addSql('ALTER TABLE communications ADD COLUMN system_prompt TEXT NOT NULL DEFAULT \'\'');
    }

    public function down(Schema $schema): void
    {
        // Удаляем столбец system_prompt из таблицы communications
        $this->addSql('ALTER TABLE communications DROP COLUMN system_prompt');
    }
}
