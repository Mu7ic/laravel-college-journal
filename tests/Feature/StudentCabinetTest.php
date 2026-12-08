<?php

namespace Tests\Feature;

use App\Filament\Pages\MyMarks;
use App\Models\Group;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\Mark;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentCabinetTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_sees_their_own_marks_and_homework_but_not_other_groups(): void
    {
        $group = Group::factory()->create();
        $student = User::factory()->student($group)->create();
        $classmate = User::factory()->student($group)->create();
        $journal = Journal::factory()->for($group)->for(Subject::factory()->create(['name' => 'Базы данных']))->create();
        $lesson = Lesson::factory()->for($journal)->create(['topic' => 'Индексы', 'homework' => 'Построить индекс для таблицы заказов']);
        Mark::factory()->for($lesson)->create(['student_id' => $student->id, 'score' => 5]);
        Mark::factory()->for($lesson)->create(['student_id' => $classmate->id, 'score' => 2]);
        Journal::factory()->for(Subject::factory()->create(['name' => 'Чужая дисциплина']))->create();

        $this->actingAs($student);

        Livewire::test(MyMarks::class)
            ->assertSee('Базы данных')
            ->assertSee('средний 5,00')
            ->assertSee('Построить индекс для таблицы заказов')
            ->assertDontSee('2,00')
            ->assertDontSee('Чужая дисциплина');
    }

    public function test_a_student_reaches_nothing_but_their_cabinet(): void
    {
        $this->actingAs(User::factory()->student()->create());

        $this->get('/my-marks')->assertOk();

        foreach (['/journal', '/statement', '/students', '/staff', '/groups', '/subjects', '/journals'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_a_teacher_does_not_manage_the_college(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/my-marks')->assertForbidden();

        foreach (['/students', '/staff', '/groups', '/subjects', '/journals'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }
}
