<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as BaseTestCase;
use PDO;
use PDOException;

abstract class PgsqlTestCase extends BaseTestCase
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

        DB::statement('DROP SCHEMA IF EXISTS other_schema CASCADE');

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
            'driver'      => 'pgsql',
            'host'        => '127.0.0.1',
            'port'        => '5433',
            'database'    => $database,
            'username'    => 'postgres',
            'password'    => 'secret',
            'charset'     => 'utf8',
            'prefix'      => '',
            'search_path' => 'public',
            'sslmode'     => 'prefer',
        ];
    }

    private function ensureDatabasesExist(): void
    {
        try {
            $pdo = new PDO(
                sprintf(
                    'pgsql:host=%s;port=%s;dbname=postgres',
                    '127.0.0.1',
                    '5433',
                ),
                'postgres',
                'secret',
            );

            $exists = $pdo->prepare('SELECT 1 FROM pg_database WHERE datname = ?');

            foreach ([static::database(), static::secondaryDatabase()] as $database) {
                $exists->execute([$database]);

                if (! $exists->fetchColumn()) {
                    $pdo->exec('CREATE DATABASE "' . $database . '"');
                }
            }
        } catch (PDOException $e) {
            if (getenv('CI')) {
                throw $e;
            }

            $this->markTestSkipped('PostgreSQL is not reachable: ' . $e->getMessage());
        }
    }
}