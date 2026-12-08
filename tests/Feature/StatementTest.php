<?php

namespace Tests\Feature;

use App\Enums\LessonType;
use App\Filament\Pages\Statement;
use App\Models\Group;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\Mark;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_statement_shows_final_marks_and_debts(): void
    {
        $group = Group::factory()->create(['name' => 'ИТ-21']);
        $strong = User::factory()->student($group)->create(['name' => 'Анна Петрова']);
        $weak = User::factory()->student($group)->create(['name' => 'Степан Жуков']);
        $journal = Journal::factory()->for($group)->for(Subject::factory()->create(['short_name' => 'БД']))->create();
        $test = Lesson::factory()->for($journal)->type(LessonType::Test)->create();
        Mark::factory()->for($test)->create(['student_id' => $strong->id, 'score' => 5]);
        Mark::factory()->for($test)->create(['student_id' => $weak->id, 'score' => 2]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Statement::class)
            ->assertSeeInOrder(['БД', 'Анна Петрова', '5,00', 'Успевает', 'Степан Жуков', '2,00', '1 задолженность']);
    }

    public function test_a_teacher_sees_only_the_groups_they_teach_or_curate(): void
    {
        $teacher = User::factory()->create();
        Journal::factory()->for(Group::factory()->create(['name' => 'ИТ-21']))->create(['teacher_id' => $teacher->id]);
        Group::factory()->create(['name' => 'ИТ-22', 'curator_id' => $teacher->id]);
        $foreign = Group::factory()->create(['name' => 'ЭК-11']);
        User::factory()->student($foreign)->create(['name' => 'Чужой Студент']);

        $this->actingAs($teacher);

        Livewire::test(Statement::class, ['groupId' => $foreign->id])
            ->assertSee('ИТ-21')
            ->assertSee('ИТ-22')
            ->assertDontSee('ЭК-11')
            ->assertDontSee('Чужой Студент');
    }

    public function test_the_statement_downloads_as_csv(): void
    {
        $group = Group::factory()->create();
        $student = User::factory()->student($group)->create(['name' => 'Анна Петрова']);
        $journal = Journal::factory()->for($group)->for(Subject::factory()->create(['name' => 'Базы данных']))->create();
        Mark::factory()->for(Lesson::factory()->for($journal))->create(['student_id' => $student->id, 'score' => 4]);

        $this->actingAs(User::factory()->admin()->create());

        $download = Livewire::test(Statement::class)->callAction('export');
        $download->assertFileDownloaded();

        $content = base64_decode($download->effects['download']['content']);
        $this->assertStringContainsString('Студент;"Базы данных"', $content);
        $this->assertStringContainsString('"Анна Петрова";4;4,00;0;0;0', $content);
    }
}
