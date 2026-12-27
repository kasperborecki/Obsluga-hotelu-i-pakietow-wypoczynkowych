<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('hotel:create-super-admin
    {email : Adres e-mail konta superadministratora}
    {--name=Super Administrator : Nazwa wyświetlana}
    {--password= : Hasło; minimum 12 znaków}
')]
#[Description('Tworzy lub aktualizuje konto użytkownika z rolą SUPERADMIN')]
class CreateSuperAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));
        $name = trim((string) $this->option('name'));
        $password = $this->option('password');

        if (! is_string($password) || $password === '') {
            $password = $this->secret('Hasło superadministratora');
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $data = $validator->validated();
        $user = User::query()->updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'password' => Hash::make($data['password']),
                'role' => 'SUPERADMIN',
                'is_active' => true,
            ],
        );

        $this->components->info("Konto SUPERADMIN utworzone: {$user->email}");

        return self::SUCCESS;
    }
}
