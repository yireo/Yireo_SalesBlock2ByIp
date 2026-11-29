<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Frontend;

use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2ByIp\Test\Integration\ClientIp;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class RemoteAddressTest extends TestCase
{
    use ClientIp;

    public function testRemoteAddressIgnoresForwardedForHeader(): void
    {
        $this->setClientIp('203.0.113.5', '8.8.8.8');

        $remoteAddress = Bootstrap::getObjectManager()->create(RemoteAddress::class);
        $this->assertSame('203.0.113.5', $remoteAddress->getRemoteAddress());
    }
}
