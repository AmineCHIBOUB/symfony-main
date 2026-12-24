<?php

namespace App\Doctrine;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\AbstractSQLiteDriver\Middleware\EnableForeignKeys;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Platforms\SqlitePlatform;

/** SQLite n'applique les suppressions en cascade que si on le lui demande. Les autres bases ne sont pas concernées. */
final class SqliteForeignKeys implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return $driver->getDatabasePlatform() instanceof SqlitePlatform ? (new EnableForeignKeys())->wrap($driver) : $driver;
    }
}
