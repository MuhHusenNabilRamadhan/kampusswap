<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi FORMAT email kampus (bukan verifikasi kepemilikan).
 * Format: nama.kodefakultasAngkatan@domain, contoh muh.husen.ft24@mail.umy.ac.id
 * Kode fakultas diambil dari config/campus.php sehingga mudah disesuaikan.
 */
class CampusEmail implements ValidationRule
{
    /**
     * @return array{name_part:string,faculty_code:string,faculty:string,angkatan:int}|null
     */
    public static function parse(string $email): ?array
    {
        $email = strtolower(trim($email));
        $parts = explode('@', $email);

        if (count($parts) !== 2) {
            return null;
        }

        [$local, $domain] = $parts;

        if ($domain !== strtolower((string) config('campus.email_domain'))) {
            return null;
        }

        $faculties = (array) config('campus.faculties');
        $codes = array_keys($faculties);
        if ($codes === []) {
            return null;
        }

        $alt = implode('|', array_map(fn ($c) => preg_quote((string) $c, '/'), $codes));
        $pattern = '/^(?<nama>[a-z]+(?:\.[a-z]+){0,3})\.(?<fak>' . $alt . ')(?<yy>\d{2})$/';

        if (!preg_match($pattern, $local, $m)) {
            return null;
        }

        return [
            'name_part'    => $m['nama'],
            'faculty_code' => $m['fak'],
            'faculty'      => $faculties[$m['fak']],
            'angkatan'     => 2000 + (int) $m['yy'],
        ];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || self::parse($value) === null) {
            $domain = config('campus.email_domain');
            $fail("Gunakan email kampus dengan format nama.kodefakultasAngkatan@{$domain}, contoh: muh.husen.ft24@{$domain}.");
        }
    }
}
