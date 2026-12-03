<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

#[Signature('ithub:reset-production {--force : Continue after confirming the production reset}')]
#[Description('Reset all production database tables and create one admin account')]
class ResetProductionDatabase extends Command
{
    use PasswordValidationRules;

    public function handle(): int
    {
        if (! app()->environment('production')) {
            $this->error('Perintah ini hanya dapat dijalankan saat APP_ENV=production.');

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $this->error('Tambahkan --force untuk mengaktifkan reset production.');

            return self::FAILURE;
        }

        $name = $this->ask('Nama admin', 'Sakhandaru');
        $username = $this->ask('Username admin', 'sakhandaru');
        $email = $this->ask('Email admin', 'rifqiagha7@gmail.com');
        $password = $this->secret('Password baru admin');
        $passwordConfirmation = $this->secret('Ulangi password admin');

        $validator = Validator::make([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:80', 'lowercase'],
            'email' => ['required', 'email', 'max:255'],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $this->newLine();
        $this->warn('PERINGATAN: seluruh tabel dan data di database production akan dihapus.');
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");
        $this->line("Target database: {$connection} / {$database}");
        $this->line("Akun admin yang akan dibuat: {$name} ({$username}, {$email})");

        if (! $this->confirm('Saya mengerti dan ingin menghapus seluruh data database production.')) {
            $this->info('Reset dibatalkan. Database tidak diubah.');

            return self::SUCCESS;
        }

        if ($this->ask('Ketik RESET PRODUCTION untuk melanjutkan') !== 'RESET PRODUCTION') {
            $this->info('Konfirmasi tidak cocok. Database tidak diubah.');

            return self::SUCCESS;
        }

        DB::prohibitDestructiveCommands(false);

        try {
            $exitCode = Artisan::call('migrate:fresh', ['--force' => true]);
        } finally {
            DB::prohibitDestructiveCommands();
        }
        $this->output->write(Artisan::output());

        if ($exitCode !== self::SUCCESS) {
            $this->error('Migrasi ulang gagal. Akun admin belum dibuat.');

            return $exitCode;
        }

        $admin = User::query()->create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'system_role' => SystemRole::Admin,
            'is_active' => true,
        ]);

        $admin->forceFill(['email_verified_at' => now()])->save();

        $this->newLine();
        $this->info("Database production berhasil di-reset. Akun admin {$email} sudah aktif.");
        $this->comment('File yang tersimpan di object storage tidak ikut dihapus.');

        return self::SUCCESS;
    }
}
