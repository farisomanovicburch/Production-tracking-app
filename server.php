<?php
/*
 * Router for PHP's built-in web server, so the app runs without Apache. Run from this folder:
 *
 *   php -S localhost:8000 server.php
 *
 *   http://localhost:8000/frontend/                 the app
 *   http://localhost:8000/backend/...               the REST API (FlightPHP)
 *   http://localhost:8000/backend/public/v1/docs/   Swagger UI
 *
 * Only frontend/ and backend/public/ are served as files. The rest of the project folder (logs, settings, the database
 * script, .git) is private, so it is a list of what is allowed: a file added tomorrow is private without a new rule.
 *
 * With Apache, .htaccess and backend/.htaccess do the same job and this file is not used.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// The real location on disk, with every ".." and %2e already followed: /frontend/../backend/logs/info.log starts like
// a public address, but is not one. False when there is no such file; realpath() throws on a NUL byte (%00).
$decodedPath = rawurldecode((string) $path);
$file = str_contains($decodedPath, "\0") ? false : realpath(__DIR__ . $decodedPath);
$isPublic = false;
foreach (['/frontend', '/backend/public'] as $folder) {
    $isPublic = $isPublic || ($file !== false && str_starts_with($file . DIRECTORY_SEPARATOR, realpath(__DIR__ . $folder) . DIRECTORY_SEPARATOR));
}

if ($path === '/' || $path === '') {
    header('Location: /frontend/');
    return true;
}

if ($isPublic) {
    // A folder with an index.html (the Swagger UI page): the built-in server would not pick index.html itself
    // once a router script is in use.
    if (is_dir($file) && is_file($file . '/index.html')) {
        if (!str_ends_with($path, '/')) {
            header("Location: $path/");
            return true;
        }
        header('Content-Type: text/html; charset=utf-8');
        readfile($file . '/index.html');
        return true;
    }
    // PHP files (swagger.php) are run directly, everything else is sent as it is.
    if (is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
        chdir(dirname($file));
        require $file;
        return true;
    }
    return false;
}

if (str_starts_with((string) $path, '/backend')) {
    // Everything else is an API URL. FlightPHP strips the folder of SCRIPT_NAME from the URL, so the routes
    // are written as /machines, not /backend/machines. A private file matches no route, so it answers 404.
    $_SERVER['SCRIPT_NAME'] = '/backend/index.php';
    chdir(__DIR__ . '/backend');
    require __DIR__ . '/backend/index.php';
    return true;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Not found.';
return true;
