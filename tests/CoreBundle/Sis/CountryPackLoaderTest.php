<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\CoreBundle\Sis;

use Chamilo\CoreBundle\Sis\Country\CountryPackLoader;
use PHPUnit\Framework\TestCase;

final class CountryPackLoaderTest extends TestCase
{
    private CountryPackLoader $loader;

    protected function setUp(): void
    {
        $this->loader = new CountryPackLoader(\dirname(__DIR__, 3).'/src/CoreBundle/Sis/Country/packs');
    }

    public function testShippedPacksIncludeNeutralAndBelgium(): void
    {
        $packs = $this->loader->getAvailablePacks();

        self::assertArrayHasKey('default', $packs);
        self::assertArrayHasKey('be', $packs);
        self::assertSame('default', array_key_first($packs));
    }

    public function testUnknownOrMalformedCodesFallBackToNeutral(): void
    {
        self::assertSame('default', $this->loader->normalizeCode(null));
        self::assertSame('default', $this->loader->normalizeCode(''));
        self::assertSame('default', $this->loader->normalizeCode('../etc'));
        self::assertSame('default', $this->loader->normalizeCode('BE'));
        self::assertSame('default', $this->loader->normalizeCode('unknown'));
        self::assertSame('be', $this->loader->normalizeCode('be'));
    }

    public function testBelgiumPackOverridesNeutralKeysOneLevelDeep(): void
    {
        $pack = $this->loader->load('be');

        self::assertSame('be', $pack['code']);
        self::assertSame('Belgium (example)', $pack['label']);
        self::assertSame('d/m/Y', $pack['date_format']);
        self::assertArrayHasKey('national_register_number', $pack['staff_fields']);
        self::assertArrayHasKey('staff_number', $pack['staff_fields']);
        self::assertSame('monthly', $pack['payroll']['period']);
        self::assertTrue($pack['payroll']['employer_contributions']);
        self::assertSame('ONSS/RSZ', $pack['payroll']['social_security_office']);
    }

    public function testNeutralPackHasNoCountrySpecificReports(): void
    {
        $pack = $this->loader->load('not-a-pack');

        self::assertSame('default', $pack['code']);
        self::assertSame([], $pack['reports']);
        self::assertFalse($pack['payroll']['employer_contributions']);
    }
}
