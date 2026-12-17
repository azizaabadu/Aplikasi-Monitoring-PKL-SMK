<?php

namespace Tests;

use App\Support\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('sekolahs')) {
            $schoolId = DB::table('sekolahs')->where('npsn', '10403982')->value('id');
            app(TenantContext::class)->setSekolahId($schoolId === null ? null : (int) $schoolId);
        }
    }
}
