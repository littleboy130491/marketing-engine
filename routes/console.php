<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
