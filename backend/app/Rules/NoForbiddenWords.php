<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Menolak teks yang mengandung kata terlarang (config/campus.php > forbidden_words). */
class NoForbiddenWords implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value)) {
            return;
        }

        foreach ((array) config('campus.forbidden_words') as $word) {
            if (preg_match('/\b' . preg_quote((string) $word, '/') . '\b/iu', $value)) {
                $fail("Postingan mengandung kata yang dilarang: \"{$word}\". Barang/jasa terlarang tidak boleh diposting.");
                return;
            }
        }
    }
}
