<?php

use Tests\TestCase;
use Tests\MysqlTestCase;

uses(TestCase::class)->in('Drivers/SqliteTest.php');
uses(MysqlTestCase::class)->in('Drivers/MysqlTest.php');