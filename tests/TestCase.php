<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public static function database(): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'pest-plugin-database-testing.sqlite';
    }

    public static function secondaryDatabase(): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'pest-plugin-database-secondary.sqlite';
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');

        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => static::database(),
            'prefix' => '',
        ]);

        $app['config']->set('database.connections.secondary', [
            'driver' => 'sqlite',
            'database' => static::secondaryDatabase(),
            'prefix' => '',
        ]);
    }

    protected function setUp(): void
    {
        $this->ensureDatabasesExist();

        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
        });
    }

    private function ensureDatabasesExist(): void
    {
        file_put_contents(static::database(), '');
        file_put_contents(static::secondaryDatabase(), '');
    }

    protected function tearDown(): void
    {
        DB::purge('testing');
        DB::purge('secondary');

        parent::tearDown();

        @unlink(static::database());
        @unlink(static::secondaryDatabase());
    }
}
