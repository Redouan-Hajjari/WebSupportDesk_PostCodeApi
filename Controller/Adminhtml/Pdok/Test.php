<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Controller\Adminhtml\Pdok;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use WebSupportDesk\PostCodeApi\Model\PdokConnectivityChecker;

class Test extends Action
{
    public const ADMIN_RESOURCE = 'WebSupportDesk_PostCodeApi::config';

    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonFactory,
        private readonly PdokConnectivityChecker $pdokConnectivityChecker
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $ping = $this->pdokConnectivityChecker->ping();

        return $this->jsonFactory->create()->setData([
            'success' => $ping['success'],
            'message' => $ping['message'],
            'http_status' => $ping['http_status'],
        ]);
    }
}
