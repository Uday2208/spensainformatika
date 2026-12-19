<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Test tidak boleh bergantung pada hasil build Vite di disk;
        // aset diverifikasi terpisah saat build/deploy.
        $this->withoutVite();
    }
}
