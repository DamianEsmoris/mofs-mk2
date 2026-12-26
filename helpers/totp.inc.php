<?php
/* Codes of the authenticator apps (RFC 6238): 6 digits that change every 30s */
class Totp {
    const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    static public function newSecret(): string {
        $secret = '';
        foreach (str_split(random_bytes(32)) as $byte) $secret .= self::BASE32[ord($byte) & 31];
        return $secret;
    }

    static public function code(string $secret, int $step): string {
        $bits = '';
        foreach (str_split($secret) as $char) $bits .= sprintf('%05b', strpos(self::BASE32, $char));
        $key = implode('', array_map(fn($byte) => chr(bindec($byte)), str_split($bits, 8)));

        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $number = unpack('N', $hash, ord($hash[19]) & 15)[1] & 0x7fffffff;
        return sprintf('%06d', $number % 1000000);
    }

    /* Returns the 30s step the code belongs to, or null if it's wrong.
     * Accepts one step around the current one, as clocks are never exact */
    static public function verify(string $secret, string $code): ?int {
        $code = preg_replace('/\s/', '', $code);
        $now = intdiv(time(), 30);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if (hash_equals(self::code($secret, $step), $code)) return $step;
        }
        return null;
    }
}
