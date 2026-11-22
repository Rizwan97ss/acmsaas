<?php

namespace App\Console\Commands\Tenancy;

use App\Models\Central\PlatformAdmin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('platform:admin {email} {--name= : Display name} {--password= : Password (prompted if left out; avoid shell history)}')]
#[Description('Create or reset a platform administrator for the central console')]
class CreatePlatformAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower((string) $this->argument('email'));
        $password = (string) ($this->option('password') ?: $this->secret('Password (at least 12 characters, mixed case and a number)'));

        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $admin = PlatformAdmin::query()->firstOrNew(['email' => $email]);
        $admin->forceFill(['name' => $this->option('name') ?: ($admin->name ?? Str::before($email, '@')), 'password' => $password])->save();

        $this->components->info("Platform admin {$email} is ready.");

        return self::SUCCESS;
    }
}
