<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Mínimo 12 caracteres con mayúsculas, minúsculas y un número.
 * En producción además rechaza contraseñas que aparecen en filtraciones públicas (Have I Been Pwned):
 * solo se envían los primeros 5 caracteres del hash SHA-1 (k-anonimato), nunca la contraseña.
 * Si el servicio no responde, no se bloquea al usuario.
 */
class ContrasenaSegura implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || mb_strlen($value) < 12) {
            $fail('La contraseña debe tener al menos 12 caracteres.');
            return;
        }
        if (! preg_match('/\p{Ll}/u', $value) || ! preg_match('/\p{Lu}/u', $value)) {
            $fail('La contraseña debe incluir mayúsculas y minúsculas.');
            return;
        }
        if (! preg_match('/\d/', $value)) {
            $fail('La contraseña debe incluir al menos un número.');
            return;
        }
        if (app()->isProduction() && $this->filtrada($value)) {
            $fail('Esa contraseña aparece en filtraciones públicas. Elige otra.');
        }
    }

    private function filtrada(string $contrasena): bool
    {
        $hash    = strtoupper(sha1($contrasena));
        $prefijo = substr($hash, 0, 5);
        $sufijo  = substr($hash, 5);

        try {
            $respuesta = Http::timeout(3)->withHeaders(['Add-Padding' => 'true'])
                ->get("https://api.pwnedpasswords.com/range/{$prefijo}");

            if (! $respuesta->successful()) {
                return false;
            }

            foreach (explode("\n", $respuesta->body()) as $linea) {
                [$coincidencia, $veces] = array_pad(explode(':', trim($linea)), 2, '0');

                if (hash_equals($sufijo, strtoupper($coincidencia)) && (int) $veces > 0) {
                    return true;
                }
            }
        } catch (Throwable) {
            // Sin conexión: se deja pasar.
        }

        return false;
    }
}
