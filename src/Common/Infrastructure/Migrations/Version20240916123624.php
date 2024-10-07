<?php

declare(strict_types=1);

namespace Common\Infrastructure\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20240916123624 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE IF NOT EXISTS refund_transaction (
                id SERIAL NOT NULL,
                src_txid VARCHAR NOT NULL,
                refund_id VARCHAR NOT NULL,
                invoice_id VARCHAR NOT NULL,
                pid VARCHAR NOT NULL ,
                status VARCHAR NOT NULL,
                data JSONB NOT NULL,
                created_at INT NOT NULL,
                updated_at INT DEFAULT NULL,
                PRIMARY KEY(id)
            );
        ');

        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS idx_uniq_src_txid_invoice_id ON refund_transaction (src_txid, invoice_id);');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_date_created_at_status ON refund_transaction (created_at, status);');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS refund_transaction;');
    }
}
