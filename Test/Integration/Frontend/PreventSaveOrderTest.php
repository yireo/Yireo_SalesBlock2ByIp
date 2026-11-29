<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Frontend;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Observer\PreventSaveOrder;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2ByIp\Test\Integration\ClientIp;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class PreventSaveOrderTest extends TestCase
{
    use ClientIp;

    public function testOrderFromBlockedIpIsPrevented(): void
    {
        $this->enableWithRule('2001:db8::/32');
        $this->setClientIp('2001:db8::5');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Your IP address 2001:db8::5 is not allowed to place orders');
        $this->dispatchOrderSaveBefore();
    }

    public function testOrderFromOtherIpIsAllowed(): void
    {
        $this->enableWithRule('2001:db8::/32');
        $this->setClientIp('198.51.100.7');

        $this->dispatchOrderSaveBefore();
        $this->addToAssertionCount(1);
    }

    private function enableWithRule(string $pattern): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(MutableScopeConfigInterface::class)->setValue('salesblock/settings/enabled', 1);
        $objectManager->get(RuleProvider::class)->createRule('ip', $pattern, true);
    }

    private function dispatchOrderSaveBefore(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $order = $objectManager->create(Order::class);
        $order->setCustomerEmail('guest@example.com');
        $order->setCustomerIsGuest(true);

        $event = new Event(['name' => 'sales_order_save_before', 'order' => $order]);
        $objectManager->get(PreventSaveOrder::class)->execute(new Observer(['event' => $event]));
    }
}
