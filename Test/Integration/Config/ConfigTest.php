<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Config;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2ByIp\Config\Config;

class ConfigTest extends TestCase
{
    /**
     * @magentoConfigFixture default/salesblock/settings/trusted_proxies 10.0.0.1, foo, 2001:db8::1
     * @magentoConfigFixture current_store salesblock/settings/trusted_proxies 10.0.0.1, foo, 2001:db8::1
     */
    public function testTrustedProxiesAreReadFromConfiguration(): void
    {
        $config = Bootstrap::getObjectManager()->get(Config::class);
        $this->assertSame(['10.0.0.1', '2001:db8::1'], $config->getTrustedProxies());
    }

    public function testTrustedProxiesAreEmptyByDefault(): void
    {
        $this->assertSame([], Bootstrap::getObjectManager()->get(Config::class)->getTrustedProxies());
    }
}
