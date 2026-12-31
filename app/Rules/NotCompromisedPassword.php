<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

class NotCompromisedPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! config('authzio.password.check_breached', false)) {
            return;
        }

        if (! is_string($value) || $value === '') {
            return;
        }

        $hash = strtoupper(sha1($value));
        $prefix = substr($hash, 0, 5);
        $suffix = substr($hash, 5);

        try {
            $response = Http::timeout(3)
                ->withHeaders(['Add-Padding' => 'true'])
                ->get('https://api.pwnedpasswords.com/range/'.$prefix);
        } catch (Throwable) {
            return;
        }

        if (! $response->successful()) {
            return;
        }

        foreach (preg_split('/\r?\n/', $response->body()) ?: [] as $line) {
            [$candidate, $count] = array_pad(explode(':', $line, 2), 2, '0');
            if (strtoupper(trim($candidate)) === $suffix && (int) $count > 0) {
                $fail('This password has appeared in a data breach. Choose a different password.');

                return;
            }
        }
    }
}
