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
        return getenv('DB_DATABASE') ?: 'pest_database';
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

        // The databases persist between runs, so start from a clean state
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
            'host'     => getenv('DB_HOST') ?: '127.0.0.1',
            'port'     => getenv('DB_PORT') ?: '3307',
            'database' => $database,
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: 'secret',
            'prefix'   => '',
        ];
    }

    private function ensureDatabasesExist(): void
    {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%s', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3307'),
                getenv('DB_USERNAME') ?: 'root',
                getenv('DB_PASSWORD') ?: 'secret',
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