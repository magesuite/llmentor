<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Controller;

class Router implements \Magento\Framework\App\RouterInterface
{
    public const ROUTE_PATH = 'llms.txt';

    public function __construct(
        protected \Magento\Framework\App\ActionFactory $actionFactory,
        protected \MageSuite\Llmentor\Helper\Configuration $configuration
    ) {
    }

    public function match(\Magento\Framework\App\RequestInterface $request): ?\Magento\Framework\App\ActionInterface
    {
        $pathInfo = trim((string) $request->getPathInfo(), '/');

        if ($pathInfo !== self::ROUTE_PATH) {
            return null;
        }

        if (!$this->configuration->isEnabled()) {
            return null;
        }

        $request->setModuleName('llmentor');
        $request->setControllerName('index');
        $request->setActionName('index');

        return $this->actionFactory->create(\MageSuite\Llmentor\Controller\Index\Index::class);
    }
}
