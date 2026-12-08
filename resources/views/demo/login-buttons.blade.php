<div style="display: grid; gap: .75rem; margin-top: .5rem">
    <div style="text-align: center; font-size: .875rem; color: var(--gray-500)">
        {{ __('Demo: sign in with one click') }}
    </div>
    <div style="display: grid; gap: .5rem">
        @foreach (['teacher' => __('As a teacher'), 'student' => __('As a student'), 'admin' => __('As the academic office')] as $role => $label)
            <form method="POST" action="{{ route('demo.login', ['role' => $role]) }}">
                @csrf
                <x-filament::button type="submit" color="gray" outlined class="w-full" style="width: 100%">
                    {{ $label }}
                </x-filament::button>
            </form>
        @endforeach
    </div>
    <div style="text-align: center; font-size: .75rem; color: var(--gray-400)">
        {{ __('Demo data is reset every night.') }}
    </div>
</div>
