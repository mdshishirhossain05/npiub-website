<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The quality CI job does not build front-end assets (that happens in
        // the separate assets job / on the server), so there is no Vite
        // manifest. Neutralise the @vite directive so views still render.
        $this->withoutVite();
    }
}
