<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Миграция для переноса полей conversation, speech_id, call_back_url, qolio_interaction_url из Criterion в Communication.
 * Добавляет столбец reason в Communication.
 */
final class Version20250827000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Перенос полей из Criterion в Communication, добавление reason в Communication';
    }

    public function up(Schema $schema): void
    {
        // Добавляем новые столбцы в таблицу communications
        $this->addSql('ALTER TABLE communications ADD COLUMN conversation TEXT');
        $this->addSql('ALTER TABLE communications ADD COLUMN speech_id VARCHAR(255)');
        $this->addSql('ALTER TABLE communications ADD COLUMN call_back_url VARCHAR(255)');
        $this->addSql('ALTER TABLE communications ADD COLUMN qolio_interaction_url VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE communications ADD COLUMN reason JSONB DEFAULT NULL');

        // Переносим данные из criteria в communications
        $this->addSql(<<<'SQL'
            UPDATE communications 
            SET 
                conversation = c.conversation,
                speech_id = c.speech_id,
                call_back_url = c.call_back_url,
                qolio_interaction_url = c.qolio_interaction_url
            FROM (
                SELECT DISTINCT ON (communication_id)
                    communication_id,
                    conversation,
                    speech_id,
                    call_back_url,
                    qolio_interaction_url
                FROM criteria
                ORDER BY communication_id, created_at ASC
            ) c
            WHERE communications.id = c.communication_id
        SQL);

        // Делаем поля NOT NULL (кроме qolio_interaction_url и reason)
        $this->addSql('ALTER TABLE communications ALTER COLUMN conversation SET NOT NULL');
        $this->addSql('ALTER TABLE communications ALTER COLUMN speech_id SET NOT NULL');
        $this->addSql('ALTER TABLE communications ALTER COLUMN call_back_url SET NOT NULL');

        // Удаляем только перенесенные столбцы из таблицы criteria (кроме system_prompt)
        $this->addSql('ALTER TABLE criteria DROP COLUMN conversation');
        $this->addSql('ALTER TABLE criteria DROP COLUMN speech_id');
        $this->addSql('ALTER TABLE criteria DROP COLUMN call_back_url');
        $this->addSql('ALTER TABLE criteria DROP COLUMN qolio_interaction_url');
    }

    public function down(Schema $schema): void
    {
        // Возвращаем столбцы обратно в таблицу criteria (кроме system_prompt, который остается)
        $this->addSql('ALTER TABLE criteria ADD COLUMN conversation TEXT');
        $this->addSql('ALTER TABLE criteria ADD COLUMN speech_id VARCHAR(255)');
        $this->addSql('ALTER TABLE criteria ADD COLUMN call_back_url VARCHAR(255)');
        $this->addSql('ALTER TABLE criteria ADD COLUMN qolio_interaction_url VARCHAR(255) DEFAULT NULL');

        // Восстанавливаем данные из communications обратно в criteria
        $this->addSql(<<<'SQL'
            UPDATE criteria 
            SET 
                conversation = comm.conversation,
                speech_id = comm.speech_id,
                call_back_url = comm.call_back_url,
                qolio_interaction_url = comm.qolio_interaction_url
            FROM communications comm
            WHERE criteria.communication_id = comm.id
        SQL);

        // Делаем поля NOT NULL (кроме qolio_interaction_url)
        $this->addSql('ALTER TABLE criteria ALTER COLUMN conversation SET NOT NULL');
        $this->addSql('ALTER TABLE criteria ALTER COLUMN speech_id SET NOT NULL');
        $this->addSql('ALTER TABLE criteria ALTER COLUMN call_back_url SET NOT NULL');

        // Удаляем столбцы из таблицы communications
        $this->addSql('ALTER TABLE communications DROP COLUMN conversation');
        $this->addSql('ALTER TABLE communications DROP COLUMN speech_id');
        $this->addSql('ALTER TABLE communications DROP COLUMN call_back_url');
        $this->addSql('ALTER TABLE communications DROP COLUMN qolio_interaction_url');
        $this->addSql('ALTER TABLE communications DROP COLUMN reason');
    }
}
