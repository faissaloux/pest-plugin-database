<?php

use Tests\TestCase;
use Tests\MysqlTestCase;
use Tests\PgsqlTestCase;

uses(TestCase::class)->in('Drivers/SqliteTest.php');
uses(MysqlTestCase::class)->in('Drivers/MysqlTest.php');
uses(PgsqlTestCase::class)->in('Drivers/PgsqlTest.php');