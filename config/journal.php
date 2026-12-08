<?php

return [

    /*
     * The marking scale. Russian colleges use 2 to 5; set JOURNAL_MAX_SCORE=10 for a ten-point scale.
     */
    'min_score' => (int) env('JOURNAL_MIN_SCORE', 2),
    'max_score' => (int) env('JOURNAL_MAX_SCORE', 5),

    /*
     * A final mark below this one is a failed subject.
     */
    'pass_score' => (int) env('JOURNAL_PASS_SCORE', 3),

    /*
     * A teacher can set or change marks for this many days after the lesson. Later only the
     * academic office can correct them.
     */
    'edit_days' => (int) env('JOURNAL_EDIT_DAYS', 7),

    /*
     * Academic hours in one lesson, used to show how much of the planned hours has been taught.
     */
    'lesson_hours' => (int) env('JOURNAL_LESSON_HOURS', 2),

    /*
     * How many years a programme takes. A group cannot be in a later year than its form allows.
     */
    'study_years' => [
        'full_time' => (int) env('JOURNAL_FULL_TIME_YEARS', 3),
        'part_time' => (int) env('JOURNAL_PART_TIME_YEARS', 4),
    ],

    /*
     * Demo mode: the login page offers one-click sign-in as the seeded academic office, teacher
     * or student, accounts are read-only and the data is re-seeded every night.
     */
    'demo' => (bool) env('JOURNAL_DEMO', false),

];
