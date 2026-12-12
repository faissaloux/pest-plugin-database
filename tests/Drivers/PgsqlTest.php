<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\ExpectationFailedException;
use Tests\PgsqlTestCase;

use function Faissaloux\PestDatabase\expect as dbExpect;

describe('pgsql driver', function () {
    it('passes when the driver matches', function () {
        dbExpect()->driver->toBe('pgsql');
    });

    it('fails when the driver does not match', function () {
        expect(fn () => dbExpect()->driver->toBe('mysql'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('pgsql database name', function () {
    it('passes when the database name matches', function () {
        dbExpect()->database->toBe(PgsqlTestCase::database());
    });

    it('fails when the database name does not match', function () {
        expect(fn () => dbExpect()->database->toBe('wrong_name'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('pgsql tables', function () {
    it('contains the given tables', function () {
        dbExpect()->database->tables->toContain(['users', 'posts']);
    });

    it('contains a subset of the tables', function () {
        dbExpect()->database->tables->toContain(['users']);
    });

    it('is order independent', function () {
        dbExpect()->database->tables->toContain(['posts', 'users']);
    });

    it('fails when a table is missing', function () {
        expect(fn () => dbExpect()->database->tables->toContain(['missing_table']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('fails when only some of the given tables exist', function () {
        expect(fn () => dbExpect()->database->tables->toContain(['users', 'missing_table']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('matches the number of tables', function () {
        dbExpect()->database->tables->toHaveCount(2);
    });

    it('fails when the number of tables does not match', function () {
        expect(fn () => dbExpect()->database->tables->toHaveCount(99))
            ->toThrow(ExpectationFailedException::class);
    });

    it('reflects a newly created table', function () {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
        });

        dbExpect()->database->tables->toContain(['comments']);
        dbExpect()->database->tables->toHaveCount(3);
    });

    it('reflects a dropped table', function () {
        Schema::drop('posts');

        dbExpect()->database->tables->toContain(['users']);
        dbExpect()->database->tables->toHaveCount(1);

        expect(fn () => dbExpect()->database->tables->toContain(['posts']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('returns no tables when the database is empty', function () {
        Schema::drop('users');
        Schema::drop('posts');

        dbExpect()->database->tables->toHaveCount(0);

        expect(fn () => dbExpect()->database->tables->toContain(['users']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('ignores views', function () {
        DB::statement('CREATE VIEW user_names AS SELECT name FROM users');

        dbExpect()->database->tables->toHaveCount(2);

        expect(fn () => dbExpect()->database->tables->toContain(['user_names']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('ignores sequences created by id columns', function () {
        $sequences = DB::select("SELECT sequencename FROM pg_sequences WHERE schemaname = 'public'");
        expect($sequences)->not->toBeEmpty();

        dbExpect()->database->tables->toHaveCount(2);
    });

    it('ignores tables in other schemas', function () {
        DB::statement('CREATE SCHEMA other_schema');
        DB::statement('CREATE TABLE other_schema.audit (id integer)');

        dbExpect()->database->tables->toHaveCount(2);

        expect(fn () => dbExpect()->database->tables->toContain(['audit']))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('pgsql specific connection', function () {
    it('checks the driver of the given connection', function () {
        dbExpect('secondary')->driver->toBe('pgsql');
    });

    it('checks the database name of the given connection', function () {
        dbExpect('secondary')->database->toBe(PgsqlTestCase::secondaryDatabase());
    });

    it('only sees the tables of the given connection', function () {
        dbExpect('secondary')->database->tables->toHaveCount(0);

        Schema::connection('secondary')->create('tags', function (Blueprint $table) {
            $table->id();
        });

        dbExpect('secondary')->database->tables->toContain(['tags']);
        dbExpect('secondary')->database->tables->toHaveCount(1);

        dbExpect()->database->tables->toHaveCount(2);

        expect(fn () => dbExpect('secondary')->database->tables->toContain(['users']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('fails when the database name of the given connection does not match', function () {
        expect(fn () => dbExpect('secondary')->database->toBe('wrong_name'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('pgsql missing database', function () {
    it('throws when the database does not exist', function () {
        config()->set('database.connections.missing', array_merge(
            config('database.connections.testing'),
            ['database' => 'pest_database_does_not_exist'],
        ));

        expect(fn () => dbExpect('missing')->database->tables->toHaveCount(0))
            ->toThrow(QueryException::class, 'database "pest_database_does_not_exist" does not exist');
    });
});
