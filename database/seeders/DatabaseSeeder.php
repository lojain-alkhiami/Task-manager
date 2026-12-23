<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Task;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

         User::factory()
        ->count(2)
        ->has(Task::factory()->count(6))
        ->has(Task::factory()->overdue()->count(3))
        ->has(Task::factory()->completed()->count(2))
        ->create();
    }
}
