<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSiteAdmin extends Command
{
    protected $signature = 'site:create-admin {--role=owner : Administrative role (owner or editor)}';

    protected $description = 'Create an account with access to the Vietnam Easy Rider admin panel';

    public function handle(): int
    {
        $role = AdminRole::tryFrom($this->option('role'));
        if ($role === null) {
            $this->error('Role must be owner or editor.');

            return self::INVALID;
        }

        $values = [
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Confirm password'),
        ];

        $validator = Validator::make($values, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(12), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($validator->validated());
        $user->admin_role = $role;
        $user->is_admin = $role === AdminRole::Owner;
        $user->save();

        $this->info('Admin account created.');

        return self::SUCCESS;
    }
}
