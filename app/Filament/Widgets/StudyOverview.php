<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ResolvesCurrentUser;
use App\Models\Lesson;
use App\Models\User;
use App\Support\Grading;
use App\Support\Overview;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * The first numbers each role looks at: the academic office sees the college, a teacher their
 * journals, a student themselves.
 */
class StudyOverview extends StatsOverviewWidget
{
    use ResolvesCurrentUser;

    protected static ?int $sort = 1;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $user = $this->currentUser();
        $overview = Overview::for($user);
        $attendance = $overview->attendance($user->isStudent() ? $user->id : null);

        $average = Stat::make($user->isStudent() ? __('My average') : __('Average mark'), Grading::format($overview->average()))
            ->description(trans_choice(':count subject|:count subjects', $overview->journals->count(), ['count' => $overview->journals->count()]))
            ->descriptionIcon(Heroicon::OutlinedChartBar);

        $present = Stat::make(__('Attendance'), $attendance === null ? '—' : $attendance.'%')
            ->description(__('Share of lessons attended'))
            ->descriptionIcon(Heroicon::OutlinedCalendarDays);

        $debts = Stat::make(__('Debts'), (string) $overview->debts())
            ->description($user->isStudent() ? __('Subjects with a failing final mark') : __('Failing final marks across the journals'))
            ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
            ->color($overview->debts() > 0 ? 'danger' : 'success');

        if ($user->isStudent()) {
            return [$average, $present, $debts];
        }

        return [
            $user->isAdmin()
                ? Stat::make(__('Students'), (string) User::query()->students()->count())
                    ->description(trans_choice(':count journal|:count journals', $overview->journals->count(), ['count' => $overview->journals->count()]))
                    ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                : Stat::make(__('Lessons to mark'), (string) $this->lessonsToMark($user))
                    ->description(__('Recent lessons without a single mark'))
                    ->descriptionIcon(Heroicon::OutlinedPencilSquare),
            $average,
            $present,
            $debts,
        ];
    }

    private function lessonsToMark(User $teacher): int
    {
        return Lesson::query()
            ->whereHas('journal', fn (Builder $journal): Builder => $journal->where('teacher_id', $teacher->getKey()))
            ->where('held_on', '>=', today()->subDays(config()->integer('journal.edit_days')))
            ->doesntHave('marks')
            ->count();
    }
}
