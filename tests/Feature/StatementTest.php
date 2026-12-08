<?php

namespace Tests\Feature;

use App\Enums\LessonType;
use App\Enums\StudyForm;
use App\Filament\Pages\Statement;
use App\Filament\Resources\Groups\Pages\ManageGroups;
use App\Models\Group;
use App\Models\Journal;
use App\Models\Lesson;
use App\Models\Mark;
use App\Models\Subject;
use App\Models\User;
use App\Support\Overview;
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

    public function test_the_statement_keeps_each_semester_apart(): void
    {
        $group = Group::factory()->create(['course' => 2, 'semester' => 1]);
        $student = User::factory()->student($group)->create();
        $earlier = Journal::factory()->for($group)->for(Subject::factory()->create(['short_name' => 'Прогр.']))->create(['course' => 1, 'semester' => 2]);
        $current = Journal::factory()->for($group)->for(Subject::factory()->create(['short_name' => 'БД']))->create();
        Mark::factory()->for(Lesson::factory()->for($earlier))->create(['student_id' => $student->id, 'score' => 3]);
        Mark::factory()->for(Lesson::factory()->for($current))->create(['student_id' => $student->id, 'score' => 5]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Statement::class)
            ->assertSet('term', 3)
            ->assertSee('БД')
            ->assertSee('5,00')
            ->assertDontSee('Прогр.')
            ->set('term', 2)
            ->assertSee('Прогр.')
            ->assertSee('3,00')
            ->assertDontSee('БД')
            ->set('term', 4)
            ->assertSet('term', 3);
    }

    public function test_the_dashboard_counts_only_the_current_semester(): void
    {
        $group = Group::factory()->create(['course' => 1, 'semester' => 2]);
        $student = User::factory()->student($group)->create();
        $earlier = Journal::factory()->for($group)->create(['semester' => 1]);
        Mark::factory()->for(Lesson::factory()->for($earlier))->create(['student_id' => $student->id, 'score' => 2]);

        $overview = Overview::for(User::factory()->admin()->create());

        $this->assertSame(0, $overview->debts());
        $this->assertSame([], $overview->atRisk());
    }

    public function test_a_group_cannot_be_in_a_later_year_than_its_form_of_study_allows(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageGroups::class)
            ->callAction('create', ['name' => 'ИТ-41', 'study_form' => StudyForm::FullTime->value, 'course' => 4])
            ->assertHasFormErrors(['course']);

        Livewire::test(ManageGroups::class)
            ->callAction('create', ['name' => 'ИТ-41з', 'study_form' => StudyForm::PartTime->value, 'course' => 4])
            ->assertHasNoFormErrors();

        $this->assertSame(['ИТ-41з'], Group::query()->pluck('name')->all());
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
