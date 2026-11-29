<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use Illuminate\Console\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('civicsauti:grant-moderator {email}', function (): int {
    $user = User::query()->where('email', $this->argument('email'))->first();

    if ($user === null) {
        $this->error('No account exists for that email address.');

        return Command::FAILURE;
    }

    if (! $this->confirm("Grant report-moderation access to {$user->email}?")) {
        $this->comment('No account changes were made.');

        return Command::SUCCESS;
    }

    $user->forceFill(['role' => 'moderator'])->save();
    $this->info("{$user->email} can now review reports.");

    return Command::SUCCESS;
})->purpose('Grant report-moderation access to an existing account');
