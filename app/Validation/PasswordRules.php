<?php

namespace App\Validation;

/**
 * One password policy for the whole app.
 * Use as the validation rule 'strong_password'.
 */
class PasswordRules
{
    public const MESSAGE = 'Password must be at least 8 characters and include upper and lower case letters, a number and a special character.';

    public function strong_password(?string $value, ?string &$error = null): bool
    {
        $value = (string) $value;

        $ok = strlen($value) >= 8
            && preg_match('/[A-Z]/', $value)
            && preg_match('/[a-z]/', $value)
            && preg_match('/[0-9]/', $value)
            && preg_match('/[\W_]/', $value);

        if (! $ok) {
            $error = self::MESSAGE;
        }

        return (bool) $ok;
    }
}
