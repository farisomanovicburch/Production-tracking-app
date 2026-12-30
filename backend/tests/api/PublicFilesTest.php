<?php
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/ApiTestCase.php';

// The project folder holds far more than the website: logs, settings, the database script, the Git history. Only
// frontend/ and backend/public/ may be downloaded. No request here sends a token: a stranger has none.
final class PublicFilesTest extends ApiTestCase
{
    /** @return array<string, array{0: string}> */
    public static function privateFiles(): array
    {
        $paths = [
            '/backend/composer.json',
            '/backend/phpunit.xml',
            '/backend/.htaccess',
            '/backend/config/config.example.php',
            '/backend/tests/bootstrap.php',
            '/backend/vendor/composer/installed.json',
            '/database/production_tracker.sql',
            '/.git/config',
            '/.gitignore',
            '/CLAUDE.md',
            '/server.php',
        ];
        return array_combine($paths, array_map(fn ($path) => [$path], $paths));
    }

    #[DataProvider('privateFiles')]
    public function testAPrivateFileIsNotServed(string $path): void
    {
        $this->assertFileExists(dirname(__DIR__, 3) . $path, 'The test must ask for a file that is really there.');

        $this->assertSame(404, $this->requestWithoutToken('GET', $path)['status']);
    }

    public function testALogFileIsNotServed(): void
    {
        // A file of its own: a fresh clone has no logs yet, and the real ones belong to the developer.
        $folder = dirname(__DIR__, 2) . '/logs';
        @mkdir($folder, 0775, true);
        $file = $folder . '/public-files-test.log';
        file_put_contents($file, 'secret log line');
        try {
            $response = $this->requestWithoutToken('GET', '/backend/logs/public-files-test.log');
        } finally {
            unlink($file);
        }

        $this->assertSame(404, $response['status']);
        $this->assertStringNotContainsString('secret log line', $response['raw']);
    }

    /** @return array<string, array{0: string}> */
    public static function detours(): array
    {
        return [
            'dots from frontend' => ['/frontend/../backend/composer.json'],
            'dots from public' => ['/backend/public/../composer.json'],
            'encoded dots' => ['/frontend/%2e%2e/backend/composer.json'],
            'encoded letter' => ['/backend/%63omposer.json'],
            'double slash' => ['//backend/composer.json'],
            // PHP's file functions throw on a NUL byte, and an uncaught error prints the folder of the project.
            'NUL byte' => ['/backend/composer.json%00'],
        ];
    }

    // The same private file, reached through an address that starts like a public one or is spelled differently.
    #[DataProvider('detours')]
    public function testADetourToAPrivateFileIsNotServed(string $path): void
    {
        $response = $this->getExactly($path);

        $this->assertSame(404, $response['status']);
        $this->assertStringNotContainsString('flightphp/core', $response['raw']);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function publicFiles(): array
    {
        return [
            'the app' => ['/frontend/', '<!DOCTYPE html>'],
            'a script of the app' => ['/frontend/js/config.js', 'API_BASE_URL'],
            'the Swagger page' => ['/backend/public/v1/docs/', 'swagger-ui'],
            'the OpenAPI document' => ['/backend/public/v1/docs/swagger.php', '"openapi"'],
        ];
    }

    #[DataProvider('publicFiles')]
    public function testAPublicFileIsServed(string $path, string $expectedText): void
    {
        $response = $this->requestWithoutToken('GET', $path);

        $this->assertSame(200, $response['status']);
        $this->assertStringContainsStringIgnoringCase($expectedText, $response['raw']);
    }

    // The tests run on server.php, so nothing here executes the .htaccess files. This only guards the list of paths
    // they let through; after a change, check them on a real Apache.
    public function testApacheLetsThroughTheSamePaths(): void
    {
        $root = dirname(__DIR__, 3);

        $this->assertSame(['^frontend(/|$)'], $this->pathsLetThrough("$root/.htaccess"));
        $this->assertSame(['^index\.php$', '^public/'], $this->pathsLetThrough("$root/backend/.htaccess"));
    }

    // "RewriteRule <pattern> - [L]" means: leave this address alone, Apache serves the file.
    private function pathsLetThrough(string $file): array
    {
        $this->assertFileExists($file);
        preg_match_all('/^RewriteRule (\S+) - \[L\]/m', file_get_contents($file), $found);
        return $found[1];
    }

    private static ?string $server = null;

    // request() lets curl tidy the address first ("a/../b" becomes "b"); an attacker's tool sends it as it is.
    private function getExactly(string $path): array
    {
        self::$server ??= self::startServer();
        $curl = curl_init(self::$server . $path);
        curl_setopt_array($curl, [CURLOPT_PATH_AS_IS => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        $raw = (string) curl_exec($curl);

        return ['status' => curl_getinfo($curl, CURLINFO_HTTP_CODE), 'raw' => $raw];
    }
}
