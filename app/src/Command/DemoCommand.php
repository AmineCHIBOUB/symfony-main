<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\DemoData;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:demo', 'Prépare une base SQLite vide et y charge les données de démonstration')]
final class DemoCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly DemoData $demo, private readonly UserRepository $users)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $connection = $this->em->getConnection();

        // avec MySQL, le schéma vient des migrations
        if ($connection->getDatabasePlatform() instanceof SQLitePlatform && !$connection->createSchemaManager()->tablesExist(['app_user'])) {
            (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        }
        if ($this->users->count([])) {
            $io->note('La base contient déjà des comptes : rien n\'a été ajouté.');

            return Command::SUCCESS;
        }

        $password = getenv('ADMIN_PASSWORD') ?: bin2hex(random_bytes(8));
        $this->demo->load($this->em, $password);
        $io->success('Données de démonstration chargées.');
        if (!getenv('ADMIN_PASSWORD')) {
            $io->writeln('Administrateur : admin@youmusic.local, mot de passe '.$password);
        }

        return Command::SUCCESS;
    }
}
