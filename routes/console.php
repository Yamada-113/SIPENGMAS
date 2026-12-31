<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('deadlines:remind')->daily();

// H-11: Sinkronisasi Google Scholar otomatis setiap 6 bulan (1 Juli & 1 Desember pukul 02:00).
Schedule::command('scholar:sync')->cron('0 2 1 7,12 *');
