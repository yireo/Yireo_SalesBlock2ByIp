<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Frontend;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2ByIp\Test\Integration\ClientIp;
use Yireo\SalesBlock2ByIp\Utils\CurrentIp;

/**
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class RuleHelperTest extends TestCase
{
    use ClientIp;

    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->objectManager = Bootstrap::getObjectManager();
        $this->setConfigValue('salesblock/settings/enabled', 1);
    }

    public function testFindRuleWithAtLeastOneRuleThatMatchesByIp(): void
    {
        $this->setClientIp('192.168.1.1');
        $this->getRuleProvider()->createRule('ip', '192.168.1.1', true);

        $this->assertInstanceOf(RuleMatch::class, $this->findMatch());
    }

    public function testOtherIpDoesNotMatch(): void
    {
        $this->setClientIp('192.168.1.2');
        $this->getRuleProvider()->createRule('ip', '192.168.1.1', true);

        $this->assertNull($this->findMatch());
    }

    public function testDisabledRuleDoesNotMatch(): void
    {
        $this->setClientIp('192.168.1.1');
        $this->getRuleProvider()->createRule('ip', '192.168.1.1', false);

        $this->assertNull($this->findMatch(false));
    }

    public function testDisabledModuleDoesNotMatch(): void
    {
        $this->setConfigValue('salesblock/settings/enabled', 0);
        $this->setClientIp('192.168.1.1');
        $this->getRuleProvider()->createRule('ip', '192.168.1.1', true);

        $this->assertNull($this->findMatch());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function getPatternLists(): array
    {
        return [
            'new lines' => ["10.0.0.1\n192.168.1.0/24"],
            'commas' => ['10.0.0.1, 192.168.1.0/24'],
            'semicolons' => ['10.0.0.1;192.168.1.0/24'],
            'pipes' => ['10.0.0.1 | 192.168.1.1 - 192.168.1.9'],
        ];
    }

    #[DataProvider('getPatternLists')]
    public function testRuleWithMultiplePatternsMatches(string $patterns): void
    {
        $this->setClientIp('192.168.1.5');
        $this->getRuleProvider()->createRule('ip', $patterns, true);

        $this->assertInstanceOf(RuleMatch::class, $this->findMatch());
    }

    public function testStoredInvalidPatternDoesNotBreakMatching(): void
    {
        $this->setClientIp('192.168.1.5');
        $this->getRuleProvider()->createRule('ip', '192.168.1.0/33, 192.168.1.*', true);

        $this->assertNull($this->findMatch());
    }

    public function testMessageShowsIpButNotPattern(): void
    {
        $this->setClientIp('192.168.1.5');
        $this->getRuleProvider()->createRule('ip', '10.0.0.0/8, 192.168.1.0/24', true);

        $message = $this->findMatch()?->getMessage();
        $this->assertSame('Your IP address 192.168.1.5 is not allowed to place orders', $message);
    }

    public function testCurrentIpFollowsTheRequest(): void
    {
        $currentIp = $this->objectManager->get(CurrentIp::class);

        $this->setClientIp('192.168.1.5');
        $this->assertSame('192.168.1.5', $currentIp->getValue());

        $this->setClientIp('192.168.1.6');
        $this->assertSame('192.168.1.6', $currentIp->getValue());
    }

    public function testSpoofedForwardedForHeaderDoesNotBypassRule(): void
    {
        $this->setClientIp('203.0.113.5', '8.8.8.8');
        $this->getRuleProvider()->createRule('ip', '203.0.113.5', true);

        $this->assertSame('203.0.113.5', $this->objectManager->get(CurrentIp::class)->getValue());
        $this->assertInstanceOf(RuleMatch::class, $this->findMatch());
    }

    public function testSpoofedForwardedForHeaderDoesNotBlockOtherVisitor(): void
    {
        $this->setClientIp('198.51.100.7', '203.0.113.5');
        $this->getRuleProvider()->createRule('ip', '203.0.113.5', true);

        $this->assertNull($this->findMatch());
    }

    public function testForwardedForHeaderFromTrustedProxyIsUsed(): void
    {
        $this->setConfigValue('salesblock/settings/trusted_proxies', '10.0.0.1');
        $this->setClientIp('10.0.0.1', '8.8.8.8, 203.0.113.5');
        $this->getRuleProvider()->createRule('ip', '203.0.113.5', true);

        $this->assertSame('203.0.113.5', $this->objectManager->get(CurrentIp::class)->getValue());
        $this->assertInstanceOf(RuleMatch::class, $this->findMatch());
    }

    public function testTrustedProxyInOtherNotationIsRecognized(): void
    {
        $this->setConfigValue('salesblock/settings/trusted_proxies', '2001:DB8::10');
        $this->setClientIp('2001:db8::10', '203.0.113.5');
        $this->getRuleProvider()->createRule('ip', '203.0.113.0/24', true);

        $this->assertSame('203.0.113.5', $this->objectManager->get(CurrentIp::class)->getValue());
        $this->assertInstanceOf(RuleMatch::class, $this->findMatch());
    }

    private function findMatch(bool $expectRules = true): ?RuleMatch
    {
        $ruleHelper = $this->objectManager->get(Rule::class);
        if ($expectRules) {
            $this->assertNotEmpty($ruleHelper->getRules());
        }

        try {
            return $ruleHelper->findMatch();
        } catch (NotFoundException) {
            return null;
        }
    }

    private function getRuleProvider(): RuleProvider
    {
        return $this->objectManager->get(RuleProvider::class);
    }

    private function setConfigValue(string $configPath, mixed $value): void
    {
        $config = $this->objectManager->get(MutableScopeConfigInterface::class);
        $config->setValue($configPath, $value);
        $config->setValue($configPath, $value, ScopeInterface::SCOPE_STORE, 'default');
    }
}
