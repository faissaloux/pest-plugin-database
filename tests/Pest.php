<?php

declare(strict_types=1);

use Tests\MysqlTestCase;
use Tests\PgsqlTestCase;
use Tests\TestCase;

uses(TestCase::class)->in('Drivers/SqliteTest.php');
uses(MysqlTestCase::class)->in('Drivers/MysqlTest.php');
uses(PgsqlTestCase::class)->in('Drivers/PgsqlTest.php');
