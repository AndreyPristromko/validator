<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250919120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change communications.reason from JSONB to text (store plain status strings)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE communications ALTER COLUMN reason TYPE text USING reason::text;");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE communications ALTER COLUMN reason TYPE jsonb USING to_jsonb(reason::text);");
    }
}
