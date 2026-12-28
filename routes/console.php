<?php

use App\Commerce;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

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
Schedule::call(function () {
    foreach (User::where('cart_reminders', true)->whereNotNull('email_verified_at')->where('remind_at', '<=', now())->get() as $u) {
        if (User::whereKey($u->id)->where('cart_reminders', true)->where('remind_at', '<=', now())->update(['remind_at' => null])) {
            Commerce::mail($u->email, 'Your GENZPC cart', 'Your selection is saved. Check current availability and manage reminder preferences at '.url('/account'));
        }
    }
})->name('cart-reminders')->hourly()->withoutOverlapping();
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
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping(5);
Schedule::call(function () {
    foreach (DB::table('data_runs')->whereIn('status', ['ready', 'preview'])->where('expires', '<=', now())->get() as $run) {
        if ($run->file) {
            Storage::disk('local')->delete($run->file);
        }
        DB::table('data_runs')->where('id', $run->id)->update(['status' => 'expired', 'file' => null, 'changes' => null]);
    }
})->name('expire-archives')->everyFiveMinutes();
Artisan::command('shop:local', function () {
    if (! app()->environment('local')) {
        $this->error('Local environment required.');

        return 1;
    }
    $up = function ($port) {
        $socket = @fsockopen('127.0.0.1', $port, $error, $message, 0.4);
        if (! $socket) {
            return false;
        }
        fclose($socket);

        return true;
    };
    $program = realpath(base_path('../mariadb-11.8.10-winx64/bin/mariadbd.exe'));
    $config = realpath(base_path('../genzpc-maria-data/my.ini'));
    if (PHP_OS_FAMILY === 'Windows' && config('database.default') === 'mariadb' && config('database.connections.mariadb.port') == 3317 && $program && $config && ! $up(3317)) {
        $process = new Process(['powershell.exe', '-NoProfile', '-Command', 'Start-Process -WindowStyle Hidden -FilePath $env:GENZPC_SERVER -ArgumentList (\'--defaults-file="\'+$env:GENZPC_INI+\'"\')'], base_path(), ['GENZPC_SERVER' => $program, 'GENZPC_INI' => $config]);
        $process->mustRun();
        for ($attempt = 0; $attempt < 30 && ! $up(3317); $attempt++) {
            usleep(400000);
        }
    }
    DB::select('SELECT 1');
    $this->info('Connected to '.DB::connection()->getDatabaseName());
    if ($up(8000)) {
        $this->info('Port 8000 is already active.');

        return 0;
    }
    $server = new Process([PHP_BINARY, 'artisan', 'serve', '--host=127.0.0.1', '--port=8000', '--tries=1'], base_path());
    $worker = new Process([PHP_BINARY, 'artisan', 'schedule:work'], base_path());
    $server->setTimeout(null);
    $worker->setTimeout(null);
    $worker->disableOutput();
    $worker->start();
    try {
        return $server->run(fn ($type, $buffer) => print ($buffer));
    } finally {
        $worker->stop();
    }
});
