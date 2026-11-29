<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByIp\Test\Integration;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\TestFramework\Helper\Bootstrap;

trait ClientIp
{
    private function setClientIp(string $remoteAddress, string $forwardedFor = ''): void
    {
        /** @var HttpRequest $request */
        $request = Bootstrap::getObjectManager()->get(RequestInterface::class);
        $server = $request->getServer();
        $server->set('REMOTE_ADDR', $remoteAddress);
        $server->set('HTTP_X_FORWARDED_FOR', $forwardedFor);
        $request->setServer($server);
    }
}
