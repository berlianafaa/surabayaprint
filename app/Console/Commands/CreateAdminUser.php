<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('admin:create-user')]
#[Description('Create a dedicated administrator account')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        $attributes = [
            'name' => $this->ask('Nama admin'),
            'username' => $this->ask('Username admin'),
            'email' => $this->ask('Email admin'),
            'password' => $this->secret('Password admin (minimal 12 karakter, huruf dan angka)'),
            'password_confirmation' => $this->secret('Konfirmasi password admin'),
        ];

        $validator = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z][A-Za-z0-9._@+-]*$/', Rule::unique(User::class, 'username')],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $validated = $validator->validated();
        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'admin',
        ]);

        $this->components->info("Akun admin {$user->username} berhasil dibuat.");

        return self::SUCCESS;
    }
}
