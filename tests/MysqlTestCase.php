<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as BaseTestCase;
use PDO;
use PDOException;

abstract class MysqlTestCase extends BaseTestCase
{
    public static function database(): string
    {
        return 'pest_database';
    }

    public static function secondaryDatabase(): string
    {
        return static::database() . '_secondary';
    }

    protected function defineEnvironment($app): void
    {
        $this->ensureDatabasesExist();

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', $this->connectionConfig(static::database()));
        $app['config']->set('database.connections.secondary', $this->connectionConfig(static::secondaryDatabase()));
    }

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['testing', 'secondary'] as $connection) {
            Schema::connection($connection)->dropAllViews();
            Schema::connection($connection)->dropAllTables();
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
        });
    }

    private function connectionConfig(string $database): array
    {
        return [
            'driver'   => 'mysql',
            'host'     => '127.0.0.1',
            'port'     => '3307',
            'database' => $database,
            'username' => 'root',
            'password' => 'secret',
            'prefix'   => '',
        ];
    }

    private function ensureDatabasesExist(): void
    {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%s', '127.0.0.1', '3307'),
                'root',
                'secret',
            );

            foreach ([static::database(), static::secondaryDatabase()] as $database) {
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}`");
            }
        } catch (PDOException $e) {
            if (getenv('CI')) {
                throw $e;
            }

            $this->markTestSkipped('MySQL is not reachable: ' . $e->getMessage());
        }
    }
}