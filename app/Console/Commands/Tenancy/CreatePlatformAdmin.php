<?php

namespace App\Console\Commands\Tenancy;

use App\Models\Central\PlatformAdmin;
use App\Models\Central\PlatformAuditLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('platform:admin {email} {--name= : Display name} {--password= : Password (prompted if left out; avoid shell history)} {--reset-two-factor : Remove the admin\'s authenticator app (lost device); they must set up a new one at next sign-in}')]
#[Description('Create or reset a platform administrator for the central console')]
class CreatePlatformAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower((string) $this->argument('email'));

        if ($this->option('reset-two-factor')) {
            $admin = PlatformAdmin::query()->where('email', $email)->first();

            if ($admin === null) {
                $this->components->error("No platform admin {$email}.");

                return self::FAILURE;
            }

            $admin->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
            PlatformAuditLog::create(['platform_admin_id' => null, 'event' => 'platform.two_factor_reset', 'properties' => ['admin' => $admin->id, 'via' => 'console']]);
            $this->components->info("Two-factor sign-in was reset for {$email}. They must set up an authenticator app at their next sign-in.");

            return self::SUCCESS;
        }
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

        $admin = PlatformAdmin::withTrashed()->firstOrNew(['email' => $email]);
        $admin->forceFill(['name' => $this->option('name') ?: ($admin->name ?? Str::before($email, '@')), 'password' => $password, 'is_active' => true, 'deleted_at' => null])->save();

        $this->components->info("Platform admin {$email} is ready.");

        return self::SUCCESS;
    }
}
