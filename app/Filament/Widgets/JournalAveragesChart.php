<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ResolvesCurrentUser;
use App\Models\User;
use App\Support\Overview;
use Filament\Widgets\ChartWidget;

/**
 * The average mark of every journal side by side, so a weak group or subject stands out.
 */
class JournalAveragesChart extends ChartWidget
{
    use ResolvesCurrentUser;

    protected static ?int $sort = 2;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isStudent();
    }

    public function getHeading(): string
    {
        return __('Average mark by journal');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['min' => config()->integer('journal.min_score'), 'max' => config()->integer('journal.max_score')]],
        ];
    }

    /**
     * @return array{labels: list<string>, datasets: list<array{label: string, data: list<float|null>}>}
     */
    public function getData(): array
    {
        $overview = Overview::for($this->currentUser());
        $labels = [];
        $data = [];

        foreach ($overview->journals as $journal) {
            $average = $overview->average($journal->id);
            $labels[] = ($journal->group->name ?? '').' '.($journal->subject->short_name ?? '');
            $data[] = $average === null ? null : round($average, 2);
        }

        return [
            'labels' => $labels,
            'datasets' => [['label' => __('Average mark'), 'data' => $data]],
        ];
    }
}
