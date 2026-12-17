<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AturAkun extends Command
{
    protected $signature = 'akun:atur {username} {password}';

    protected $description = 'Membuat atau memperbarui akun login (akun pertama pada tabel users)';

    public function handle(): int
    {
        $username = trim($this->argument('username'));
        $password = $this->argument('password');

        if (strlen($password) < 4) {
            $this->error('Password minimal 4 karakter.');

            return self::FAILURE;
        }

        $pemakaiLain = DB::table('users')
            ->where('username', $username)
            ->orderBy('id')
            ->first();

        $akun = $pemakaiLain ?: DB::table('users')->orderBy('id')->first();

        if ($akun) {
            DB::table('users')->where('id', $akun->id)->update([
                'username'   => $username,
                'password'   => Hash::make($password),
                'updated_at' => now(),
            ]);
            $this->info('Akun yang ada berhasil diperbarui.');
        } else {
            DB::table('users')->insert([
                'name'       => $username,
                'username'   => $username,
                'password'   => Hash::make($password),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->info('Akun baru berhasil dibuat.');
        }

        // Verifikasi: membaca ulang dari database dan mencocokkan password
        $cek = DB::table('users')->where('username', $username)->first();

        if ($cek && Hash::check($password, $cek->password)) {
            $this->info('VERIFIKASI BERHASIL: username dan password cocok.');
        } else {
            $this->error('VERIFIKASI GAGAL: password tidak cocok dengan data tersimpan.');
        }

        $this->line('Database yang dipakai: ' . DB::connection()->getDatabaseName());
        $this->table(
            ['id', 'username'],
            DB::table('users')->orderBy('id')->get(['id', 'username'])->map(fn ($u) => (array) $u)->all()
        );

        return self::SUCCESS;
    }
}