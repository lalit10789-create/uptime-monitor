<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeout (seconds)
    |--------------------------------------------------------------------------
    |
    | If a website does not respond within this many seconds it is considered
    | unreachable and a down alert will be triggered.
    |
    */
    'timeout_seconds' => (int) env('MONITOR_TIMEOUT_SECONDS', 10),

    /*
    |--------------------------------------------------------------------------
    | Check Interval (minutes)
    |--------------------------------------------------------------------------
    |
    | How often to check each website. Matches the scheduler frequency.
    |
    */
    'schedule_minutes' => (int) env('MONITOR_SCHEDULE_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Max Websites Per Client
    |--------------------------------------------------------------------------
    |
    | Enforced at the application layer. Changing this value here and in
    | the corresponding validation rule is all that is needed at scale.
    |
    */
    'max_websites_per_client' => 10,

];
