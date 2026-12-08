<?php

use Illuminate\Support\Facades\Schedule;

// The public demo starts every day from the same seeded data.
Schedule::command('migrate:fresh', ['--seed' => true, '--force' => true])
    ->dailyAt('04:00')
    ->when(fn (): bool => config('journal.demo') === true)
    ->name('demo-reset')
    ->withoutOverlapping();
