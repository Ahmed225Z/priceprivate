<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** يعمل أو يرقّي مستخدم لأدمن. الدخول بجوجل، فالإيميل لازم يطابق إيميل جوجل. */
class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : Google account email}';

    protected $description = 'Create or promote a user to admin (login is via Google, so use the Google email)';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first() ?? new User(['email' => $email, 'name' => 'أدمن المنصة']);
        $user->forceFill(['role' => User::ROLE_ADMIN, 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        $this->info("{$email} is now admin. Sign in with Google, then open /admin.");

        return self::SUCCESS;
    }
}
