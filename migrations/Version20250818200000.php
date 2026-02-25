<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250818200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Исправление индексов для поля ai_response в таблице criteria, использование GIN индексов';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE INDEX idx_ai_response_request_id ON criteria USING gin ((ai_response->'source_metadata'))");
        $this->addSql("CREATE INDEX idx_ai_response_message ON criteria USING gin ((ai_response->'message'))");
        $this->addSql("CREATE INDEX idx_ai_response_answer ON criteria USING gin ((ai_response->'message'->'answer'))");
        $this->addSql("CREATE INDEX idx_ai_response_comment ON criteria USING gin ((ai_response->'message'->'comment'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DROP INDEX idx_ai_response_request_id");
        $this->addSql("DROP INDEX idx_ai_response_message");
        $this->addSql("DROP INDEX idx_ai_response_answer");
        $this->addSql("DROP INDEX idx_ai_response_comment");
    }
}
