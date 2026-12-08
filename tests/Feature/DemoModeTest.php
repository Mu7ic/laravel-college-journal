<?php

namespace Tests\Feature;

use App\Filament\Widgets\JournalAveragesChart;
use App\Filament\Widgets\LessonsToMark;
use App\Filament\Widgets\MyRecentMarks;
use App\Filament\Widgets\StudentsAtRisk;
use App\Filament\Widgets\StudyOverview;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_click_sign_in_works_only_in_demo_mode(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/demo-login/teacher')->assertNotFound();
        $this->get('/login')->assertDontSee('Демо: вход в один клик');

        config(['journal.demo' => true]);

        $this->get('/login')->assertSee('Демо: вход в один клик');
        $this->post('/demo-login/teacher')->assertRedirect();
        $this->assertAuthenticatedAs(User::query()->where('email', DatabaseSeeder::TEACHER_EMAIL)->sole());
    }

    public function test_accounts_are_read_only_on_the_demo(): void
    {
        $office = User::factory()->admin()->create();
        $teacher = User::factory()->create();

        $this->assertTrue($office->can('update', $teacher));

        config(['journal.demo' => true]);

        $this->assertFalse($office->can('update', $teacher));
        $this->assertFalse($office->can('delete', $teacher));
        $this->assertFalse($office->can('create', User::class));
    }

    public function test_every_role_gets_its_own_dashboard_on_the_seeded_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->actingAs(User::query()->where('email', DatabaseSeeder::ADMIN_EMAIL)->sole());
        $this->get('/')->assertOk();
        Livewire::test(StudyOverview::class)->assertSee('Студенты')->assertSee('Посещаемость');
        Livewire::test(StudentsAtRisk::class)->assertSee('Глеб Титов');
        $this->assertTrue(JournalAveragesChart::canView());
        $this->assertFalse(LessonsToMark::canView());

        $this->actingAs(User::query()->where('email', DatabaseSeeder::TEACHER_EMAIL)->sole());
        $this->get('/')->assertOk();
        Livewire::test(StudyOverview::class)->assertSee('Занятия без оценок');
        Livewire::test(LessonsToMark::class)->assertOk();
        Livewire::test(StudentsAtRisk::class)->assertDontSee('Компьютерные сети');

        $this->actingAs(User::query()->where('email', DatabaseSeeder::STUDENT_EMAIL)->sole());
        $this->get('/')->assertOk();
        Livewire::test(StudyOverview::class)->assertSee('Мой средний балл');
        Livewire::test(MyRecentMarks::class)->assertOk();
        $this->assertFalse(StudentsAtRisk::canView());
    }
}
