<x-filament-panels::page>
    @php
        $me = auth()->id();
        $group = $this->getGroup();
        $current = $this->getTerm();
        $overview = $this->getOverview();
        $journal = $this->getJournal();
        $grid = $this->getGrid($journal);
        $months = $this->getMonths($journal);
        $homework = $this->getHomework();
        $passScore = config()->integer('journal.pass_score');
        $format = fn (?float $average): string => \App\Support\Grading::format($average);
    @endphp

    <style>
        .mm-meta { font-size: .875rem; color: var(--gray-500); }
        .mm-wrap { overflow-x: auto; border: 1px solid var(--gray-200); border-radius: .75rem; background: white; }
        .dark .mm-wrap { border-color: var(--gray-700); background: var(--gray-900); }
        .mm-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: .875rem; }
        .mm-table th, .mm-table td { border-bottom: 1px solid var(--gray-200); border-right: 1px solid var(--gray-100); padding: .5rem .625rem; text-align: center; white-space: nowrap; }
        .dark .mm-table th, .dark .mm-table td { border-color: var(--gray-800); }
        .mm-table tbody tr:last-child td { border-bottom: 0; }
        .mm-table thead th { background: var(--gray-50); font-weight: 500; vertical-align: bottom; }
        .dark .mm-table thead th { background: var(--gray-950); }
        .mm-name { position: sticky; left: 0; z-index: 1; background: white; text-align: left !important; min-width: 12rem; }
        .mm-table thead .mm-name { background: var(--gray-50); }
        .dark .mm-name { background: var(--gray-900); }
        .dark .mm-table thead .mm-name { background: var(--gray-950); }
        .mm-table tr.is-me td { background: var(--primary-50); font-weight: 600; }
        .dark .mm-table tr.is-me td { background: color-mix(in srgb, var(--primary-500) 14%, var(--gray-900)); }
        .mm-you { margin-left: .375rem; font-size: .6875rem; font-weight: 500; color: var(--primary-600); }
        .mm-subject { font: inherit; font-weight: 600; color: var(--primary-600); cursor: pointer; }
        .mm-subject:hover { text-decoration: underline; }
        .mm-final { font-weight: 700; }
        .mm-average { display: block; font-size: .6875rem; color: var(--gray-500); font-weight: 400; }
        .mm-lesson-date { font-weight: 600; }
        .mm-lesson-type { font-size: .6875rem; color: var(--gray-500); }
        .mm-lesson-type.is-test { color: var(--warning-600); font-weight: 600; }
        .mm-lesson-type.is-exam { color: var(--danger-600); font-weight: 600; }
        .mm-mark { font-weight: 600; }
        .is-failing { color: var(--danger-600); }
        .is-absent { color: var(--warning-600); }
        .mm-empty { padding: 2rem 1rem; text-align: center; color: var(--gray-500); font-size: .875rem; }
        .mm-homework { display: grid; gap: .75rem; font-size: .875rem; }
    </style>

    @if ($group === null || $current === null)
        <div class="mm-wrap"><div class="mm-empty">{{ __('You are not assigned to a group yet.') }}</div></div>
    @else
        <div class="mm-meta">{{ $group->studyLabel() }}</div>

        @if (count($group->terms()) > 1)
            <x-filament::tabs>
                @foreach ($group->terms() as $item)
                    <x-filament::tabs.item :active="$current->number() === $item->number()" wire:click="$set('term', {{ $item->number() }})">
                        {{ $item->label() }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        @endif

        <x-filament::tabs>
            <x-filament::tabs.item :active="$journal === null" wire:click="$set('journalId', null)">
                {{ __('All subjects') }}
            </x-filament::tabs.item>
            @foreach ($overview['journals'] as $item)
                <x-filament::tabs.item :active="$journal?->id === $item->id" wire:click="$set('journalId', {{ $item->id }})">
                    {{ $item->subject->short_name ?? '' }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        @if ($journal === null)
            <div class="mm-wrap">
                @if ($overview['rows'] === [])
                    <div class="mm-empty">{{ __('There are no students in this group yet.') }}</div>
                @else
                    @if ($overview['journals']->isEmpty())
                        <div class="mm-empty" style="border-bottom: 1px solid var(--gray-200)">{{ __('There are no journals for this semester.') }}</div>
                    @endif
                    <table class="mm-table">
                        <thead>
                            <tr>
                                <th class="mm-name">{{ __('Student') }}</th>
                                @foreach ($overview['journals'] as $item)
                                    <th>
                                        <button type="button" class="mm-subject" title="{{ $item->subject->name ?? '' }}" wire:click="$set('journalId', {{ $item->id }})">
                                            {{ $item->subject->short_name ?? '' }}
                                        </button>
                                    </th>
                                @endforeach
                                <th>{{ __('Average') }}</th>
                                <th title="{{ __('Absences: without a valid reason / all') }}">{{ __('Absences') }}</th>
                                <th>{{ __('Semester') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($overview['rows'] as $row)
                                <tr wire:key="row-{{ $row['student']->id }}" @class(['is-me' => $row['student']->id === $me])>
                                    <td class="mm-name">
                                        {{ $row['student']->name }}@if ($row['student']->id === $me)<span class="mm-you">{{ __('you') }}</span>@endif
                                    </td>
                                    @foreach ($row['results'] as $result)
                                        <td @class(['mm-final', 'is-failing' => $result->isFailing()])>
                                            {{ $result->final() ?? '—' }}
                                            @if ($result->average !== null)
                                                <span class="mm-average">{{ $format($result->average) }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td>{{ $format($row['average']) }}</td>
                                    <td>{{ $row['absences'] === 0 ? '—' : $row['unexcused'].' / '.$row['absences'] }}</td>
                                    <td>
                                        @if ($row['debts'] > 0)
                                            <x-filament::badge color="danger">{{ __('Not passed') }}</x-filament::badge>
                                        @else
                                            <x-filament::badge color="success">{{ __('Passed') }}</x-filament::badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <p class="mm-meta">{{ __('Pick a subject to see the marks of every lesson.') }}</p>
        @else
            <div class="mm-meta">
                <strong>{{ $journal->subject->name ?? '' }}</strong>
                · {{ $journal->teacher->name ?? __('No teacher') }}
            </div>

            @if (count($months) > 1)
                <x-filament::tabs>
                    @foreach ($months as $key => $label)
                        <x-filament::tabs.item :active="$month === $key" wire:click="$set('month', '{{ $key }}')">
                            {{ $label }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            @endif

            <div class="mm-wrap">
                @if ($grid['lessons'] === [])
                    <div class="mm-empty">{{ __('There are no lessons in this subject yet.') }}</div>
                @else
                    <table class="mm-table">
                        <thead>
                            <tr>
                                <th class="mm-name">{{ __('Student') }}</th>
                                @foreach ($grid['lessons'] as $lesson)
                                    <th wire:key="lesson-{{ $lesson->id }}" title="{{ $lesson->type->getLabel() }}: {{ $lesson->topic }}">
                                        <span class="mm-lesson-date">{{ $lesson->held_on->format('d.m') }}</span><br>
                                        <span @class([
                                            'mm-lesson-type',
                                            'is-test' => $lesson->type === \App\Enums\LessonType::Test,
                                            'is-exam' => $lesson->type === \App\Enums\LessonType::Exam,
                                        ])>{{ $lesson->type->abbreviation() }}</span>
                                    </th>
                                @endforeach
                                <th>{{ __('Average') }}</th>
                                <th>{{ __('Final') }}</th>
                                <th title="{{ __('Absences: without a valid reason / all') }}">{{ __('Absences') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($grid['rows'] as $row)
                                <tr wire:key="student-{{ $row['student']->id }}" @class(['is-me' => $row['student']->id === $me])>
                                    <td class="mm-name">
                                        {{ $row['student']->name }}@if ($row['student']->id === $me)<span class="mm-you">{{ __('you') }}</span>@endif
                                    </td>
                                    @foreach ($grid['lessons'] as $lesson)
                                        @php($value = $row['cells'][$lesson->id] ?? null)
                                        <td @class([
                                            'mm-mark',
                                            'is-failing' => $value?->score !== null && $value->score < $passScore,
                                            'is-absent' => $value?->absence !== null && $value->score === null,
                                        ])>{{ $value?->label() }}</td>
                                    @endforeach
                                    <td @class(['is-failing' => $row['result']->isFailing()])>{{ $format($row['result']->average) }}</td>
                                    <td @class(['mm-final', 'is-failing' => $row['result']->isFailing()])>{{ $row['result']->final() ?? '—' }}</td>
                                    <td>{{ $row['result']->absences === 0 ? '—' : $row['result']->unexcused.' / '.$row['result']->absences }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif

        @if ($homework->isNotEmpty())
            <x-filament::section :heading="__('Homework')">
                <div class="mm-homework">
                    @foreach ($homework as $lesson)
                        <div wire:key="homework-{{ $lesson->id }}">
                            <div><strong>{{ $lesson->journal->subject->name ?? '' }}</strong> <span class="mm-meta">· {{ __('lesson of :date', ['date' => $lesson->held_on->format('d.m')]) }}</span></div>
                            <div>{{ $lesson->homework }}</div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
