<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Sis;

/**
 * Belgian national register / BIS identification number (11 digits, modulo 97).
 *
 * Sources:
 * - Registre national, T.I. 000: https://www.registrenational.fgov.be/sites/default/files/documents/fr/registre-national/instructions/liste-TI/TI000_Numero-identification.pdf
 * - Arrêté royal du 3 avril 1984, modifié pour les naissances à partir de 2000
 *   (contrôle calculé en préfixant les 9 premiers chiffres par 2).
 * - BCSS, format NISS / BIS: https://www.ksz-bcss.fgov.be/fr/project/registre-national-registres-bcss
 */
final class BelgianNationalNumber
{
    public static function normalize(?string $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return '' === $digits ? null : $digits;
    }

    public static function isValid(?string $value): bool
    {
        $digits = self::normalize($value);
        if (null === $digits || 11 !== \strlen($digits)) {
            return false;
        }

        $base = substr($digits, 0, 9);
        $check = (int) substr($digits, 9, 2);

        return self::controlNumber($base) === $check || self::controlNumber('2'.$base) === $check;
    }

    private static function controlNumber(string $number): int
    {
        $remainder = (int) $number % 97;

        return 0 === $remainder ? 97 : 97 - $remainder;
    }
}
