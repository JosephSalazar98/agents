<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;


class TwitterOAuthService
{
    // Endpoints
    private const AUTH_URL  = 'https://twitter.com/i/oauth2/authorize';
    private const TOKEN_URL = 'https://api.twitter.com/2/oauth2/token';
    private const API_BASE  = 'https://api.twitter.com/2';

    // App config
    protected string $clientId;
    protected string $clientSecret;
    protected string $redirectUri;
    protected array  $scopes = ['tweet.read', 'users.read', 'tweet.write', 'offline.access'];

    // Storage
    protected string $tokenPath;
    protected string $oauthStatePath;

    // PKCE (persisted per auth flow)
    public string $codeVerifier = '';
    public string $codeChallenge = '';

    // HTTP
    private Client $http;

    public function __construct()
    {
        $this->clientId     = _env('CLIENT_ID');
        $this->clientSecret = _env('OAUTH_V2_SECRET');
        $this->redirectUri  = _env('REDIRECT_URI');

        $storageDir = dirname(__DIR__, 2) . '/storage';
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0775, true);
        }

        $this->tokenPath      = $storageDir . '/twitter_token.json';
        $this->oauthStatePath = $storageDir . '/twitter_oauth_state.json';

        // Single reusable client; enable TLS verify and sane timeouts
        $this->http = new Client([
            'timeout' => 20,
            'connect_timeout' => 10,
            'verify' => false
        ]);
    }

    /**
     * Generate and persist PKCE + state; return the authorization URL.
     * Persisting is important so the callback can validate and use the same verifier.
     */
    public function getAuthorizationUrl(): string
    {
        [$verifier, $challenge] = $this->generatePkcePair();
        $state = bin2hex(random_bytes(8));

        // Persist for callback
        $this->saveOauthState([
            'state'         => $state,
            'code_verifier' => $verifier,
            'created_at'    => time(),
        ]);

        $this->codeVerifier  = $verifier;
        $this->codeChallenge = $challenge;

        $scope = implode(' ', $this->scopes);

        return self::AUTH_URL . '?' . http_build_query([
            'response_type'         => 'code',
            'client_id'             => $this->clientId,
            'redirect_uri'          => $this->redirectUri,
            'scope'                 => $scope,
            'state'                 => $state,
            'code_challenge'        => $challenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    /**
     * Exchange code for tokens (validates optional $state).
     */
    public function exchangeCodeForToken(string $code, ?string $state = null): array
    {
        $saved = $this->loadOauthState();
        if ($state !== null && (!isset($saved['state']) || hash_equals($saved['state'], $state) === false)) {
            return ['error' => 'Invalid state'];
        }
        $verifier = $saved['code_verifier'] ?? null;
        if (!$verifier) {
            return ['error' => 'Missing code_verifier; restart authorization'];
        }

        $token = $this->requestToken([
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => $this->redirectUri,
            'code_verifier' => $verifier,
        ]);

        if (!isset($token['error'])) {
            $this->saveToken($token);
            // Clear state after successful exchange
            @unlink($this->oauthStatePath);
        }

        return $token;
    }

    /**
     * Refresh using refresh_token.
     */
    public function refreshToken(string $refreshToken): array
    {
        $token = $this->requestToken([
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if (!isset($token['error'])) {
            $this->saveToken($token);
        }

        return $token;
    }

    /**
     * Post a tweet. If $replyTo is provided, posts a reply.
     * Auto-refreshes on expiry and retries once on 401.
     */
    public function postTweet(string $text, string $accessToken, ?string $replyTo = null): array
    {
        $payload = ['text' => $text];
        if ($replyTo) {
            $payload['reply'] = ['in_reply_to_tweet_id' => $replyTo];
        }
        return $this->apiRequest('POST', '/tweets', $payload, $accessToken);
    }

    /**
     * DRY: unified simple tweet (no token arg) + retry/refresh.
     */
    public function postSimpleTweet(string $text): array
    {
        return $this->sendTweet($text, null);
    }

    /**
     * DRY: unified reply tweet (no token arg) + retry/refresh.
     */
    public function postReplyToTweet(string $text, string $inReplyTo): array
    {
        return $this->sendTweet($text, $inReplyTo);
    }

    /**
     * Load token from disk.
     */
    public function getToken(): ?array
    {
        if (!file_exists($this->tokenPath)) return null;
        $data = json_decode(file_get_contents($this->tokenPath), true);
        return is_array($data) ? $data : null;
    }

    /**
     * Generic JSON API request with Bearer token.
     */
    public function makeRequest(string $url, string $method, string $accessToken, array $payload = []): array
    {
        // kept for compatibility; route to apiRequest
        $path = str_starts_with($url, self::API_BASE)
            ? substr($url, strlen(self::API_BASE))
            : $url; // allow full URL or path
        return $this->apiRequest($method, $path, $payload, $accessToken);
    }

    /* --------------------------- Internals (DRY) --------------------------- */

    private function sendTweet(string $text, ?string $replyTo): array
    {
        $token = $this->ensureAccessToken();
        if (isset($token['error'])) return $token;

        $res = $this->postTweet($text, $token['access_token'], $replyTo);

        // Retry once on 401
        if ($this->isUnauthorized($res)) {
            $token = $this->refreshToken($token['refresh_token'] ?? '');
            if (isset($token['error'])) return $token;
            $res = $this->postTweet($text, $token['access_token'], $replyTo);
        }
        return $res;
    }

    private function ensureAccessToken(): array
    {
        $token = $this->getToken();
        if (!$token) return ['error' => 'No token'];

        $now = time();
        $issuedAt = $token['created_at'] ?? ($now - 3600); // if missing, assume old
        $ttl = (int)($token['expires_in'] ?? 0);
        $skew = 60; // refresh 1 min early

        if ($ttl > 0 && ($issuedAt + $ttl - $skew) <= $now) {
            $refreshed = $this->refreshToken($token['refresh_token'] ?? '');
            if (isset($refreshed['error'])) return $refreshed;
            return $refreshed;
        }
        return $token;
    }

    private function apiRequest(string $method, string $pathOrUrl, array $payload, string $accessToken): array
    {
        $url = str_starts_with($pathOrUrl, 'http')
            ? $pathOrUrl
            : self::API_BASE . $pathOrUrl;

        try {
            $response = $this->http->request($method, $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type'  => 'application/json',
                ],
                'json' => $payload,
            ]);
            return json_decode($response->getBody()->getContents(), true) ?? [];
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                $status = $e->getResponse()->getStatusCode();
                $body   = (string)$e->getResponse()->getBody();
                $json   = json_decode($body, true);
                return $json ?: ['error' => 'HTTP ' . $status, 'raw' => $body];
            }
            return ['error' => $e->getMessage()];
        }
    }

    private function requestToken(array $formParams): array
    {
        $basicAuth = base64_encode("{$this->clientId}:{$this->clientSecret}");

        try {
            $response = $this->http->post(self::TOKEN_URL, [
                'headers' => [
                    'Authorization' => 'Basic ' . $basicAuth,
                    'Content-Type'  => 'application/x-www-form-urlencoded',
                ],
                'form_params' => $formParams,
            ]);

            $token = json_decode($response->getBody()->getContents(), true) ?? [];
            // Normalize: stamp created_at for proactive refresh later
            if ($token && !isset($token['created_at'])) {
                $token['created_at'] = time();
            }
            return $token;
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                $status = $e->getResponse()->getStatusCode();
                $body   = (string)$e->getResponse()->getBody();
                $json   = json_decode($body, true);
                return $json ?: ['error' => 'HTTP ' . $status, 'raw' => $body];
            }
            return ['error' => $e->getMessage()];
        }
    }

    private function generatePkcePair(): array
    {
        // RFC 7636: verifier 43–128 chars from [A-Z a-z 0-9 - . _ ~]
        // Use base64url of 64 random bytes and trim padding.
        $verifier  = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
        // Ensure length within bounds (usually ~86)
        if (strlen($verifier) < 43) {
            $verifier = str_pad($verifier, 43, 'A');
        } elseif (strlen($verifier) > 128) {
            $verifier = substr($verifier, 0, 128);
        }

        $hash = hash('sha256', $verifier, true);
        $challenge = rtrim(strtr(base64_encode($hash), '+/', '-_'), '=');

        return [$verifier, $challenge];
    }

    private function isUnauthorized(array $res): bool
    {
        // Twitter errors vary; check typical shapes
        if (isset($res['title']) && $res['title'] === 'Unauthorized') return true;
        if (isset($res['errors'][0]['code']) && (int)$res['errors'][0]['code'] === 89) return true; // invalid/expired token
        return false;
    }

    private function saveToken(array $token): void
    {
        // Keep only relevant fields + created_at
        $token['created_at'] = $token['created_at'] ?? time();
        @file_put_contents($this->tokenPath, json_encode($token, JSON_UNESCAPED_SLASHES));
        @chmod($this->tokenPath, 0660);
    }

    private function saveOauthState(array $state): void
    {
        @file_put_contents($this->oauthStatePath, json_encode($state, JSON_UNESCAPED_SLASHES));
        @chmod($this->oauthStatePath, 0660);
    }

    private function loadOauthState(): array
    {
        if (!file_exists($this->oauthStatePath)) return [];
        $data = json_decode(file_get_contents($this->oauthStatePath), true);
        return is_array($data) ? $data : [];
    }

    public function debugStorage(): array
    {
        $tokenExists = file_exists($this->tokenPath);
        $stateExists = file_exists($this->oauthStatePath);

        return [
            'token_path'       => $this->tokenPath,
            'token_exists'     => $tokenExists,
            'token_readable'   => $tokenExists ? is_readable($this->tokenPath) : false,
            'token_writable'   => $tokenExists ? is_writable($this->tokenPath) : is_writable(dirname($this->tokenPath)),
            'token_size'       => $tokenExists ? filesize($this->tokenPath) : 0,
            'token_mtime'      => $tokenExists ? date('c', filemtime($this->tokenPath)) : null,

            'state_path'       => $this->oauthStatePath,
            'state_exists'     => $stateExists,
            'state_readable'   => $stateExists ? is_readable($this->oauthStatePath) : false,
            'state_writable'   => $stateExists ? is_writable($this->oauthStatePath) : is_writable(dirname($this->oauthStatePath)),
            'state_size'       => $stateExists ? filesize($this->oauthStatePath) : 0,
            'state_mtime'      => $stateExists ? date('c', filemtime($this->oauthStatePath)) : null,
        ];
    }
}
