<?php

use App\Services\ArchiveBackup;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('simarsip:backup', function (ArchiveBackup $backup): void {
    $this->info('Backup berhasil: '.$backup->run('Otomatis'));
})->purpose('Cadangkan database dan dokumen SIMARSIP');

Schedule::command('simarsip:backup')->dailyAt('04:00')->timezone('Asia/Jakarta')->withoutOverlapping();
