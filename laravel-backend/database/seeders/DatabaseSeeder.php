<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Demo/sample data now lives in database/schema.sql (imported directly via
 * mysql CLI or phpMyAdmin - see the main README), not in this seeder, since
 * the schema itself was generated externally and already ships with sample
 * users, courses, groups, topics, quizzes, etc.
 *
 * Run database/fix_password_hashes.sql after importing schema.sql so the
 * seeded demo accounts have a real, working password ("password").
 *
 * Keep this class around for any *additional* Laravel-specific seeding you
 * want later (e.g. more Sanctum tokens, test fixtures for automated tests).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Sample data comes from database/schema.sql, not this seeder.');
        $this->command?->info('Run database/fix_password_hashes.sql if you have not already, then log in with any seeded email + password "password".');
    }
}
