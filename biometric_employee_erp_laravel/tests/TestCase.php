<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $compiledViews = sys_get_temp_dir().DIRECTORY_SEPARATOR.'biometric-erp-test-views-'.getmypid();

        if (! is_dir($compiledViews)) {
            mkdir($compiledViews, 0777, true);
        }

        config(['view.compiled' => $compiledViews]);
        $this->withoutVite();
    }
}
