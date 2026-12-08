<x-filament-panels::page>
    @php
        $subjects = $this->getSubjects();
        $homework = $this->getHomework();
        $passScore = config()->integer('journal.pass_score');
    @endphp

    <style>
        .mm-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(22rem, 1fr)); }
        .mm-card { border: 1px solid var(--gray-200); border-radius: .75rem; background: white; padding: 1rem 1.25rem; }
        .dark .mm-card { border-color: var(--gray-700); background: var(--gray-900); }
        .mm-head { display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start; }
        .mm-subject { font-weight: 600; }
        .mm-meta { font-size: .8125rem; color: var(--gray-500); }
        .mm-final { font-size: 1.75rem; font-weight: 700; line-height: 1; text-align: right; }
        .mm-final.is-failing, .mm-mark.is-failing { color: var(--danger-600); }
        .mm-marks { display: flex; flex-wrap: wrap; gap: .375rem; margin-top: .875rem; }
        .mm-mark { display: inline-flex; flex-direction: column; align-items: center; min-width: 2.5rem; padding: .25rem .375rem; border-radius: .5rem; background: var(--gray-100); font-weight: 600; }
        .dark .mm-mark { background: var(--gray-800); }
        .mm-mark.is-absent { color: var(--warning-600); }
        .mm-mark.is-weighty { box-shadow: inset 0 0 0 1px var(--gray-400); }
        .mm-mark-date { font-size: .625rem; font-weight: 400; color: var(--gray-500); }
        .mm-foot { margin-top: .875rem; font-size: .8125rem; color: var(--gray-500); }
        .mm-homework { display: grid; gap: .75rem; font-size: .875rem; }
    </style>

    @if ($subjects === [])
        <div class="mm-card mm-meta">{{ __('You are not assigned to a group yet.') }}</div>
    @endif

    <div class="mm-grid">
        @foreach ($subjects as $subject)
            <section class="mm-card" wire:key="subject-{{ $subject['journal']->id }}">
                <div class="mm-head">
                    <div>
                        <div class="mm-subject">{{ $subject['journal']->subject->name ?? '' }}</div>
                        <div class="mm-meta">{{ $subject['journal']->teacher->name ?? __('No teacher') }}</div>
                    </div>
                    <div>
                        <div @class(['mm-final', 'is-failing' => $subject['result']->isFailing()])>{{ $subject['result']->final() ?? '—' }}</div>
                        <div class="mm-meta">{{ __('average :value', ['value' => \App\Support\Grading::format($subject['result']->average)]) }}</div>
                    </div>
                </div>

                <div class="mm-marks">
                    @forelse ($subject['marks'] as $mark)
                        <span
                            @class([
                                'mm-mark',
                                'is-failing' => $mark->score !== null && $mark->score < $passScore,
                                'is-absent' => $mark->absence !== null && $mark->score === null,
                                'is-weighty' => $mark->lesson->type->weight() > 1,
                            ])
                            title="{{ $mark->lesson->type->getLabel() }}: {{ $mark->lesson->topic }}"
                        >
                            {{ $mark->value()->label() }}
                            <span class="mm-mark-date">{{ $mark->lesson->held_on->format('d.m') }}</span>
                        </span>
                    @empty
                        <span class="mm-meta">{{ __('No marks yet.') }}</span>
                    @endforelse
                </div>

                <div class="mm-foot">
                    {{ trans_choice(':count absence|:count absences', $subject['result']->absences, ['count' => $subject['result']->absences]) }}@if ($subject['result']->unexcused > 0), {{ __(':count without a valid reason', ['count' => $subject['result']->unexcused]) }}@endif
                </div>
            </section>
        @endforeach
    </div>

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
</x-filament-panels::page>
