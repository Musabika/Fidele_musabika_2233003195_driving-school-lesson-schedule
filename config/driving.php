<?php

return [
    /*
    | Number of practical driving hours the school recommends before a student
    | books the driving test. Used for the progress ring on the student dashboard.
    */
    'recommended_hours' => (int) env('DRIVING_RECOMMENDED_HOURS', 20),

    /* Currency shown next to lesson prices. */
    'currency' => env('DRIVING_CURRENCY', 'RWF'),
];
