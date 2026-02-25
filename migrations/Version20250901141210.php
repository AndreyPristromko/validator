<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Make assistant_id nullable in communications table
 */
final class Version20250901141210 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make assistant_id nullable in communications table';
    }

    public function up(Schema $schema): void
    {
        // Make assistant_id nullable
        $this->addSql('ALTER TABLE communications ALTER COLUMN assistant_id DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // Revert to NOT NULL (only if there are no null values)
        $this->addSql('ALTER TABLE communications ALTER COLUMN assistant_id SET NOT NULL');
    }
}
