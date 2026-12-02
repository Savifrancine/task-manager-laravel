<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Une "factory" fabrique des tâches de test avec des valeurs au hasard.
 *
 *   Task::factory()->count(15)->create();          // 15 tâches
 *   Task::factory()->create(['status' => 'done']); // on impose une valeur
 *
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'priority' => fake()->randomElement(TaskPriority::cases()),
            'status' => TaskStatus::Todo,
            'due_date' => null,
        ];
    }
}
