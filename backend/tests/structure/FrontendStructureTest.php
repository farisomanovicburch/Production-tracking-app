<?php
use PHPUnit\Framework\TestCase;

// Guards WHERE frontend code lives, not what it does (course lecture 11, "six rules you can check").
// It reads the files in frontend/ as text, so it needs neither the database nor a browser.
final class FrontendStructureTest extends TestCase
{
    // Files that still call RestClient although only services (js/services/*-service.js) may. Milestone 5 moves
    // the calls out one group of pages at a time and each commit deletes its files from this list. When a file
    // stops calling RestClient the list must shrink (testTheNotMovedYetListHoldsOnlyFilesThatStillCallRestClient),
    // so the list cannot keep a file "allowed" after it was fixed. It is empty when the move is finished.
    private const NOT_MOVED_YET = [
        'js/app.js',
        'js/paged-list.js',
        'js/utils.js',
        'js/controllers/conversion-detail-controller.js',
        'js/controllers/conversion-new-controller.js',
        'js/controllers/dashboard-controller.js',
        'js/controllers/login-controller.js',
        'js/controllers/machine-setup-controller.js',
        'js/controllers/machines-controller.js',
        'js/controllers/maintenance-detail-controller.js',
        'js/controllers/maintenance-new-controller.js',
        'js/controllers/materials-controller.js',
        'js/controllers/products-controller.js',
        'js/controllers/profile-controller.js',
        'js/controllers/recipe-setup-controller.js',
        'js/controllers/recipes-controller.js',
        'js/controllers/register-controller.js',
        'js/controllers/run-detail-controller.js',
        'js/controllers/run-new-controller.js',
        'js/controllers/users-controller.js',
    ];

    // Every way to send a request from the browser. Only rest-client.js may use them. fetch( must not follow a
    // dot or a letter, so a method that is only called fetch (options.fetch()) is not mistaken for the browser's.
    private const REQUEST_FUNCTIONS = '/\$\.(ajax|get|post|getJSON)\s*\(|\bjQuery\.(ajax|get|post|getJSON)\s*\(|(?<![.\w])fetch\s*\(|\bXMLHttpRequest\b/';

    // A page's DOM: what a service must not know about. Utils is the page helper (toasts, dialogs, escaping).
    private const PAGE_ACCESS = '/\$\(|\bjQuery\b|\bdocument\.|\btoastr\b|\bUtils\./';

    private const REST_CLIENT_CALL = '/\bRestClient\s*\.\s*(get|post|put|delete|request)\s*\(/';

    private static function frontend(): string
    {
        return realpath(__DIR__ . '/../../../frontend');
    }

    /** Paths relative to frontend/ (forward slashes) of every file with this extension below $folder. */
    private static function filesIn(string $folder, string $extension): array
    {
        $base = self::frontend();
        $found = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$base/$folder", FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() === $extension) {
                $found[] = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
            }
        }
        sort($found);
        return $found;
    }

    /** Source text without comments, so a sentence like "RestClient.get() is only used in..." is not code. */
    private static function code(string $path): string
    {
        $text = file_get_contents(self::frontend() . '/' . $path);
        if (str_ends_with($path, '.html')) {
            return preg_replace('/<!--.*?-->/s', '', $text);
        }
        $text = preg_replace('#/\*.*?\*/#s', '', $text);
        return preg_replace('#(?<!:)//.*$#m', '', $text);   // (?<!:) keeps the // of https://
    }

    /** @return string[] the files in $paths whose code matches $pattern */
    private static function matching(array $paths, string $pattern): array
    {
        return array_values(array_filter($paths, fn (string $path) => preg_match($pattern, self::code($path)) === 1));
    }

    private function assertNone(array $violations, string $rule): void
    {
        $this->assertSame([], $violations, $rule . "\n  " . implode("\n  ", $violations));
    }

    /* ---------- views are HTML only (rule A) ---------- */

    public function testViewsContainNoScript(): void
    {
        $this->assertNone(
            self::matching(self::filesIn('views', 'html'), '/<script/i'),
            'A view holds only HTML; its code belongs in js/. Found <script> in:'
        );
    }

    public function testIndexHtmlOnlyLoadsScriptFilesAndWritesNoCode(): void
    {
        // <script src="..."></script> only loads a file. Code between the tags would be JavaScript in the HTML.
        $this->assertNone(
            self::matching(['index.html'], '/<script(?![^>]*\bsrc\s*=)/i'),
            'index.html may only load script files (<script src=...>), not hold code. Found inline code in:'
        );
    }

    public function testNoEventAttributesInTheHtml(): void
    {
        $html = array_merge(self::filesIn('views', 'html'), ['index.html']);
        $this->assertNone(
            self::matching($html, '/\son(click|dblclick|submit|change|input|keyup|keydown|blur|focus|load)\s*=/i'),
            'An onclick-style attribute needs a global function; use a data-* attribute and an event handler in js/. Found in:'
        );
    }

    /* ---------- only RestClient sends requests (rule D) ---------- */

    public function testOnlyRestClientSendsRequests(): void
    {
        $others = array_values(array_diff(self::filesIn('js', 'js'), ['js/rest-client.js']));
        $this->assertNone(
            self::matching($others, self::REQUEST_FUNCTIONS),
            'Only js/rest-client.js may call $.ajax, fetch or XMLHttpRequest. Found in:'
        );
    }

    /* ---------- services know URLs, not the page (rule C) ---------- */

    public function testServicesDoNotTouchThePage(): void
    {
        $this->assertNone(
            self::matching(self::filesIn('js/services', 'js'), self::PAGE_ACCESS),
            'A service sends a request and hands the answer on; the controller decides what the page does with it. Found $(, document, toastr or Utils in:'
        );
    }

    /* ---------- only services call RestClient (rule B) ---------- */

    private static function filesThatCallRestClient(): array
    {
        $others = array_values(array_filter(
            self::filesIn('js', 'js'),
            fn (string $path) => $path !== 'js/rest-client.js' && !str_starts_with($path, 'js/services/')
        ));
        return self::matching($others, self::REST_CLIENT_CALL);
    }

    public function testOnlyServicesCallRestClient(): void
    {
        $this->assertNone(
            array_values(array_diff(self::filesThatCallRestClient(), self::NOT_MOVED_YET)),
            'Only js/services/*-service.js may call RestClient. A controller asks a service. Found RestClient calls in:'
        );
    }

    public function testTheNotMovedYetListHoldsOnlyFilesThatStillCallRestClient(): void
    {
        $this->assertNone(
            array_values(array_diff(self::NOT_MOVED_YET, self::filesThatCallRestClient())),
            'These files no longer call RestClient (or no longer exist): delete them from NOT_MOVED_YET.'
        );
    }
}
