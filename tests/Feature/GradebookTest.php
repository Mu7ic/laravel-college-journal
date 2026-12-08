<?php

namespace Tests\Feature;

use App\Enums\Absence;
use App\Enums\LessonType;
use App\Filament\Pages\Gradebook;
use App\Models\Group;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\Mark;
use App\Models\MarkChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GradebookTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_teacher_puts_marks_and_absences_in_their_journal(): void
    {
        [$journal, $student] = $this->journalWithStudent();
        $lesson = Lesson::factory()->for($journal)->create();

        $this->actingAs($journal->teacher);

        Livewire::test(Gradebook::class)
            ->assertSee($student->name)
            ->call('saveMark', $lesson->id, $student->id, '5');

        $this->assertSame(5, Mark::query()->sole()->score);

        Livewire::test(Gradebook::class)->call('saveMark', $lesson->id, $student->id, 'н4');

        $mark = Mark::query()->sole();
        $this->assertSame(4, $mark->score);
        $this->assertSame(Absence::Unexcused, $mark->absence);

        Livewire::test(Gradebook::class)->call('saveMark', $lesson->id, $student->id, '');

        $this->assertSame(0, Mark::query()->count());
        $this->assertSame(['5', 'н4', null], MarkChange::query()->orderBy('id')->pluck('new_value')->all());
    }

    public function test_an_entry_outside_the_scale_is_rejected_and_the_stored_mark_stays(): void
    {
        [$journal, $student] = $this->journalWithStudent();
        $lesson = Lesson::factory()->for($journal)->create();
        Mark::factory()->for($lesson)->create(['student_id' => $student->id, 'score' => 4]);

        $this->actingAs($journal->teacher);

        Livewire::test(Gradebook::class)
            ->call('saveMark', $lesson->id, $student->id, '7')
            ->assertNotified('Введите оценку от 2 до 5, «н» или «у».');

        $this->assertSame(4, Mark::query()->sole()->score);
        $this->assertSame(0, MarkChange::query()->count());
    }

    public function test_a_teacher_cannot_mark_in_someone_elses_journal(): void
    {
        [$journal, $student] = $this->journalWithStudent();
        $lesson = Lesson::factory()->for($journal)->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(Gradebook::class, ['journalId' => $journal->id])
            ->assertDontSee($student->name)
            ->call('saveMark', $lesson->id, $student->id, '5')
            ->assertNotFound();

        $this->assertSame(0, Mark::query()->count());
    }

    public function test_marks_close_for_the_teacher_after_the_edit_window_but_the_academic_office_can_correct_them(): void
    {
        [$journal, $student] = $this->journalWithStudent();
        $lesson = Lesson::factory()->for($journal)->create(['held_on' => today()->subDays(config()->integer('journal.edit_days') + 1)]);
        Mark::factory()->for($lesson)->create(['student_id' => $student->id, 'score' => 3]);

        $this->actingAs($journal->teacher);

        Livewire::test(Gradebook::class, ['month' => $lesson->held_on->format('Y-m')])
            ->call('saveMark', $lesson->id, $student->id, '5')
            ->assertForbidden();

        $this->assertSame(3, Mark::query()->sole()->score);

        $office = User::factory()->admin()->create();
        $this->actingAs($office);

        Livewire::test(Gradebook::class, ['journalId' => $journal->id])
            ->call('saveMark', $lesson->id, $student->id, '4')
            ->assertSee('Исправленные оценки');

        $this->assertSame(4, Mark::query()->sole()->score);

        $change = MarkChange::query()->sole();
        $this->assertSame(['3', '4', $office->id], [$change->old_value, $change->new_value, $change->user_id]);
    }

    public function test_a_teacher_adds_a_lesson_to_their_journal(): void
    {
        [$journal] = $this->journalWithStudent();

        $this->actingAs($journal->teacher);

        Livewire::test(Gradebook::class)
            ->callAction('addLesson', [
                'held_on' => today()->toDateString(),
                'type' => LessonType::Test->value,
                'topic' => 'Контрольная по запросам',
            ])
            ->assertHasNoActionErrors()
            ->assertSee(today()->format('d.m'));

        $lesson = $journal->lessons()->sole();
        $this->assertSame(LessonType::Test, $lesson->type);
        $this->assertSame('Контрольная по запросам', $lesson->topic);
    }

    public function test_a_student_cannot_open_the_journal(): void
    {
        [, $student] = $this->journalWithStudent();

        $this->actingAs($student)->get('/journal')->assertForbidden();
    }

    /**
     * @return array{Journal, User}
     */
    private function journalWithStudent(): array
    {
        $group = Group::factory()->create();
        $student = User::factory()->student($group)->create();
        $journal = Journal::factory()->for($group)->create();

        return [$journal->load('teacher'), $student];
    }
}
