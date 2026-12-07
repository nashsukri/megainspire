<?php

namespace App\Modules\Core\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Lightweight bot protection for public forms, used together with rate limiting:
 *  - Honeypot: a visually hidden field ("company_website") that humans leave empty.
 *  - Time trap: an encrypted render timestamp; submissions faster than MIN_SECONDS
 *    or older than MAX_SECONDS are rejected.
 * A CAPTCHA provider can be added later without changing the forms' contract.
 */
final class SpamGuard
{
    public const HONEYPOT_FIELD = 'company_website';

    public const TOKEN_FIELD = 'form_token';

    public const MIN_SECONDS = 3;

    public const MAX_SECONDS = 86400;

    public static function token(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    public static function tokenIsValid(?string $token): bool
    {
        if (! $token) {
            return false;
        }

        try {
            $issuedAt = (int) Crypt::decryptString($token);
        } catch (DecryptException) {
            return false;
        }

        $elapsed = now()->timestamp - $issuedAt;

        return $elapsed >= self::MIN_SECONDS && $elapsed <= self::MAX_SECONDS;
    }

    /** Validation rules to merge into a FormRequest. @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            self::HONEYPOT_FIELD => ['prohibited'],
            self::TOKEN_FIELD => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! self::tokenIsValid(is_string($value) ? $value : null)) {
                    $fail(__('The form expired or was submitted too quickly. Please try again.'));
                }
            }],
        ];
    }
}
