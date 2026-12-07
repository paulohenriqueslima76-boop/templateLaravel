<?php

namespace Tests;

use Database\Seeders\EstruturaSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Os testes com banco partem dos registros da estrutura. */
    protected $seeder = EstruturaSeeder::class;

    protected $seed = true;
}
