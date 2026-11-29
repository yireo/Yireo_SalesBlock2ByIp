<?php declare(strict_types=1);

/**
 * Yireo SalesBlock2ByIp for Magento
 *
 * @package     Yireo_SalesBlock2ByIp
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2018 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

namespace Yireo\SalesBlock2ByIp\Test\Unit\Matcher;

use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Api\MatcherValidatorInterface;
use Yireo\SalesBlock2\Exception\NoMatchException;
use Yireo\SalesBlock2\Helper\Data;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2ByIp\Matcher\Matcher as Target;
use Yireo\SalesBlock2ByIp\Test\Unit\DataProvider\IpPatterns;
use Yireo\SalesBlock2ByIp\Utils\CurrentIp;
use Yireo\SalesBlock2ByIp\Utils\IpMatcher;

class MatcherTest extends TestCase
{
    private string $currentIpValue = '';

    /**
     * @var string[]
     */
    private array $matchPatterns = [];

    private Debugger&MockObject $debugger;

    protected function setUp(): void
    {
        $this->debugger = $this->createMock(Debugger::class);
    }

    public function testGetCode(): void
    {
        $this->assertSame('ip', $this->getTargetObject()->getCode());
    }

    public function testGetName(): void
    {
        $this->assertNotEmpty($this->getTargetObject()->getName());
    }

    public function testGetDescription(): void
    {
        $this->assertNotEmpty($this->getTargetObject()->getDescription());
    }

    #[DataProviderExternal(IpPatterns::class, 'getData')]
    public function testMatch(string $ipValue, string $matchPattern, bool $expectedReturnValue): void
    {
        $this->currentIpValue = $ipValue;
        $this->matchPatterns = [$matchPattern];
        $target = $this->getTargetObject();

        if ($expectedReturnValue === false) {
            $this->expectException(NoMatchException::class);
            $target->match($matchPattern);
            return;
        }

        $message = sprintf('Comparing "%s" with "%s"', $ipValue, $matchPattern);
        $match = $target->match($matchPattern);
        $this->assertInstanceOf(RuleMatch::class, $match, $message);
        $this->assertMessageDoesNotRevealPattern($match, $matchPattern);
    }

    public function testMatchReturnsTheFirstMatchingPattern(): void
    {
        $this->currentIpValue = '192.168.1.5';
        $this->matchPatterns = ['10.0.0.1', '192.168.1.0/24', '*'];

        $this->debugger->expects($this->once())
            ->method('debug')
            ->with('IP 192.168.1.5 matched pattern 192.168.1.0/24');

        $match = $this->getTargetObject()->match('10.0.0.1, 192.168.1.0/24, *');
        $this->assertStringContainsString('192.168.1.5', $this->getMessage($match));
        $this->assertSame('Blocked: 192.168.1.5', $this->getMessage($match, 'Blocked: %ip%'));
    }

    public function testNoMatchDoesNotLogAnything(): void
    {
        $this->currentIpValue = '192.168.1.5';
        $this->matchPatterns = ['10.0.0.1', '10.0.0.0/8'];

        $this->debugger->expects($this->never())->method('debug');

        $this->expectException(NoMatchException::class);
        $this->getTargetObject()->match('10.0.0.1, 10.0.0.0/8');
    }

    public function testNoPatternsDoNotMatch(): void
    {
        $this->currentIpValue = '192.168.1.5';
        $this->matchPatterns = [];

        $this->expectException(NoMatchException::class);
        $this->getTargetObject()->match('');
    }

    public function testMatcherIsValidator(): void
    {
        $this->assertInstanceOf(MatcherValidatorInterface::class, $this->getTargetObject());
    }

    /**
     * @return array<string, array{string[]}>
     */
    public static function getValidValues(): array
    {
        return [
            'single ip' => [['192.168.1.5']],
            'multiple patterns' => [['192.168.1.5', '10.0.0.0/8', '2001:db8::/32', '192.168.2.1 - 192.168.2.9']],
            'wildcard' => [['*']],
        ];
    }

    /**
     * @param string[] $patterns
     */
    #[DataProvider('getValidValues')]
    public function testValidateAcceptsValidPatterns(array $patterns): void
    {
        $this->matchPatterns = $patterns;
        $this->getTargetObject()->validate(implode("\n", $patterns));
        $this->addToAssertionCount(1);
    }

    /**
     * @return array<string, array{string[], string}>
     */
    public static function getInvalidValues(): array
    {
        return [
            'empty' => [[], 'IP pattern can not be empty'],
            'partial wildcard' => [['192.168.1.*'], 'IP pattern "192.168.1.*" is invalid'],
            'prefix too long' => [['10.0.0.0/33'], 'IP pattern "10.0.0.0/33" is invalid'],
            'reversed range' => [['192.168.1.9 - 192.168.1.1'], 'IP pattern "192.168.1.9 - 192.168.1.1" is invalid'],
            'one invalid pattern' => [['192.168.1.5', 'foo'], 'IP pattern "foo" is invalid'],
        ];
    }

    /**
     * @param string[] $patterns
     */
    #[DataProvider('getInvalidValues')]
    public function testValidateRejectsInvalidPatterns(array $patterns, string $expectedMessage): void
    {
        $this->matchPatterns = $patterns;

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage($expectedMessage);
        $this->getTargetObject()->validate(implode("\n", $patterns));
    }

    private function assertMessageDoesNotRevealPattern(RuleMatch $match, string $matchPattern): void
    {
        $message = $this->getMessage($match);
        $this->assertStringNotContainsString('Matched IP with', $message);
        $matchPattern = trim($matchPattern, " \f\n\r\t\v\x00");
        if (!str_contains($this->currentIpValue, $matchPattern)) {
            $this->assertStringNotContainsString($matchPattern, $message);
        }
    }

    private function getMessage(RuleMatch $match, string $frontendLabel = ''): string
    {
        $rule = $this->createMock(RuleInterface::class);
        $rule->method('getFrontendLabel')->willReturn($frontendLabel);
        $match->setRule($rule);

        return $match->getMessage();
    }

    private function getTargetObject(): Target
    {
        $currentIp = $this->createMock(CurrentIp::class);
        $currentIp->method('getValue')->willReturn($this->currentIpValue);

        $helper = $this->createMock(Data::class);
        $helper->method('stringToArray')->willReturnCallback(fn () => $this->matchPatterns);

        return new Target($currentIp, new IpMatcher(), $helper, $this->debugger);
    }
}
