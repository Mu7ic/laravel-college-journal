<?php

namespace Database\Factories;

use App\Enums\StudyForm;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'ИТ-'.fake()->unique()->numberBetween(100, 999),
            'course' => fake()->numberBetween(1, 3),
            'semester' => 1,
            'study_form' => StudyForm::FullTime,
        ];
    }
}
