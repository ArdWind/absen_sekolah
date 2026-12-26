<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits(): array
    {
        if (config('database.default') !== 'sqlite') {
            $this->fail('Aborting test BEFORE RefreshDatabase: database.default is '.config('database.default').', expected sqlite.');
        }

        return parent::setUpTraits();
    }
}
