<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Изменение assistant_id на nullable в таблице communications
 */
final class Version20250808120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make assistant_id nullable in communications table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE communications ALTER assistant_id DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE communications ALTER assistant_id SET NOT NULL');
    }
}
