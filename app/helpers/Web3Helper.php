<?php

namespace App\Helpers;

use StephenHill\Base58;

class Web3Helper
{
    public static function solanaPubkeyFromBase58(string $addr): string|false
    {
        try {
            $b58 = new Base58();
            $bytes = $b58->decode($addr);
            return strlen($bytes) === 32 ? $bytes : false; // Solana pubkey = 32 bytes
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function randomNonce(int $bytes = 16): string
    {
        return bin2hex(random_bytes($bytes));
    }
}
