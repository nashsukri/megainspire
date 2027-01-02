<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Identity\Actions\ResetTwoStepLogin;
use Illuminate\Console\Command;

/** For an owner who is locked out: needs access to the server, so it proves ownership. */
class ResetTwoStepLoginCommand extends Command
{
    protected $signature = 'inspireone:reset-two-step {email : Email address of the staff account}';

    protected $description = 'Turn two-step login off for an account that lost its phone and recovery codes';

    public function handle(ResetTwoStepLogin $reset): int
    {
        $user = User::query()->where('email', mb_strtolower(trim((string) $this->argument('email'))))->first();

        if ($user === null) {
            $this->error('There is no account with this email address.');

            return self::FAILURE;
        }

        $reset->handle($user, by: null);
        $this->info('Two-step login is off for this account. Sign in with the password and set it up again.');

        return self::SUCCESS;
    }
}
