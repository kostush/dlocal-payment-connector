<?php

declare(strict_types=1);

namespace Common\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20240813121528 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE IF NOT EXISTS checkout_transaction (
                id SERIAL NOT NULL,
                txid VARCHAR NOT NULL,
                pid varchar not null ,
                status varchar not null ,
                data JSONB NOT NULL,
                created_at INT NOT NULL,
                updated_at INT DEFAULT NULL,
                PRIMARY KEY(id)
            );
        ');

        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS idx_uniq_txid_pid ON checkout_transaction (txid, pid);');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_date_created_at_status ON checkout_transaction (created_at, status);');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS checkout_transaction;');
    }
}
