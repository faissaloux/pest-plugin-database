<?php

declare(strict_types=1);

use Faissaloux\PestDatabase\Database;
use Faissaloux\PestDatabase\Driver;
use Faissaloux\PestDatabase\Tables;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\ExpectationFailedException;
use Tests\TestCase;

use function Faissaloux\PestDatabase\expect as dbExpect;

describe('sqlite driver', function (): void {
    it('passes when the driver matches', function (): void {
        dbExpect()->driver->toBe('sqlite');
    });

    it('fails when the driver does not match', function (): void {
        expect(fn (): Driver => dbExpect()->driver->toBe('mysql'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('sqlite database name', function (): void {
    it('passes when the database name matches', function (): void {
        dbExpect()->database->toBe(basename(TestCase::database()));
    });

    it('fails when the database name does not match', function (): void {
        expect(fn (): Database => dbExpect()->database->toBe('wrong_name'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('sqlite tables', function (): void {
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

    it('ignores internal sqlite tables', function (): void {
        $internal = DB::select("SELECT name FROM sqlite_master WHERE name LIKE 'sqlite_%'");
        expect($internal)->not->toBeEmpty();

        dbExpect()->database->tables->toHaveCount(2);

        expect(fn (): Tables => dbExpect()->database->tables->toContain(['sqlite_sequence']))
            ->toThrow(ExpectationFailedException::class);
    });

    it('ignores views', function (): void {
        DB::statement('CREATE VIEW user_names AS SELECT name FROM users');

        dbExpect()->database->tables->toHaveCount(2);

        expect(fn (): Tables => dbExpect()->database->tables->toContain(['user_names']))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('sqlite specific connection', function (): void {
    it('checks the driver of the given connection', function (): void {
        dbExpect('secondary')->driver->toBe('sqlite');
    });

    it('checks the database name of the given connection', function (): void {
        dbExpect('secondary')->database->toBe(basename(TestCase::secondaryDatabase()));
    });

    it('only sees the tables of the given connection', function (): void {
        dbExpect('secondary')->database->tables->toContain([]);

        Schema::connection('secondary')->create('tags', function (Blueprint $table): void {
            $table->id();
        });

        dbExpect('secondary')->database->tables->toContain(['tags']);
        dbExpect()->database->tables->toContain(['users', 'posts']);
    });

    it('fails when the database name of the given connection does not match', function (): void {
        expect(fn (): Database => dbExpect('secondary')->database->toBe('wrong_name'))
            ->toThrow(ExpectationFailedException::class);
    });
});

describe('sqlite missing database', function (): void {
    it('throws when the database file does not exist', function (): void {
        config()->set('database.connections.missing', [
            'driver' => 'sqlite',
            'database' => sys_get_temp_dir().'/this-file-does-not-exist.sqlite',
            'prefix' => '',
        ]);

        expect(fn (): Tables => dbExpect('missing')->database->tables->toContain([]))
            ->toThrow(Exception::class, 'Database does not exist.');
    });
});
