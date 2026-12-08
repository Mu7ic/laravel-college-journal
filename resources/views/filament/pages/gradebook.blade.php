<x-filament-panels::page>
    @php
        $journal = $this->getJournal();
        $grid = $this->getGrid();
        $hours = $this->getHours();
        $corrections = $this->getCorrections();
        $passScore = config()->integer('journal.pass_score');
    @endphp

    <style>
        .gb-toolbar { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; }
        .gb-meta { font-size: .875rem; color: var(--gray-500); }
        .gb-wrap { overflow-x: auto; border: 1px solid var(--gray-200); border-radius: .75rem; background: white; }
        .dark .gb-wrap { border-color: var(--gray-700); background: var(--gray-900); }
        .gb-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: .875rem; }
        .gb-table th, .gb-table td { border-bottom: 1px solid var(--gray-200); border-right: 1px solid var(--gray-100); padding: 0; text-align: center; white-space: nowrap; }
        .dark .gb-table th, .dark .gb-table td { border-color: var(--gray-800); }
        .gb-table tbody tr:last-child td { border-bottom: 0; }
        .gb-table thead th { background: var(--gray-50); font-weight: 500; vertical-align: bottom; }
        .dark .gb-table thead th { background: var(--gray-950); }
        .gb-name { position: sticky; left: 0; z-index: 1; background: white; text-align: left !important; padding: .5rem .75rem !important; min-width: 12rem; }
        .gb-table thead .gb-name { background: var(--gray-50); }
        .dark .gb-name { background: var(--gray-900); }
        .dark .gb-table thead .gb-name { background: var(--gray-950); }
        .gb-lesson { display: block; width: 100%; padding: .375rem .25rem; min-width: 3rem; cursor: pointer; line-height: 1.2; }
        .gb-lesson:hover { background: var(--gray-100); }
        .dark .gb-lesson:hover { background: var(--gray-800); }
        .gb-lesson-date { font-weight: 600; }
        .gb-lesson-type { font-size: .6875rem; color: var(--gray-500); }
        .gb-lesson-type.is-test { color: var(--warning-600); font-weight: 600; }
        .gb-lesson-type.is-exam { color: var(--danger-600); font-weight: 600; }
        .gb-cell { width: 3rem; height: 2.25rem; border: 0; background: transparent; text-align: center; font: inherit; font-weight: 600; color: inherit; outline: none; }
        .gb-cell:focus { box-shadow: inset 0 0 0 2px var(--primary-500); border-radius: .25rem; }
        .gb-cell.is-locked { display: inline-flex; align-items: center; justify-content: center; color: var(--gray-500); }
        .gb-cell.is-failing { color: var(--danger-600); }
        .gb-cell.is-absent { color: var(--warning-600); }
        .gb-sum { padding: .5rem .75rem !important; font-variant-numeric: tabular-nums; }
        .gb-sum.is-failing { color: var(--danger-600); font-weight: 600; }
        .gb-final { font-weight: 700; }
        .gb-empty { padding: 2rem 1rem; text-align: center; color: var(--gray-500); font-size: .875rem; }
        .gb-hint { font-size: .8125rem; color: var(--gray-500); }
        .gb-changes { display: grid; gap: .5rem; font-size: .875rem; }
        .gb-change { display: flex; flex-wrap: wrap; gap: .25rem .75rem; align-items: baseline; }
        .gb-change-marks { font-weight: 600; }
    </style>

    <div class="gb-toolbar">
        <div style="min-width: 18rem">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="journalId" aria-label="{{ __('Journal') }}">
                    @foreach ($this->getJournalOptions() as $groupName => $subjects)
                        <optgroup label="{{ $groupName }}">
                            @foreach ($subjects as $id => $subjectName)
                                <option value="{{ $id }}">{{ $groupName }} · {{ $subjectName }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        @if ($journal)
            <div class="gb-meta">
                {{ $journal->teacher->name ?? __('No teacher') }}
                · {{ __(':taught of :planned hours taught', $hours) }}
            </div>
        @endif
    </div>

    @if ($journal === null)
        <div class="gb-wrap"><div class="gb-empty">{{ __('You have no journals yet. The academic office assigns them.') }}</div></div>
    @else
        @if (count($months = $this->getMonths()) > 1)
            <x-filament::tabs>
                @foreach ($months as $key => $label)
                    <x-filament::tabs.item :active="$month === $key" wire:click="$set('month', '{{ $key }}')">
                        {{ $label }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        @endif

        <div class="gb-wrap">
            @if ($grid['lessons'] === [])
                <div class="gb-empty">{{ __('No lessons yet. Add the first one with the button above.') }}</div>
            @else
                <table
                    class="gb-table"
                    x-data="{
                        move(event, rowStep, columnStep) {
                            const cell = event.target;
                            const next = this.$root.querySelector(
                                `[data-row='${Number(cell.dataset.row) + rowStep}'][data-column='${Number(cell.dataset.column) + columnStep}']`,
                            );
                            if (next) { event.preventDefault(); next.focus(); next.select(); }
                        },
                    }"
                >
                    <thead>
                        <tr>
                            <th class="gb-name">{{ __('Student') }}</th>
                            @foreach ($grid['lessons'] as $column)
                                <th wire:key="lesson-{{ $column['lesson']->id }}">
                                    <button
                                        type="button"
                                        class="gb-lesson"
                                        title="{{ $column['lesson']->type->getLabel() }}: {{ $column['lesson']->topic }}"
                                        wire:click="mountAction('editLesson', { lesson: {{ $column['lesson']->id }} })"
                                    >
                                        <span class="gb-lesson-date">{{ $column['lesson']->held_on->format('d.m') }}</span><br>
                                        <span @class([
                                            'gb-lesson-type',
                                            'is-test' => $column['lesson']->type === \App\Enums\LessonType::Test,
                                            'is-exam' => $column['lesson']->type === \App\Enums\LessonType::Exam,
                                        ])>{{ $column['lesson']->type->abbreviation() }}</span>
                                    </button>
                                </th>
                            @endforeach
                            <th class="gb-sum">{{ __('Average') }}</th>
                            <th class="gb-sum">{{ __('Final') }}</th>
                            <th class="gb-sum" title="{{ __('Absences: without a valid reason / all') }}">{{ __('Absences') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($grid['rows'] as $rowIndex => $row)
                            <tr wire:key="student-{{ $row['student']->id }}">
                                <td class="gb-name">{{ $row['student']->name }}</td>
                                @foreach ($grid['lessons'] as $columnIndex => $column)
                                    @php
                                        $value = $row['cells'][$column['lesson']->id] ?? null;
                                        $state = [
                                            'is-failing' => $value?->score !== null && $value->score < $passScore,
                                            'is-absent' => $value?->absence !== null && $value->score === null,
                                        ];
                                    @endphp
                                    <td>
                                        @if ($column['editable'])
                                            <input
                                                type="text"
                                                inputmode="text"
                                                maxlength="4"
                                                autocomplete="off"
                                                @class(['gb-cell', ...$state])
                                                value="{{ $value?->label() }}"
                                                aria-label="{{ $row['student']->name }}, {{ $column['lesson']->held_on->format('d.m') }}"
                                                data-row="{{ $rowIndex }}"
                                                data-column="{{ $columnIndex }}"
                                                wire:key="cell-{{ $column['lesson']->id }}-{{ $row['student']->id }}-{{ $version }}-{{ $value?->label() }}"
                                                wire:change="saveMark({{ $column['lesson']->id }}, {{ $row['student']->id }}, $event.target.value)"
                                                x-on:keydown.enter="move($event, 1, 0)"
                                                x-on:keydown.down="move($event, 1, 0)"
                                                x-on:keydown.up="move($event, -1, 0)"
                                                x-on:focus="$el.select()"
                                            >
                                        @else
                                            <span @class(['gb-cell', 'is-locked', ...$state])>{{ $value?->label() }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td @class(['gb-sum', 'is-failing' => $row['result']->isFailing()])>{{ \App\Support\Grading::format($row['result']->average) }}</td>
                                <td @class(['gb-sum', 'gb-final', 'is-failing' => $row['result']->isFailing()])>{{ $row['result']->final() ?? '—' }}</td>
                                <td class="gb-sum">{{ $row['result']->absences === 0 ? '—' : $row['result']->unexcused.' / '.$row['result']->absences }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <p class="gb-hint">
            {{ __('Type a mark from :min to :max, «н» for an absence, «у» for an absence with a valid reason, or «н4» when the lesson was made up. A test counts twice and an exam three times.', ['min' => config()->integer('journal.min_score'), 'max' => config()->integer('journal.max_score')]) }}
            {{ __('A teacher can change marks for :days days after the lesson.', ['days' => config()->integer('journal.edit_days')]) }}
        </p>

        @if ($corrections->isNotEmpty())
            <x-filament::section :heading="__('Corrected marks')" collapsible>
                <div class="gb-changes">
                    @foreach ($corrections as $change)
                        <div class="gb-change" wire:key="change-{{ $change->id }}">
                            <span>{{ $change->student->name ?? '' }}</span>
                            <span class="gb-meta">{{ __('lesson of :date', ['date' => $change->lesson->held_on->format('d.m')]) }}</span>
                            <span class="gb-change-marks">{{ $change->old_value }} → {{ $change->new_value ?? '—' }}</span>
                            <span class="gb-meta">{{ $change->user->name ?? '' }}, {{ $change->created_at->format('d.m.Y H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
