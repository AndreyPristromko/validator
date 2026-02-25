<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250818130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Восстановление структуры таблицы criteria по актуальной сущности';
    }

    public function up(Schema $schema): void
    {
    $this->addSql('ALTER TABLE criteria ADD COLUMN ai_response JSONB DEFAULT NULL');
    $this->addSql('ALTER TABLE criteria ADD COLUMN result TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
    $this->addSql('ALTER TABLE criteria DROP COLUMN ai_response');
    $this->addSql('ALTER TABLE criteria DROP COLUMN result');
    }
}
