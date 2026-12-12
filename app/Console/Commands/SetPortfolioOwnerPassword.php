<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

use function Laravel\Prompts\password;

class SetPortfolioOwnerPassword extends Command
{
    protected $signature = 'portfolio:set-password';

    protected $description = 'Create the portfolio owner account or set its password using hidden input';

    public function handle(): int
    {
        $name = config('portfolio.owner.name');
        $email = config('portfolio.owner.email');

        if (! is_string($name) || trim($name) === '') {
            $this->components->error('PORTFOLIO_OWNER_NAME is missing or invalid.');

            return self::FAILURE;
        }

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('PORTFOLIO_OWNER_EMAIL is missing or invalid.');

            return self::FAILURE;
        }

        $owner = User::firstOrNew(['email' => $email]);
        $isNew = ! $owner->exists;

        $owner->name = $name;

        $this->components->info(
            ($isNew ? 'Creating' : 'Updating')." the owner account for {$email}."
        );

        $newPassword = password(
            label: 'Owner password',
            hint: 'At least 12 characters. Input is hidden.',
            validate: fn (string $value) => strlen($value) < 12
                ? 'The password must be at least 12 characters.'
                : null,
        );

        password(
            label: 'Confirm password',
            validate: fn (string $value) => $value !== $newPassword
                ? 'The passwords do not match.'
                : null,
        );

        $owner->password = $newPassword;

        if (! $owner->email_verified_at) {
            $owner->email_verified_at = Carbon::now();
        }

        $owner->save();

        $this->components->info('Owner account is ready. You can now sign in.');

        return self::SUCCESS;
    }
}
