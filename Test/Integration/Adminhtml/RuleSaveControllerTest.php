<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\SalesBlock2\Model\ResourceModel\Rule\CollectionFactory;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class RuleSaveControllerTest extends AbstractBackendController
{
    public function testValidIpRuleIsSaved(): void
    {
        $this->postRule('Valid IP rule', '192.168.1.0/24, 2001:db8::1');

        $this->assertRedirect($this->stringContains('salesblock/rule/index'));
        $this->assertSame(1, $this->countRulesWithLabel('Valid IP rule'));
    }

    public function testInvalidIpRuleIsRejected(): void
    {
        $this->postRule('Invalid IP rule', '192.168.1.*');

        $this->assertRedirect($this->stringContains('salesblock/rule/form'));
        $this->assertSessionMessages(
            $this->containsEqual(
                'IP pattern "192.168.1.*" is invalid. Use an IP address, a CIDR range, '
                . 'a range like 192.168.1.1 - 192.168.1.10 or *'
            ),
            MessageInterface::TYPE_ERROR
        );
        $this->assertSame(0, $this->countRulesWithLabel('Invalid IP rule'));
    }

    private function postRule(string $label, string $pattern): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue([
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
            'label' => $label,
            'status' => '1',
            'conditions' => json_encode([['name' => 'ip', 'value' => $pattern]]),
        ]);
        $this->dispatch('backend/salesblock/rule/save');
    }

    private function countRulesWithLabel(string $label): int
    {
        $collection = $this->_objectManager->get(CollectionFactory::class)->create();
        $collection->addFieldToFilter('label', $label);

        return $collection->getSize();
    }
}
