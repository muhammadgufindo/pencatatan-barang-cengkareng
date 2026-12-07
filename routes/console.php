<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Demo publik: kembalikan data ke kondisi awal (dipanggil otomatis tiap malam di container).
Artisan::command('demo:reset', function () {
    if (! config('app.demo')) {
        $this->error('APP_DEMO=false, reset dibatalkan.');

        return 1;
    }
    Storage::disk('local')->deleteDirectory('photos');
    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    $this->info('Data demo dikembalikan ke kondisi awal.');
})->purpose('Reset data demo (hanya bila APP_DEMO=true)');
