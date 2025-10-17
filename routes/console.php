<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    /** @var \Illuminate\Console\Command $this */
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('shifts:auto-complete-shifts')
    ->everyMinute()
    ->timezone('Australia/Perth')
    ->withoutOverlapping();

Schedule::command('barbers:sync-availability')
    ->everyFiveMinutes()
    ->timezone('Australia/Perth')
    ->withoutOverlapping();

