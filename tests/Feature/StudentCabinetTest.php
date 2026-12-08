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

    public function test_a_student_sees_the_whole_group_in_every_subject_of_the_group(): void
    {
        $group = Group::factory()->create();
        $student = User::factory()->student($group)->create(['name' => 'Алиева Мадина']);
        $classmate = User::factory()->student($group)->create(['name' => 'Борисов Тимур']);
        $journal = Journal::factory()->for($group)->for(Subject::factory()->create(['name' => 'Базы данных', 'short_name' => 'БД']))->create();
        $lesson = Lesson::factory()->for($journal)->create(['topic' => 'Индексы', 'homework' => 'Построить индекс для таблицы заказов']);
        Mark::factory()->for($lesson)->create(['student_id' => $student->id, 'score' => 5]);
        Mark::factory()->for($lesson)->create(['student_id' => $classmate->id, 'score' => 2]);

        $this->actingAs($student);

        Livewire::test(MyMarks::class)
            ->assertSee('БД')
            ->assertSee('Построить индекс для таблицы заказов')
            ->assertSeeInOrder(['Алиева Мадина', '5,00', 'Пройден', 'Борисов Тимур', '2,00', 'Не пройден'])
            ->set('journalId', $journal->id)
            ->assertSee('Базы данных')
            ->assertSee($lesson->held_on->format('d.m'))
            ->assertSee('Борисов Тимур')
            ->assertSee('2,00');
    }

    public function test_a_student_is_not_told_how_many_debts_a_classmate_has(): void
    {
        $group = Group::factory()->create();
        $student = User::factory()->student($group)->create();
        $classmate = User::factory()->student($group)->create();

        foreach (['БД', 'Сети'] as $subject) {
            $journal = Journal::factory()->for($group)->for(Subject::factory()->create(['short_name' => $subject]))->create();
            Mark::factory()->for(Lesson::factory()->for($journal))->create(['student_id' => $classmate->id, 'score' => 2]);
        }

        $this->actingAs($student);

        Livewire::test(MyMarks::class)
            ->assertSee('Не пройден')
            ->assertDontSee('задолженност');
    }

    public function test_a_student_can_look_back_at_an_earlier_semester(): void
    {
        $group = Group::factory()->create(['course' => 1, 'semester' => 2]);
        $student = User::factory()->student($group)->create();
        $first = Journal::factory()->for($group)->for(Subject::factory()->create(['short_name' => 'Прогр.']))->create(['semester' => 1]);
        Journal::factory()->for($group)->for(Subject::factory()->create(['short_name' => 'БД']))->create();
        Mark::factory()->for(Lesson::factory()->for($first))->create(['student_id' => $student->id, 'score' => 3]);

        $this->actingAs($student);

        Livewire::test(MyMarks::class)
            ->assertSet('term', 2)
            ->assertSee('БД')
            ->assertDontSee('Прогр.')
            ->set('term', 1)
            ->assertSee('Прогр.')
            ->assertSee('3,00')
            ->assertDontSee('БД')
            ->set('term', 5)
            ->assertSet('term', 2);
    }

    public function test_a_student_does_not_see_the_journals_of_other_groups(): void
    {
        $student = User::factory()->student(Group::factory()->create())->create();
        $foreign = Journal::factory()->for(Subject::factory()->create(['name' => 'Чужая дисциплина', 'short_name' => 'ЧД']))->create();
        $outsider = User::factory()->student($foreign->group)->create(['name' => 'Чужой Студент']);
        Mark::factory()->for(Lesson::factory()->for($foreign))->create(['student_id' => $outsider->id, 'score' => 4]);

        $this->actingAs($student);

        Livewire::test(MyMarks::class, ['journalId' => $foreign->id])
            ->assertSet('journalId', null)
            ->assertDontSee('Чужая дисциплина')
            ->assertDontSee('Чужой Студент')
            ->set('journalId', $foreign->id)
            ->assertSet('journalId', null)
            ->assertDontSee('Чужой Студент');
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
