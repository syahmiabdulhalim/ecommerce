<?php

namespace App\Demo\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PlatformAdmin extends Command
{
    protected $signature = 'platform:admin {email} {--generate : Generate a random password and print it once}';

    protected $description = 'Create or update the platform (agency owner) user';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error(__('platform.cmd_invalid_email'));

            return self::FAILURE;
        }

        if ($this->option('generate')) {
            $password = Str::password(20, symbols: false);
        } else {
            $password = (string) $this->secret(__('platform.cmd_password_prompt'));
            if (Validator::make(['p' => $password], ['p' => ['required', 'string', 'min:12', 'max:255']])->fails()) {
                $this->error(__('platform.cmd_password_short'));

                return self::FAILURE;
            }
            if ($password !== (string) $this->secret(__('platform.cmd_password_confirm'))) {
                $this->error(__('platform.cmd_password_mismatch'));

                return self::FAILURE;
            }
        }

        // MySQL's unique(store_id, email) does not cover NULL store_id, so look the user up ourselves.
        $user = User::where('role', 'platform')->whereNull('store_id')->where('email', $email)->first() ?? new User;
        $user->forceFill(['name' => $user->name ?? 'Platform', 'email' => $email, 'role' => 'platform', 'store_id' => null, 'password' => $password])->save();

        $this->info(__('platform.cmd_saved', ['email' => $email]));
        if ($this->option('generate')) {
            $this->line(__('platform.cmd_generated', ['password' => $password]));
        }

        return self::SUCCESS;
    }
}
