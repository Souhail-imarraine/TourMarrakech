<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run against anything but a dedicated test database.
     *
     * The test database now lives on the same MySQL server as the development one, so a
     * stale config cache or a bad phpunit.xml edit is all that separates a test run from
     * dropping every development table — RefreshDatabase migrates fresh, no questions
     * asked. This runs before parent::setUp() boots the app and applies that trait.
     */
    protected function setUp(): void
    {
        $this->guardAgainstNonTestDatabase();

        parent::setUp();
    }

    private function guardAgainstNonTestDatabase(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'mysql';

        // In-memory and file-backed SQLite runs cannot clobber a shared server.
        if ($connection === 'sqlite') {
            return;
        }

        $database = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '';

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing to run tests against database [{$database}]: the name must end in '_test'. ".
                'Check the DB_DATABASE value in phpunit.xml, and clear any cached config.'
            );
        }
    }
}
