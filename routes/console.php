<?php

use App\Jobs\SyncPerformanceSource;
use App\Models\PerformanceSource;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

// 05:00 in Jakarta. Days that are not over in the property's own timezone are left for the next run.
Schedule::call(fn () => PerformanceSource::active()->pluck('id')->each(fn (int $id) => SyncPerformanceSource::dispatch($id)))->dailyAt('22:00')->name('marketing:performance-sync');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('marketing:agent {email}', function () {
    $email = $this->argument('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::whereEmail($email)->exists()) {
        $this->error('Supply a valid, unused agent email. Existing accounts are never modified.');

        return 1;
    }
    DB::transaction(function () use ($email) {
        $user = User::create(['name' => 'Marketing agent', 'email' => $email, 'password' => Str::random(64)]);
        $user->givePermissionTo(['marketing.agent', 'sunrice.access', 'sunrice.ai.connect']);
    });
    $this->info('Created an agent for research and proposals. No admin login or campaign launch rights.');
})->purpose('Create a dedicated marketing MCP user');
