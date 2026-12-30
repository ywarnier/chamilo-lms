<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\CoreBundle\Sis;

use Chamilo\CoreBundle\Sis\BelgianNationalNumber;
use PHPUnit\Framework\TestCase;

final class BelgianNationalNumberTest extends TestCase
{
    public function testOfficialExampleFromTheNationalRegister(): void
    {
        // T.I. 000 example: 42.01.22.051-81
        self::assertTrue(BelgianNationalNumber::isValid('42.01.22-051.81'));
        self::assertTrue(BelgianNationalNumber::isValid('42012205181'));
        self::assertSame('42012205181', BelgianNationalNumber::normalize('42.01.22-051.81'));
    }

    public function testRejectsWrongCheckDigits(): void
    {
        self::assertFalse(BelgianNationalNumber::isValid('42012205100'));
        self::assertFalse(BelgianNationalNumber::isValid('123'));
        self::assertFalse(BelgianNationalNumber::isValid(null));
    }

    public function testAcceptsAPostTwoThousandNumber(): void
    {
        $base = '050122051';
        $check = 97 - ((int) ('2'.$base) % 97);
        $number = $base.\sprintf('%02d', $check);

        self::assertTrue(BelgianNationalNumber::isValid($number));
    }
}
