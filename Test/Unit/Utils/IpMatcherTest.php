<?php declare(strict_types=1);
/**
 * Yireo SalesBlock2ByIp for Magento
 *
 * @package     Yireo_SalesBlock2ByIp
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2018 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

namespace Yireo\SalesBlock2ByIp\Test\Unit\Utils;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2ByIp\Test\Unit\DataProvider\IpPatterns;
use Yireo\SalesBlock2ByIp\Utils\IpMatcher as Target;

class IpMatcherTest extends TestCase
{
    #[DataProviderExternal(IpPatterns::class, 'getData')]
    public function testMatch(string $ip, string $matchPattern, bool $returnValue): void
    {
        $message = sprintf('Comparing "%s" with "%s"', $ip, $matchPattern);
        $this->assertSame($returnValue, (new Target())->match($ip, $matchPattern), $message);
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function getRanges(): array
    {
        return [
            'cidr' => ['192.168.1.5', '192.168.1.0/24', true],
            'cidr outside' => ['192.168.2.5', '192.168.1.0/24', false],
            'hyphen range' => ['192.168.1.5', '192.168.1.1 - 192.168.1.10', true],
            'trimmed range' => ['192.168.1.5', " 192.168.1.0/24\x00", true],
            'trimmed ip' => [" 192.168.1.5\n", '192.168.1.0/24', true],
            'ipv4-mapped ip' => ['::ffff:192.168.1.5', '192.168.1.0/24', true],
            'ipv6 cidr' => ['2001:db8::1', '2001:db8::/32', true],
            'single ip is no range' => ['192.168.1.5', '192.168.1.5', false],
            'wildcard is no range' => ['192.168.1.5', '*', false],
            'invalid range' => ['192.168.1.5', '192.168.1.0/33', false],
            'invalid ip' => ['foo', '192.168.1.0/24', false],
            'empty ip' => ['', '0.0.0.0/0', false],
        ];
    }

    #[DataProvider('getRanges')]
    public function testMatchIpRange(string $ip, string $range, bool $expected): void
    {
        $this->assertSame($expected, (new Target())->matchIpRange($ip, $range));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function getPatterns(): array
    {
        return [
            'wildcard' => ['*', true],
            'wildcard with spaces' => [' * ', true],
            'ipv4' => ['192.168.1.5', true],
            'ipv6' => ['2001:db8::1', true],
            'ipv4-mapped ipv6' => ['::ffff:10.0.0.1', true],
            'ipv4 cidr' => ['192.168.1.0/24', true],
            'ipv6 cidr' => ['2001:db8::/32', true],
            'all ipv4' => ['0.0.0.0/0', true],
            'all ipv6' => ['::/0', true],
            'hyphen range' => ['192.168.1.1 - 192.168.1.10', true],
            'hyphen range without spaces' => ['192.168.1.1-192.168.1.10', true],
            'partial wildcard' => ['192.168.1.*', false],
            'double wildcard' => ['**', false],
            'ipv4 prefix too long' => ['10.0.0.0/33', false],
            'ipv6 prefix too long' => ['2001:db8::/129', false],
            'short cidr' => ['192.168.1/24', false],
            'trailing garbage' => ['192.168.1.0/24x', false],
            'reversed range' => ['192.168.1.10 - 192.168.1.1', false],
            'mixed range' => ['192.168.1.1 - 2001:db8::1', false],
            'ip with port' => ['1.2.3.4:80', false],
            'text' => ['foo', false],
            'empty' => ['', false],
        ];
    }

    #[DataProvider('getPatterns')]
    public function testIsValidPattern(string $pattern, bool $expected): void
    {
        $this->assertSame($expected, (new Target())->isValidPattern($pattern));
    }

    #[DataProviderExternal(IpPatterns::class, 'getData')]
    public function testValidPatternIsNeededForMatch(string $ip, string $matchPattern, bool $returnValue): void
    {
        if ($returnValue === false) {
            $this->addToAssertionCount(1);
            return;
        }

        $this->assertTrue((new Target())->isValidPattern($matchPattern), $matchPattern);
    }
}
