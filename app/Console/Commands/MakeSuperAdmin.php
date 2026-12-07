<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-super-admin {email} {--name=Platform Admin}')]
#[Description('Create or reset the platform super admin (password is asked, never passed on the command line)')]
class MakeSuperAdmin extends Command
{
    public function handle(): int
    {
        $password = $this->secret('Password (min 10 characters)');
        if (strlen((string) $password) < 10 || $password !== $this->secret('Repeat password')) {
            $this->error('Passwords are too short or do not match.');

            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'role' => 'super_admin', 'tenant_id' => null, 'is_active' => true, 'password' => $password],
        );

        $this->info('Super admin ready: '.$this->argument('email'));

        return self::SUCCESS;
    }
}
