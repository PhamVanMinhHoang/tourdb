<?php

namespace Vietiso\Modules\Common\Helpers;

class Crypto
{
    public static function encrypt(string $data): string
    {
        $key = base64_decode(env('KEY_CRYPTO'));
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($data, $nonce, $key);
        return base64_encode($nonce . $cipher);
    }

    public static function decrypt(string $hashed): ?string
    {
        $key = base64_decode(env('KEY_CRYPTO'));
        $decoded = base64_decode($hashed);
        $nonceLen = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $nonce = substr($decoded, 0, $nonceLen);
        $cipher = substr($decoded, $nonceLen);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);
        return $plain;
    }
}