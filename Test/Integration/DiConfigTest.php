<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class DiConfigTest extends TestCase
{
    public function testModuleDoesNotOverrideRemoteAddress(): void
    {
        $moduleDir = Bootstrap::getObjectManager()->get(ComponentRegistrar::class)
            ->getPath(ComponentRegistrar::MODULE, 'Yireo_SalesBlock2ByIp');
        $diFiles = array_merge(glob($moduleDir . '/etc/di.xml') ?: [], glob($moduleDir . '/etc/*/di.xml') ?: []);
        $this->assertNotEmpty($diFiles);

        foreach ($diFiles as $diFile) {
            $this->assertStringNotContainsString('RemoteAddress', (string)file_get_contents($diFile), $diFile);
        }
    }
}
