<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration;

use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;

    public function testModuleIsEnabled(): void
    {
        $this->assertModuleIsRegistered('Yireo_SalesBlock2ByIp');
        $this->assertModuleIsEnabled('Yireo_SalesBlock2ByIp');
    }

    public function testModuleIsLoadedAfterSalesBlock2(): void
    {
        $moduleNames = Bootstrap::getObjectManager()->create(ModuleList::class)->getNames();
        $this->assertContains('Yireo_SalesBlock2', $moduleNames);
        $this->assertGreaterThan(
            array_search('Yireo_SalesBlock2', $moduleNames, true),
            array_search('Yireo_SalesBlock2ByIp', $moduleNames, true)
        );
    }
}
