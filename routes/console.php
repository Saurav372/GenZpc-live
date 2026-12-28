<?php

use App\Commerce;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('shop:owner {email}', function () {
    $email = $this->argument('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
        $this->error('Enter an unused email address.');

        return 1;
    }
    $password = $this->secret('New password (at least 14 characters)');
    if (strlen($password) < 14) {
        $this->error('Password too short.');

        return 1;
    }
    $user = new User(['name' => 'Owner', 'email' => $email, 'password' => $password]);
    $user->admin = true;
    $user->role = 'owner';
    $user->save();
    $this->info('Owner account created.');
});
Artisan::command('shop:expire', function () {
    Commerce::expire();
});
Schedule::command('shop:expire')->everyMinute()->withoutOverlapping();
Artisan::command('shop:outbox', function () {
    foreach (DB::table('messages')->where('status', 'pending')->orderBy('id')->limit(50)->get() as $m) {
        if (! DB::table('messages')->where(['id' => $m->id, 'status' => 'pending'])->update(['status' => 'processing'])) {
            continue;
        }
        try {
            Mail::raw($m->body, fn ($mail) => $mail->to($m->recipient)->subject($m->subject));
            $status = config('mail.default') === 'log' ? 'logged' : 'sent';
        } catch (Throwable $e) {
            report($e);
            $status = 'failed';
        }
        DB::table('messages')->where('id', $m->id)->update(['status' => $status, 'updated_at' => now()]);
    }
});
Schedule::command('shop:outbox')->everyMinute()->withoutOverlapping();
