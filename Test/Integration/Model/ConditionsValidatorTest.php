<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Model\Rule\ConditionsValidator;

class ConditionsValidatorTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function getValidValues(): array
    {
        return [
            'single ip' => ['192.168.1.5'],
            'list of patterns' => ["192.168.1.5\n10.0.0.0/8, 2001:db8::/32 | 192.168.2.1 - 192.168.2.9"],
            'wildcard' => ['*'],
        ];
    }

    #[DataProvider('getValidValues')]
    public function testValidIpConditionsAreAccepted(string $value): void
    {
        $conditions = (string)json_encode([['name' => 'ip', 'value' => $value]]);
        $this->assertSame($conditions, $this->getValidator()->validate($conditions));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function getInvalidValues(): array
    {
        return [
            'empty' => [' '],
            'partial wildcard' => ['192.168.1.*'],
            'prefix too long' => ['10.0.0.0/33'],
            'reversed range' => ['192.168.1.9 - 192.168.1.1'],
            'one invalid pattern in a list' => ['192.168.1.5, foo'],
        ];
    }

    #[DataProvider('getInvalidValues')]
    public function testInvalidIpConditionsAreRejected(string $value): void
    {
        $this->expectException(LocalizedException::class);
        $this->getValidator()->validate((string)json_encode([['name' => 'ip', 'value' => $value]]));
    }

    private function getValidator(): ConditionsValidator
    {
        return Bootstrap::getObjectManager()->get(ConditionsValidator::class);
    }
}
