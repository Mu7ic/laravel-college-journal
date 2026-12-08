<?php

namespace Database\Factories;

use App\Models\Lesson;
use App\Models\Mark;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mark>
 */
class MarkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory(),
            'student_id' => User::factory()->student(),
            'score' => 4,
        ];
    }
}
