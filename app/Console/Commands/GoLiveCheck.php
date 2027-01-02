<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Events\Models\Event;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Read-only go-live readiness report. Changes nothing; exits non-zero when a blocking item fails.
 *
 *   php artisan inspireone:check
 */
class GoLiveCheck extends Command
{
    protected $signature = 'inspireone:check';

    protected $description = 'Check configuration and content for go-live readiness (read-only)';

    /** @var list<array{0: string, 1: string, 2: string}> [status, check, detail] */
    protected array $results = [];

    public function handle(SettingsRepository $settings): int
    {
        $this->environment();
        $this->infrastructure();
        $this->content($settings);

        $this->table(['Status', 'Check', 'Detail'], array_map(fn (array $row) => [
            match ($row[0]) {
                'fail' => '<fg=red>FAIL</>',
                'warn' => '<fg=yellow>WARN</>',
                default => '<fg=green>OK</>',
            },
            $row[1],
            $row[2],
        ], $this->results));

        $failures = count(array_filter($this->results, fn ($r) => $r[0] === 'fail'));
        $warnings = count(array_filter($this->results, fn ($r) => $r[0] === 'warn'));

        if ($failures > 0) {
            $this->error("{$failures} blocking item(s) and {$warnings} warning(s). Not ready for go-live.");

            return self::FAILURE;
        }

        $warnings > 0
            ? $this->warn("No blocking items; {$warnings} warning(s) to review.")
            : $this->info('All checks passed.');

        return self::SUCCESS;
    }

    protected function environment(): void
    {
        $this->check(app()->isProduction(), 'fail', 'APP_ENV is production', 'currently "'.app()->environment().'"');
        $this->check(! config('app.debug'), 'fail', 'APP_DEBUG is off', 'debug pages expose code and configuration');
        $this->check(filled(config('app.key')), 'fail', 'APP_KEY is set', 'run php artisan key:generate once');

        $url = (string) config('app.url');
        $this->check(str_starts_with($url, 'https://'), 'fail', 'APP_URL uses https', $url ?: 'not set');
        $this->check(
            ! Str::contains($url, ['localhost', '127.0.0.1', '.test']),
            'fail',
            'APP_URL is the public domain',
            $url ?: 'not set',
        );
        $this->check((bool) config('session.secure'), 'fail', 'SESSION_SECURE_COOKIE is true', 'cookies must only travel over https');

        $mailer = (string) config('mail.default');
        $this->check(! in_array($mailer, ['log', 'array'], true), 'fail', 'Mail is delivered', "MAIL_MAILER is \"{$mailer}\"");
        $from = (string) config('mail.from.address');
        $this->check(
            filled($from) && ! Str::endsWith($from, ['@example.com', '.test']),
            'fail',
            'MAIL_FROM_ADDRESS is a real mailbox',
            $from ?: 'not set',
        );

        $queue = (string) config('queue.default');
        $this->check($queue !== 'sync', 'warn', 'Queue runs in the background', "QUEUE_CONNECTION is \"{$queue}\" (needs a queue worker)");
        $this->check($this->logLevel() !== 'debug', 'warn', 'LOG_LEVEL is not debug', 'debug logs grow quickly and may hold personal data');
        $this->check(! config('inspireone.seed_demo_data'), 'fail', 'SEED_DEMO_DATA is off', 'demo content must never be seeded in production');
    }

    protected function infrastructure(): void
    {
        try {
            DB::connection()->getPdo();
            $this->pass('Database is reachable', DB::connection()->getDriverName());
        } catch (Throwable $e) {
            $this->results[] = ['fail', 'Database is reachable', Str::limit($e->getMessage(), 120)];

            return;
        }

        /** @var Migrator $migrator */
        $migrator = app('migrator');
        $pending = array_diff(
            array_keys($migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()))),
            $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [],
        );
        $this->check($pending === [], 'fail', 'All migrations have run', count($pending).' pending: run php artisan migrate --force');

        $admins = User::query()->where('is_active', true)->whereHas('roles', fn ($query) => $query->where('name', RoleName::SuperAdmin->value))->count();
        $this->check($admins > 0, 'fail', 'An active Super Admin exists', 'run db:seed --class=SuperAdminSeeder');

        $withoutCode = User::query()->where('is_active', true)->whereNull('app_authentication_secret')
            ->whereHas('roles', fn ($query) => $query->where('name', RoleName::SuperAdmin->value))->count();
        $this->check($withoutCode === 0, 'warn', 'Super Admins use two-step login', "{$withoutCode} not set up yet: they are asked at their next sign-in");

        $placeholder = User::query()->where('email', 'like', '%.test')->orWhere('email', 'like', '%@example.com')->count();
        $this->check($placeholder === 0, 'warn', 'No placeholder user accounts', "{$placeholder} account(s) on .test/example.com addresses");

        $this->check(file_exists(public_path('storage')), 'fail', 'Public storage link exists', 'run php artisan storage:link');
        $this->check(file_exists(public_path('build/manifest.json')), 'fail', 'Front-end assets are built', 'run npm ci && npm run build');
    }

    protected function content(SettingsRepository $settings): void
    {
        foreach ([
            'contact.email' => 'Contact email',
            'contact.phone' => 'Contact phone',
            'contact.notification_email' => 'Team mailbox for inquiries',
        ] as $key => $label) {
            $this->check(filled($settings->get($key)), 'warn', "{$label} is set", 'InspireONE > Settings');
        }

        $this->check(
            filled($settings->get('bcl.participant_access_url')) || filled($settings->get('bcl.consultation_url')),
            'warn',
            'BCL.my links are configured',
            'InspireONE > Settings > BCL Integration',
        );

        $demo = Event::query()->where('title', 'like', 'Demo:%')->count()
            + PortfolioProject::query()->where('title', 'like', 'Demo:%')->count()
            + MediaPost::query()->where('title', 'like', 'Demo:%')->count();
        $this->check($demo === 0, 'fail', 'No demo records remain', "{$demo} event/portfolio/media record(s) titled \"Demo:\"");

        foreach (['privacy-policy' => 'Privacy Policy', 'terms-and-conditions' => 'Terms & Conditions'] as $slug => $label) {
            $page = CmsPage::query()->where('slug', $slug)->first();
            $this->check(
                $page !== null && ! str_contains((string) $page->body, 'must be reviewed by legal counsel'),
                'warn',
                "{$label} reviewed",
                $page ? 'still contains the draft notice' : 'page missing',
            );
        }
    }

    /** Lowest level written by the default log channel (a "stack" has no level of its own: use its channels'). */
    protected function logLevel(): string
    {
        $default = (string) config('logging.default');
        $channel = (array) config("logging.channels.{$default}");
        $names = ($channel['driver'] ?? null) === 'stack' ? (array) ($channel['channels'] ?? []) : [$default];
        $levels = array_map(fn (string $name) => (string) config("logging.channels.{$name}.level", 'debug'), $names);

        return in_array('debug', $levels, true) || $levels === [] ? 'debug' : $levels[0];
    }

    protected function check(bool $ok, string $severity, string $label, string $detail): void
    {
        $ok ? $this->pass($label) : $this->results[] = [$severity, $label, $detail];
    }

    protected function pass(string $label, string $detail = ''): void
    {
        $this->results[] = ['ok', $label, $detail];
    }
}
