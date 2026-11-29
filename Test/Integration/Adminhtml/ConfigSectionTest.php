<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Adminhtml;

use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class ConfigSectionTest extends AbstractBackendController
{
    public function testTrustedProxiesFieldIsShown(): void
    {
        $this->dispatch('backend/admin/system_config/edit/section/salesblock/');

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('id="salesblock_settings_trusted_proxies"', $body);
        $this->assertStringContainsString('Trusted proxies', $body);
    }
}
