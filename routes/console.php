<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Minggu dini hari, jauh dari jam ujian dan jam guru menulis soal.
Schedule::command('ujian:bersihkan-gambar')->weeklyOn(0, '02:00');
