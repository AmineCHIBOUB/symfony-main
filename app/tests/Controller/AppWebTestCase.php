<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Service\DemoData;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Recrée une base SQLite propre avec les données de démo avant chaque test.
 */
abstract class AppWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        static::getContainer()->get('cache.app')->clear(); // compteurs d'échecs de connexion
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        // clés étrangères suspendues le temps d'effacer les tables, dans n'importe quel ordre
        $this->em->getConnection()->executeStatement('PRAGMA foreign_keys = OFF');
        $schemaTool->dropDatabase();
        $this->em->getConnection()->executeStatement('PRAGMA foreign_keys = ON');
        $schemaTool->createSchema($metadata);

        (new DemoData(static::getContainer()->get(UserPasswordHasherInterface::class)))->load($this->em);
        $this->em->clear();
    }

    protected function connecter(string $email): User
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        $this->client->loginUser($user);

        return $user;
    }
}
