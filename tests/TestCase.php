<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Ai\Embeddings;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never call a real embeddings API from tests: every test gets fake
        // embeddings unless it sets up its own with Embeddings::fake(...).
        Embeddings::fake();
    }
}
