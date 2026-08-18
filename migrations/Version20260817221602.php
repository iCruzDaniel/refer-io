<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260817221602 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE benefit (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, type VARCHAR(20) NOT NULL, value NUMERIC(10, 2) NOT NULL, max_value NUMERIC(10, 2) NOT NULL, min_hierarchy_level_required INT NOT NULL, valid_from DATETIME DEFAULT NULL, valid_to DATETIME DEFAULT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, organization_id INT NOT NULL, INDEX IDX_5C8B001F32C8A3DE (organization_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE coupon (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(50) NOT NULL, discount_value_applied NUMERIC(10, 2) NOT NULL, status VARCHAR(20) NOT NULL, issued_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME DEFAULT NULL, redeemed_by VARCHAR(255) DEFAULT NULL, referral_id INT NOT NULL, benefit_id INT NOT NULL, issued_by_id INT NOT NULL, INDEX IDX_64BF3F023CCAA4B7 (referral_id), INDEX IDX_64BF3F02B517B89 (benefit_id), INDEX IDX_64BF3F02784BB717 (issued_by_id), UNIQUE INDEX uniq_coupon_code (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE employee (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, roles JSON NOT NULL, hierarchy_level INT NOT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, organization_id INT NOT NULL, INDEX IDX_5D9F75A132C8A3DE (organization_id), UNIQUE INDEX uniq_employee_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE organization (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, tax_id VARCHAR(100) DEFAULT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE referral (id INT AUTO_INCREMENT NOT NULL, customer_name VARCHAR(255) NOT NULL, customer_email VARCHAR(255) NOT NULL, customer_phone VARCHAR(50) DEFAULT NULL, status VARCHAR(20) NOT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, referred_by_id INT NOT NULL, organization_id INT NOT NULL, INDEX IDX_73079D00758C8114 (referred_by_id), INDEX IDX_73079D0032C8A3DE (organization_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE benefit ADD CONSTRAINT FK_5C8B001F32C8A3DE FOREIGN KEY (organization_id) REFERENCES organization (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coupon ADD CONSTRAINT FK_64BF3F023CCAA4B7 FOREIGN KEY (referral_id) REFERENCES referral (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coupon ADD CONSTRAINT FK_64BF3F02B517B89 FOREIGN KEY (benefit_id) REFERENCES benefit (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coupon ADD CONSTRAINT FK_64BF3F02784BB717 FOREIGN KEY (issued_by_id) REFERENCES employee (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE employee ADD CONSTRAINT FK_5D9F75A132C8A3DE FOREIGN KEY (organization_id) REFERENCES organization (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE referral ADD CONSTRAINT FK_73079D00758C8114 FOREIGN KEY (referred_by_id) REFERENCES employee (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE referral ADD CONSTRAINT FK_73079D0032C8A3DE FOREIGN KEY (organization_id) REFERENCES organization (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE benefit DROP FOREIGN KEY FK_5C8B001F32C8A3DE');
        $this->addSql('ALTER TABLE coupon DROP FOREIGN KEY FK_64BF3F023CCAA4B7');
        $this->addSql('ALTER TABLE coupon DROP FOREIGN KEY FK_64BF3F02B517B89');
        $this->addSql('ALTER TABLE coupon DROP FOREIGN KEY FK_64BF3F02784BB717');
        $this->addSql('ALTER TABLE employee DROP FOREIGN KEY FK_5D9F75A132C8A3DE');
        $this->addSql('ALTER TABLE referral DROP FOREIGN KEY FK_73079D00758C8114');
        $this->addSql('ALTER TABLE referral DROP FOREIGN KEY FK_73079D0032C8A3DE');
        $this->addSql('DROP TABLE benefit');
        $this->addSql('DROP TABLE coupon');
        $this->addSql('DROP TABLE employee');
        $this->addSql('DROP TABLE organization');
        $this->addSql('DROP TABLE referral');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
