<?php

namespace Tests\Feature;

use App\Http\Requests\Public\StorePartnerApplicationRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Keeps the server configuration in deploy/ consistent with itself and free of secrets. */
class DeploymentKitTest extends TestCase
{
    private function kit(string $path): string
    {
        return (string) file_get_contents(base_path('deploy/'.$path));
    }

    /** @return array<string, array{string}> */
    public static function scripts(): array
    {
        $scripts = ['scripts/provision.sh', 'scripts/enable-https.sh', 'scripts/deploy.sh', 'scripts/rollback.sh', 'scripts/backup.sh', 'cpanel/setup.sh', 'cpanel/update.sh'];
        $scripts[] = 'cpanel/cron.sh';
        $scripts[] = 'cpanel/fetch.sh';

        return array_map(fn ($s) => [$s], array_combine($scripts, $scripts));
    }

    #[DataProvider('scripts')]
    public function test_scripts_are_executable_and_stop_on_errors(string $script): void
    {
        $path = base_path('deploy/'.$script);
        $this->assertTrue(is_executable($path), "$script must be executable");
        $this->assertStringStartsWith('#!/usr/bin/env bash', $this->kit($script));
        // cron.sh deliberately continues after a failed deploy (emails, scheduler and backups must still run);
        // fetch.sh handles each failure itself.
        $this->assertStringContainsString(in_array($script, ['cpanel/cron.sh', 'cpanel/fetch.sh'], true) ? 'set -uo pipefail' : 'set -euo pipefail', $this->kit($script));
    }

    public function test_php_fpm_socket_matches_nginx(): void
    {
        preg_match('/^listen = (.+)$/m', $this->kit('php/megainspire-pool.conf'), $m);
        $socket = trim($m[1]);

        foreach (['nginx/megainspire.conf', 'nginx/megainspire-http.conf'] as $file) {
            $this->assertStringContainsString("fastcgi_pass unix:{$socket};", $this->kit($file), $file);
        }
    }

    public function test_upload_limits_fit_the_largest_form(): void
    {
        $ini = parse_ini_string($this->kit('php/99-megainspire.ini'));
        preg_match('/client_max_body_size (\d+)m;/', $this->kit('nginx/megainspire.conf'), $nginx);

        // PHP and Nginx must accept the largest submission the app allows (partner applications), plus form fields.
        $this->assertGreaterThanOrEqual(config('inspireone.uploads.max_kb') / 1024, (int) $ini['upload_max_filesize']);
        $this->assertGreaterThan(config('inspireone.uploads.partner_max_total_kb') / 1024, (int) $ini['post_max_size']);
        $this->assertGreaterThanOrEqual(config('inspireone.uploads.partner_max_files') * count(StorePartnerApplicationRequest::DOCUMENT_FIELDS), (int) $ini['max_file_uploads']);
        $this->assertSame((int) $ini['post_max_size'], (int) $nginx[1]);
    }

    public function test_nginx_never_serves_source_files_or_executes_uploads(): void
    {
        $conf = $this->kit('nginx/megainspire.conf');

        $this->assertStringContainsString('location ~ /\.(?!well-known) { deny all; }', $conf);
        $this->assertStringContainsString('location ~ \.php$ { return 404; }', $conf);
        $this->assertMatchesRegularExpression('/location \^~ \/storage\/ \{.*?\\\\\.\(php\|phtml\|phar\|html\?\|svg\|js\)\$ \{ return 404; \}/s', $conf);
        $this->assertStringContainsString('root __APP_DIR__/current/public;', $conf);
        $this->assertStringContainsString('return 301 https://__DOMAIN__$request_uri;', $conf);
    }

    public function test_production_env_template_is_safe_and_has_no_secrets(): void
    {
        $env = $this->kit('env.production.example');

        foreach (['APP_ENV=production', 'APP_DEBUG=false', 'SESSION_SECURE_COOKIE=true', 'SEED_DEMO_DATA=false', 'QUEUE_CONNECTION=database', 'LOG_LEVEL=warning'] as $line) {
            $this->assertStringContainsString($line."\n", $env, $line);
        }
        foreach (['APP_KEY', 'DB_PASSWORD', 'MAIL_PASSWORD', 'INSPIREONE_ADMIN_PASSWORD'] as $secret) {
            $this->assertMatchesRegularExpression("/^{$secret}=$/m", $env, "{$secret} must be blank in the template");
        }
    }

    public function test_deploy_workflow_is_manual_tested_and_approval_gated(): void
    {
        $workflow = (string) file_get_contents(base_path('.github/workflows/deploy.yml'));

        $this->assertMatchesRegularExpression('/^on:\n  workflow_dispatch:/m', $workflow);
        $this->assertDoesNotMatchRegularExpression('/^  (push|pull_request|schedule):/m', $workflow);
        $this->assertStringContainsString('uses: ./.github/workflows/ci.yml', $workflow);
        $this->assertStringContainsString('name: production', $workflow);
        $this->assertStringContainsString('StrictHostKeyChecking yes', $workflow);
        $this->assertStringContainsString('workflow_call:', (string) file_get_contents(base_path('.github/workflows/ci.yml')));
    }

    public function test_deploy_switches_release_only_after_migrations_and_readiness_check(): void
    {
        $script = $this->kit('scripts/deploy.sh');
        $positions = array_map(fn ($needle) => strpos($script, $needle), [
            '"$PHP" artisan migrate --force', '"$PHP" artisan optimize', '"$PHP" artisan inspireone:check', 'mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"',
        ]);

        $this->assertNotContains(false, $positions);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);
    }

    public function test_cpanel_env_template_uses_mysql_and_has_no_secrets(): void
    {
        $env = $this->kit('cpanel/env.cpanel.example');

        foreach (['APP_ENV=production', 'APP_DEBUG=false', 'SESSION_SECURE_COOKIE=true', 'SEED_DEMO_DATA=false', 'DB_CONNECTION=mysql', 'QUEUE_CONNECTION=database'] as $line) {
            $this->assertStringContainsString($line."\n", $env, $line);
        }
        foreach (['APP_KEY', 'DB_PASSWORD', 'MAIL_PASSWORD', 'INSPIREONE_ADMIN_PASSWORD', 'DB_DATABASE', 'DB_USERNAME'] as $blank) {
            $this->assertMatchesRegularExpression("/^{$blank}=$/m", $env, "{$blank} must be blank in the template");
        }
    }

    public function test_cpanel_scripts_never_delete_the_existing_website_and_skip_root_only_steps(): void
    {
        $setup = $this->kit('cpanel/setup.sh');
        $this->assertStringNotContainsString('rm -rf', $setup);
        $this->assertStringContainsString('mv "$DOCROOT" "$aside"', $setup);
        $this->assertStringContainsString('RELOAD_SERVICES=0', $this->kit('cpanel/update.sh'));
        $this->assertStringContainsString('if [[ "$RELOAD_SERVICES" == "1" ]]', $this->kit('scripts/deploy.sh'));
    }

    public function test_cpanel_cron_can_reset_two_step_login_for_a_locked_out_owner(): void
    {
        $cron = file_get_contents(base_path('deploy/cpanel/cron.sh'));

        // "--" keeps whatever the file contains from being read as an option.
        $this->assertStringContainsString('inspireone:reset-two-step -- "$email"', $cron);
        $this->assertStringContainsString('RESET-TWO-STEP', file_get_contents(base_path('docs/DEPLOYMENT_CPANEL.md')));
    }

    public function test_apache_htaccess_blocks_hidden_files_and_scripts_in_uploads(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('RewriteRule (^|/)\\.(?!well-known/) - [F,L]', $htaccess);
        $this->assertStringContainsString('RewriteRule ^storage/.*\\.(php[0-9]?|phtml|phar|html?|svg|js)$ - [F,L,NC]', $htaccess);
        $this->assertStringContainsString('max-age=31536000, immutable', $htaccess);
    }
}
