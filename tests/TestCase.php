<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // لا نحتاج ملفات الواجهة المبنية (npm run build) أثناء الاختبار
        $this->withoutVite();
    }
}
