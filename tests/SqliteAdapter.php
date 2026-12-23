<?php

namespace App\Tests;

use Bayfront\SimplePdo\Interfaces\AdapterInterface;
use PDO;

/**
 * Database adapter used in place of MySql when testing.
 */
class SqliteAdapter implements AdapterInterface
{

    /**
     * @param array{database: string} $config
     */
    public static function connect(array $config): PDO
    {
        return new PDO('sqlite:' . $config['database'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
    }

}
