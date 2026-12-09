<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    public function test_seeding_admin_users_fails_when_password_is_not_configured(): void
    {
        config()->set('app.admin_seed_password', '');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('LAB_ADMIN_SEED_PASSWORD must be set before seeding admin users.');

        (new DatabaseSeeder)->run();
    }
}
