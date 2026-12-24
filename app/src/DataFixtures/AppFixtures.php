<?php

namespace App\DataFixtures;

use App\Service\DemoData;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/** Jeu de démonstration pour le développement et les tests. En production, voir la commande app:demo. */
class AppFixtures extends Fixture
{
    public function __construct(private readonly DemoData $demo)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->demo->load($manager);
    }
}
