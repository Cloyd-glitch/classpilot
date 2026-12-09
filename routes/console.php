<?php

use App\Models\ReportExport;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('classpilot:send-event-reminders')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('model:prune', ['--model' => [ReportExport::class]])
    ->daily()
    ->withoutOverlapping();
