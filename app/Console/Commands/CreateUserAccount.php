<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateUserAccount extends Command
{
    protected $signature = 'app:users:create {name} {email} {role : student, staff, or admin}';

    protected $description = 'Create a provisioned Student, Staff/Felo, or Admin account';

    public function handle(): int
    {
        $name = trim($this->argument('name'));
        $email = strtolower(trim($this->argument('email')));
        $role = strtolower(trim($this->argument('role')));

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide a name and a valid email address.');

            return self::FAILURE;
        }

        if (! in_array($role, User::ROLES, true)) {
            $this->error('Role must be student, staff, or admin.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('An account already exists for that email address.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (at least 12 characters)');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || strlen($password) < 12 || ! hash_equals($password, (string) $confirmation)) {
            $this->error('Passwords must match and contain at least 12 characters.');

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'email_verified_at' => now(),
        ]);

        $this->info("Created {$role} account for {$email}.");

        return self::SUCCESS;
    }
}
