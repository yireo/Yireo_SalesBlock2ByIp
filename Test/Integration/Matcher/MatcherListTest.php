<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration\Matcher;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2ByIp\Matcher\Matcher;

class MatcherListTest extends TestCase
{
    public function testIpMatcherIsRegistered(): void
    {
        $matcherList = Bootstrap::getObjectManager()->get(MatcherList::class);
        $this->assertInstanceOf(Matcher::class, $matcherList->getMatcherByCode('ip'));
    }
}
