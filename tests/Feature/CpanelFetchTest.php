<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/** Runs deploy/cpanel/fetch.sh with a stand-in for curl, so nothing is downloaded. */
class CpanelFetchTest extends TestCase
{
    private const RELEASE = 'megainspire-release-abc1234.tar.gz';

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/mi-fetch-'.bin2hex(random_bytes(6));
        foreach (['app/current', 'app/shared', 'app/incoming/done', 'github', 'bin'] as $folder) {
            File::makeDirectory("{$this->dir}/{$folder}", recursive: true);
        }
        // The stand-in serves files from github/ and, like the real one, fails when a file isn't there.
        File::put("{$this->dir}/bin/curl", <<<'SH'
            #!/usr/bin/env bash
            echo "$*" >> "$FAKE_GITHUB/../requests.txt"
            url="${!#}"; out=/dev/stdout
            while [[ $# -gt 0 ]]; do [[ "$1" == "--output" ]] && out="$2"; shift; done
            [[ -f "$FAKE_GITHUB/${url##*/}" ]] || { echo "curl: (22) The requested URL returned error: 404"; exit 22; }
            cat "$FAKE_GITHUB/${url##*/}" > "$out"
            SH);
        chmod("{$this->dir}/bin/curl", 0755);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    private function publish(string $content, ?string $checksum = null, string $name = self::RELEASE): void
    {
        File::put("{$this->dir}/github/{$name}", $content);
        File::put("{$this->dir}/github/release.txt", ($checksum ?? hash('sha256', $content))."  {$name}\n");
    }

    /** Runs the script as if five minutes had passed, and returns what it logged. */
    private function fetch(bool $later = true): string
    {
        if ($later) {
            File::delete("{$this->dir}/app/shared/.last-fetch-check");
        }
        Process::env(['APP_DIR' => "{$this->dir}/app", 'FAKE_GITHUB' => "{$this->dir}/github", 'PATH' => "{$this->dir}/bin:".getenv('PATH')])
            ->run(['bash', base_path('deploy/cpanel/fetch.sh')])->throw();

        return (string) @file_get_contents("{$this->dir}/app/incoming/fetch-log.txt");
    }

    private function requests(): int
    {
        return count((array) @file("{$this->dir}/requests.txt"));
    }

    public function test_a_published_version_is_fetched_once_so_a_rollback_stays_rolled_back(): void
    {
        $this->assertStringContainsString('No published version', $this->fetch());

        $this->publish('first');
        $this->assertStringContainsString('Fetched '.self::RELEASE, $this->fetch());
        $file = "{$this->dir}/app/incoming/".self::RELEASE;
        $this->assertSame('first', File::get($file));

        // A version waiting to be installed is left alone.
        $requests = $this->requests();
        $this->fetch();
        $this->assertSame($requests, $this->requests());

        File::delete($file);
        $this->assertStringContainsString('Up to date', $this->fetch());
        $this->assertFileDoesNotExist($file);

        $this->publish('second', name: 'megainspire-release-def5678.tar.gz');
        $this->fetch();
        $this->assertFileExists("{$this->dir}/app/incoming/megainspire-release-def5678.tar.gz");
        File::delete("{$this->dir}/app/incoming/megainspire-release-def5678.tar.gz");

        // The newest version was removed on GitHub: the older one must not come back.
        $this->publish('first');
        $this->assertStringContainsString('Up to date', $this->fetch());
        $this->assertFileDoesNotExist($file);
    }

    public function test_a_damaged_download_is_refused_and_an_interrupted_one_is_tried_again(): void
    {
        $this->publish('changed on the way', hash('sha256', 'original'));
        $this->assertStringContainsString('REFUSED', $this->fetch());
        $this->assertSame([], File::files("{$this->dir}/app/incoming/done"));
        $this->assertSame(['fetch-log.txt'], array_map(fn ($f) => $f->getFilename(), File::files("{$this->dir}/app/incoming")));

        $this->publish('good');
        File::delete("{$this->dir}/github/".self::RELEASE);
        $this->assertStringContainsString('will try again', $this->fetch());
        $this->publish('good');
        $this->assertStringContainsString('Fetched', $this->fetch());
    }

    public function test_unexpected_file_names_are_never_used(): void
    {
        foreach (['../../shared/.env', 'other.tar.gz', 'megainspire-release-abc1234.tar.gz; id', "megainspire-release-abc1234.tar.gz\nmore"] as $name) {
            File::put("{$this->dir}/github/release.txt", hash('sha256', 'x')."  {$name}\n");
            $this->assertStringContainsString('no valid release.txt', $this->fetch(), $name);
        }
    }

    public function test_it_looks_at_most_every_five_minutes_and_can_be_switched_off(): void
    {
        $this->fetch();
        $this->fetch(later: false);
        $this->assertSame(1, $this->requests());

        File::put("{$this->dir}/app/incoming/NO-AUTO-UPDATE", '');
        $this->fetch();
        $this->assertSame(1, $this->requests());

        // Nothing is fetched before the first installation.
        File::delete("{$this->dir}/app/incoming/NO-AUTO-UPDATE");
        File::deleteDirectory("{$this->dir}/app/current");
        $this->fetch();
        $this->assertSame(1, $this->requests());
    }

    public function test_only_encrypted_connections_are_used_and_only_main_goes_live(): void
    {
        $this->publish('first');
        $this->fetch();
        foreach (file("{$this->dir}/requests.txt") as $request) {
            $this->assertStringContainsString('--proto =https --proto-redir =https', $request);
            $this->assertStringContainsString(' https://github.com/nashsukri/megainspire/releases/latest/download/', $request);
        }

        $workflow = File::get(base_path('.github/workflows/package.yml'));
        $this->assertStringContainsString("if: \${{ inputs.go_live && github.ref == 'refs/heads/main' }}", $workflow);
        $this->assertMatchesRegularExpression('/^permissions:\n  contents: read\n/m', $workflow);
        $this->assertStringContainsString('fetch.sh', File::get(base_path('deploy/cpanel/cron.sh')));
    }
}
