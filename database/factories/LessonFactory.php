<?php

namespace Database\Factories;

use App\Enums\LessonType;
use App\Models\Journal;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'held_on' => today(),
            'type' => LessonType::Practice,
            'topic' => fake()->sentence(3),
        ];
    }

    public function type(LessonType $type): static
    {
        return $this->state(fn (array $attributes): array => ['type' => $type]);
    }
}
