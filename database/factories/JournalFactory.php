<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Journal;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Journal>
 */
class JournalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'subject_id' => Subject::factory(),
            'teacher_id' => User::factory(),
            'hours' => 72,
        ];
    }
}
