<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Écoutes, commentaires, images et ordre des playlists';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration prévue pour MySQL / MariaDB.');
        $this->addSql('CREATE TABLE listen (id INT AUTO_INCREMENT NOT NULL, music_id INT NOT NULL, user_id INT DEFAULT NULL, listened_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_C22467FD399BBB13 (music_id), INDEX IDX_C22467FDA76ED395 (user_id), INDEX idx_listen_date (listened_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE comment (id INT AUTO_INCREMENT NOT NULL, music_id INT NOT NULL, author_id INT NOT NULL, text VARCHAR(500) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_9474526C399BBB13 (music_id), INDEX IDX_9474526CF675F31B (author_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE listen ADD CONSTRAINT FK_C22467FD399BBB13 FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE listen ADD CONSTRAINT FK_C22467FDA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE comment ADD CONSTRAINT FK_9474526C399BBB13 FOREIGN KEY (music_id) REFERENCES music (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE comment ADD CONSTRAINT FK_9474526CF675F31B FOREIGN KEY (author_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE category ADD photo VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE playlist ADD positions JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE music ADD cover VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE listen');
        $this->addSql('DROP TABLE comment');
        $this->addSql('ALTER TABLE music DROP cover');
        $this->addSql('ALTER TABLE category DROP photo');
        $this->addSql('ALTER TABLE playlist DROP positions');
    }
}
