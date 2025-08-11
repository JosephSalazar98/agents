<?php

namespace App\Controllers;

use App\Models\User;
use App\Helpers\Web3Helper;

class AuthController extends Controller
{
    // POST /api/auth/web3/challenge
    public function challenge()
    {
        $nonce = Web3Helper::randomNonce(16);
        $issued = time();

        session()->set('login_nonce', $nonce);
        session()->set('login_issued', $issued);

        $domain = parse_url(_env('APP_URL'), PHP_URL_HOST);
        $issuedAtIso = gmdate('c', $issued);

        // Keep it short & deterministic. Do not let client compose this.
        $message = "Sign in to {$domain}\nnonce={$nonce}\nissuedAt={$issuedAtIso}";

        return response()->json([
            'message' => $message,
            'nonce'   => $nonce,
            'issuedAt' => $issuedAtIso,
        ]);
    }

    // POST /api/auth/web3/verify
    public function verify()
    {
        $body     = request()->body();
        $address  = $body['address']   ?? null;
        $nonce    = $body['nonce']     ?? null;
        $sigArray = $body['signature'] ?? null;

        if (!$address || !$nonce || !is_array($sigArray)) {
            return response()->json(['error' => 'Missing fields'], 400);
        }

        if (!hash_equals(session()->get('login_nonce'), $nonce)) {
            return response()->json(['error' => 'Bad nonce'], 401);
        }
        if ((time() - (int) session()->get('login_issued')) > 300) {
            return response()->json(['error' => 'Expired'], 401);
        }

        $message   = "Sign in to " . parse_url(_env('APP_URL'), PHP_URL_HOST) .
            "\nnonce={$nonce}\nissuedAt=" . gmdate('c', session()->get('login_issued'));
        $signature = pack('C*', ...$sigArray);
        $pubkey    = Web3Helper::solanaPubkeyFromBase58($address);

        if (
            strlen($signature) !== 64 || $pubkey === false ||
            !sodium_crypto_sign_verify_detached($signature, $message, $pubkey)
        ) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        session()->delete('login_nonce');
        session()->delete('login_issued');

        $user = User::firstOrCreate(
            ['wallet' => $address],
            ['wallet' => $address, 'credits' => 0] // ensure wallet is inserted
        );

        session()->set('wallet', $address);

        return response()->json([
            'status'  => 'ok',
            'wallet'  => $address,
            'credits' => $user->credits
        ]);
    }




    // GET /api/auth/session
    public function sessionInfo()
    {
        $wallet = session()->get('wallet');
        if (!$wallet) return response()->json(['loggedIn' => false]);

        $user = User::where('wallet', $wallet)->first();
        return response()->json([
            'loggedIn' => true,
            'wallet'   => $wallet,
            'credits'  => $user?->credits ?? 0
        ]);
    }

    // POST /api/auth/logout
    public function logout()
    {
        session()->destroy();
        return response()->json(['status' => 'ok']);
    }
}
