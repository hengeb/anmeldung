<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Stateless encrypted tokens and keyed hashes, all derived from app_key. */
final readonly class Crypto
{
    public function __construct(#[\SensitiveParameter] private string $appKey)
    {
    }

    /**
     * URL-safe, unreadable and tamper-proof.
     *
     * @param array<string, mixed> $payload
     */
    public function seal(string $purpose, array $payload, \DateTimeImmutable $expiresAt): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $message = json_encode(['exp' => $expiresAt->getTimestamp(), 'data' => $payload], JSON_THROW_ON_ERROR);

        return sodium_bin2base64(
            $nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($message, $purpose, $nonce, $this->key('seal')),
            SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING,
        );
    }

    /** @return array<string, mixed>|null null if forged, expired or made for another purpose */
    public function open(string $purpose, string $token, \DateTimeImmutable $now): ?array
    {
        try {
            $binary = sodium_base642bin($token, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        } catch (\SodiumException) {
            return null;
        }
        $length = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        if (strlen($binary) <= $length + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES) {
            return null;
        }

        $message = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
            substr($binary, $length),
            $purpose,
            substr($binary, 0, $length),
            $this->key('seal'),
        );
        if ($message === false) {
            return null;
        }
        $content = json_decode($message, true, flags: JSON_THROW_ON_ERROR);

        return $content['exp'] > $now->getTimestamp() ? $content['data'] : null;
    }

    public function hmac(string $purpose, string $value): string
    {
        return hash_hmac('sha256', $value, $this->key($purpose));
    }

    private function key(string $purpose): string
    {
        return hash_hmac('sha256', "anmeldung|$purpose", $this->appKey, true);
    }
}
