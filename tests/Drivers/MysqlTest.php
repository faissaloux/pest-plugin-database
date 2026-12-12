<?php

declare(strict_types=1);

use Faissaloux\PestDatabase\Database;
use Faissaloux\PestDatabase\Driver;
use Faissaloux\PestDatabase\Tables;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\ExpectationFailedException;
use Tests\MysqlTestCase;

use function Faissaloux\PestDatabase\expect as dbExpect;

describe('mysql driver', function (): void {
    it('passes when the driver matches', function (): void {
        dbExpect()->driver->toBe('mysql');
    });

    it('fails when the driver does not match', function (): void {
        expect(fn (): Driver => dbExpect()->driver->toBe('sqlite'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('mysql database name', function (): void {
    it('passes when the database name matches', function (): void {
        dbExpect()->database->toBe(MysqlTestCase::database());
    });

    it('fails when the database name does not match', function (): void {
        expect(fn (): Database => dbExpect()->database->toBe('wrong_name'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('mysql tables', function (): void {
    it('contains the given tables', function (): void {
        dbExpect()->database->tables->toContain(['users', 'posts']);
    });

    it('contains a subset of the tables', function (): void {
        dbExpect()->database->tables->toContain(['users']);
    });

    it('is order independent', function (): void {
        dbExpect()->database->tables->toContain(['posts', 'users']);
    });

    it('fails when a table is missing', function (): void {
        expect(fn (): Tables => dbExpect()->database->tables->toContain(['missing_table']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('fails when only some of the given tables exist', function (): void {
        expect(fn (): Tables => dbExpect()->database->tables->toContain(['users', 'missing_table']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('matches the number of tables', function (): void {
        dbExpect()->database->tables->toHaveCount(2);
    });

    it('fails when the number of tables does not match', function (): void {
        expect(fn (): Tables => dbExpect()->database->tables->toHaveCount(99))
            ->toThrow(ExpectationFailedException::class);
    });

    it('reflects a newly created table', function (): void {
        Schema::create('comments', function (Blueprint $table): void {
            $table->id();
        });

        dbExpect()->database->tables->toContain(['comments']);
        dbExpect()->database->tables->toHaveCount(3);
    });

    it('reflects a dropped table', function (): void {
        Schema::drop('posts');

        dbExpect()->database->tables->toContain(['users']);
        dbExpect()->database->tables->toHaveCount(1);

        expect(fn (): Tables => dbExpect()->database->tables->toContain(['posts']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('returns no tables when the database is empty', function (): void {
        Schema::drop('users');
        Schema::drop('posts');

        dbExpect()->database->tables->toHaveCount(0);

        expect(fn (): Tables => dbExpect()->database->tables->toContain(['users']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('ignores views', function (): void {
        DB::statement('CREATE VIEW user_names AS SELECT name FROM users');

        dbExpect()->database->tables->toHaveCount(2);

        expect(fn (): Tables => dbExpect()->database->tables->toContain(['user_names']))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('mysql specific connection', function (): void {
    it('checks the driver of the given connection', function (): void {
        dbExpect('secondary')->driver->toBe('mysql');
    });

    it('checks the database name of the given connection', function (): void {
        dbExpect('secondary')->database->toBe(MysqlTestCase::secondaryDatabase());
    });

    it('only sees the tables of the given connection', function (): void {
        dbExpect('secondary')->database->tables->toHaveCount(0);

        Schema::connection('secondary')->create('tags', function (Blueprint $table): void {
            $table->id();
        });

        dbExpect('secondary')->database->tables->toContain(['tags']);
        dbExpect('secondary')->database->tables->toHaveCount(1);

        dbExpect()->database->tables->toHaveCount(2);

        expect(fn (): Tables => dbExpect('secondary')->database->tables->toContain(['users']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('fails when the database name of the given connection does not match', function (): void {
        expect(fn (): Database => dbExpect('secondary')->database->toBe('wrong_name'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('mysql missing database', function (): void {
    it('throws when the database does not exist', function (): void {
        config()->set('database.connections.missing', array_merge(
            config('database.connections.testing'),
            ['database' => 'pest_database_does_not_exist'],
        ));

        expect(fn (): Tables => dbExpect('missing')->database->tables->toHaveCount(0))
            ->toThrow(QueryException::class, "Unknown database 'pest_database_does_not_exist'");
    });
});
