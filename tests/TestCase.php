<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Activar RLS en las tablas de billing (y las que necesites)
        DB::statement('ALTER TABLE billing.documents ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE billing.documents FORCE ROW LEVEL SECURITY');

        
    }
}
