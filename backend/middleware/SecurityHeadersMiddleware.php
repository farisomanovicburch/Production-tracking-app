<?php
/*
 * Four headers that tell the browser to be careful with an answer of the API. Registered in index.php with
 * Flight::before('start', ...), so they are set before routing and also reach the 401, 404 and 500 answers.
 *
 * The pages in frontend/ and Swagger UI are files the web server sends itself: they never pass through here.
 */
class SecurityHeadersMiddleware
{
    public function before()
    {
        Flight::response()
            // The browser must believe "this is JSON" and not guess: names are stored exactly as typed, so an answer can
            // contain HTML that must never run.
            ->header('X-Content-Type-Options', 'nosniff')
            // No page may show an answer in a frame (clickjacking).
            ->header('X-Frame-Options', 'DENY')
            // Our addresses are not passed on to other sites.
            ->header('Referrer-Policy', 'no-referrer')
            // Names, emails and tokens must not stay in a cache, e.g. for the next person at a shared computer.
            ->header('Cache-Control', 'no-store');
    }
}
