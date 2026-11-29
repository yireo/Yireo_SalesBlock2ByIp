<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Frontend;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Quote\Model\Quote;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Exception\RuleMatchedException;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2ByIp\Test\Integration\ClientIp;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
 */
class PreventAddToQuoteTest extends TestCase
{
    use ClientIp;

    public function testBlockedIpCanNotAddProduct(): void
    {
        $this->enableWithRule('203.0.113.0/24');
        $this->setClientIp('203.0.113.5');
        $quote = $this->createQuote();

        try {
            $quote->addProduct($this->getProduct());
            $this->fail('Adding a product should be blocked');
        } catch (RuleMatchedException $exception) {
            $this->assertSame(
                'Your IP address 203.0.113.5 is not allowed to place orders',
                $exception->getMessage()
            );
        }

        $this->assertCount(0, $quote->getAllItems());
    }

    public function testOtherIpCanAddProduct(): void
    {
        $this->enableWithRule('203.0.113.0/24');
        $this->setClientIp('198.51.100.7', '203.0.113.5');
        $quote = $this->createQuote();

        $item = $quote->addProduct($this->getProduct());
        $this->assertFalse(is_string($item), is_string($item) ? $item : '');
        $this->assertCount(1, $quote->getAllItems());
    }

    private function enableWithRule(string $pattern): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(MutableScopeConfigInterface::class)->setValue('salesblock/settings/enabled', 1);
        $objectManager->get(RuleProvider::class)->createRule('ip', $pattern, true);
    }

    private function createQuote(): Quote
    {
        $quote = Bootstrap::getObjectManager()->create(Quote::class);
        $quote->setStoreId(1);

        return $quote;
    }

    private function getProduct(): Product
    {
        /** @var Product $product */
        $product = Bootstrap::getObjectManager()->get(ProductRepositoryInterface::class)->get('simple');

        return $product;
    }
}
