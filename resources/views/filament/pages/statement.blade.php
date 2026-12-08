<x-filament-panels::page>
    @php($statement = $this->getStatement())

    <style>
        .st-toolbar { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; }
        .st-meta { font-size: .875rem; color: var(--gray-500); }
        .st-wrap { overflow-x: auto; border: 1px solid var(--gray-200); border-radius: .75rem; background: white; }
        .dark .st-wrap { border-color: var(--gray-700); background: var(--gray-900); }
        .st-table { border-collapse: collapse; width: 100%; font-size: .875rem; }
        .st-table th, .st-table td { border-bottom: 1px solid var(--gray-200); padding: .5rem .75rem; text-align: center; white-space: nowrap; }
        .dark .st-table th, .dark .st-table td { border-color: var(--gray-800); }
        .st-table tbody tr:last-child td { border-bottom: 0; }
        .st-table thead th { background: var(--gray-50); font-weight: 500; }
        .dark .st-table thead th { background: var(--gray-950); }
        .st-table .st-name { text-align: left; }
        .st-final { font-weight: 700; }
        .st-average { display: block; font-size: .6875rem; color: var(--gray-500); font-weight: 400; }
        .is-failing { color: var(--danger-600); }
        .st-empty { padding: 2rem 1rem; text-align: center; color: var(--gray-500); font-size: .875rem; }
    </style>

    <div class="st-toolbar">
        <div style="min-width: 14rem">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="groupId" aria-label="{{ __('Group') }}">
                    @foreach ($this->getGroupOptions() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        @if ($statement['group'])
            <div class="st-meta">
                {{ $statement['group']->studyLabel() }}
                @if ($statement['group']->curator)
                    · {{ __('curator: :name', ['name' => $statement['group']->curator->name]) }}
                @endif
            </div>
        @endif
    </div>

    @if ($statement['group'] && count($statement['group']->terms()) > 1)
        <x-filament::tabs>
            @foreach ($statement['group']->terms() as $item)
                <x-filament::tabs.item :active="$statement['term']->number() === $item->number()" wire:click="$set('term', {{ $item->number() }})">
                    {{ $item->label() }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>
    @endif

    <div class="st-wrap">
        @if ($statement['rows'] === [])
            <div class="st-empty">{{ __('There are no students in this group yet.') }}</div>
        @else
            @if ($statement['journals']->isEmpty())
                <div class="st-empty" style="border-bottom: 1px solid var(--gray-200)">{{ __('There are no journals for this semester.') }}</div>
            @endif
            <table class="st-table">
                <thead>
                    <tr>
                        <th class="st-name">{{ __('Student') }}</th>
                        @foreach ($statement['journals'] as $journal)
                            <th title="{{ $journal->subject->name ?? '' }}">{{ $journal->subject->short_name ?? '' }}</th>
                        @endforeach
                        <th>{{ __('Average') }}</th>
                        <th title="{{ __('Absences: without a valid reason / all') }}">{{ __('Absences') }}</th>
                        <th>{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($statement['rows'] as $row)
                        <tr wire:key="row-{{ $row['student']->id }}">
                            <td class="st-name">{{ $row['student']->name }}</td>
                            @foreach ($row['results'] as $result)
                                <td @class(['st-final', 'is-failing' => $result->isFailing()])>
                                    {{ $result->final() ?? '—' }}
                                    @if ($result->average !== null)
                                        <span class="st-average">{{ \App\Support\Grading::format($result->average) }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td>{{ \App\Support\Grading::format($row['average']) }}</td>
                            <td>{{ $row['absences'] === 0 ? '—' : $row['unexcused'].' / '.$row['absences'] }}</td>
                            <td>
                                @if ($row['debts'] > 0)
                                    <x-filament::badge color="danger">{{ trans_choice(':count debt|:count debts', $row['debts'], ['count' => $row['debts']]) }}</x-filament::badge>
                                @else
                                    <x-filament::badge color="success">{{ __('Doing well') }}</x-filament::badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-filament-panels::page>
