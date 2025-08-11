<?php

namespace App\Controllers;

use App\Services\TwitterOAuthService;


class TwitterController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'ok'
        ]);
    }

    public function debug()
    {
        $service = new \App\Services\TwitterOAuthService();
        $info = $service->debugStorage();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * GET /twitter/login
     * Start OAuth: build auth URL, persist PKCE + state in session, redirect to X.
     */
    public function login()
    {
        $this->ensureSession();

        $service = new TwitterOAuthService();
        $authUrl = $service->getAuthorizationUrl();

        // Extract the state the service embedded in the URL, so we can validate later.
        $state = null;
        $parts = parse_url($authUrl);
        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
            $state = $query['state'] ?? null;
        }

        // Persist PKCE verifier + state for the callback to use with the SAME values.
        $_SESSION['twitter_oauth'] = [
            'code_verifier' => $service->codeVerifier,
            'state'         => $state,
            'created_at'    => time(),
        ];

        header('Location: ' . $authUrl);
        exit;
    }

    /**
     * GET /twitter/callback?code=...&state=...
     * Exchange the authorization code for tokens and persist (service writes to file).
     */
    public function callback()
    {
        $this->ensureSession();

        $code  = $_GET['code']  ?? null;
        $state = $_GET['state'] ?? null;

        if (!$code) {
            http_response_code(400);
            echo 'Missing code';
            return;
        }

        $session = $_SESSION['twitter_oauth'] ?? null;
        if (!$session) {
            http_response_code(400);
            echo 'Missing session state (restart login).';
            return;
        }

        // Recreate service and re-inject the ORIGINAL code_verifier generated at login.
        $service = new TwitterOAuthService();
        $service->codeVerifier = $session['code_verifier'];

        // Your service’s exchange method doesn’t validate state; we’ll do it here.
        if ($session['state'] && $state && !hash_equals($session['state'], $state)) {
            http_response_code(400);
            echo 'Invalid state';
            return;
        }

        $token = $service->exchangeCodeForToken($code);

        // Clear one-time state
        unset($_SESSION['twitter_oauth']);

        if (isset($token['error'])) {
            http_response_code(400);
            echo 'Token error: ' . htmlspecialchars(json_encode($token));
            return;
        }

        // At this point, your service has written the token JSON to storage/twitter_token.json
        // Redirect to a page or show success.
        header('Location: /twitter?connected=1');
        exit;
    }

    /**
     * POST /twitter/reply
     * Body: text=...&in_reply_to=1234567890  (in_reply_to optional; if omitted, posts a simple tweet)
     * Returns JSON with the API response.
     */
    public function reply()
    {
        // Read input safely (adapt to your request helper if you have one)
        $text       = trim($_POST['text'] ?? '');
        $inReplyTo  = trim($_POST['in_reply_to'] ?? '');

        if ($text === '') {
            http_response_code(400);
            $this->json(['error' => 'Text is required']);
            return;
        }

        $service = new TwitterOAuthService();

        // Use your existing convenience methods that handle token load and refresh-on-Unauthorized.
        $res = $inReplyTo !== ''
            ? $service->postReplyToTweet($text, $inReplyTo)
            : $service->postSimpleTweet($text);

        $status = isset($res['error']) || isset($res['title']) ? 400 : 200;
        http_response_code($status);
        $this->json($res);
    }

    /* -------------------------- helpers -------------------------- */

    private function ensureSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
    }

    private function json(array $payload): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    }
}
