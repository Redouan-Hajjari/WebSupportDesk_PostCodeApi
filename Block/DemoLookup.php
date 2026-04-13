<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use WebSupportDesk\PostCodeApi\Api\Data\LookupResultInterface;
use WebSupportDesk\PostCodeApi\Api\PostcodeLookupInterface;
use WebSupportDesk\PostCodeApi\Model\Config as PostcodeApiConfig;

class DemoLookup extends Template
{
    private ?LookupResultInterface $lookupResultCache = null;

    private bool $lookupExecuted = false;

    public function __construct(
        Context $context,
        private readonly PostcodeLookupInterface $postcodeLookup,
        private readonly PostcodeApiConfig $postcodeApiConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isLookupActive(): bool
    {
        return $this->postcodeApiConfig->isLookupActive();
    }

    public function getFormActionUrl(): string
    {
        return $this->getUrl('wsdpostcode/index/index');
    }

    public function getSubmittedPostcode(): string
    {
        return (string)$this->getRequest()->getParam('postcode', '');
    }

    public function getSubmittedHouseNumber(): string
    {
        return (string)$this->getRequest()->getParam('house_number', '');
    }

    public function getSubmittedAddition(): string
    {
        return (string)$this->getRequest()->getParam('addition', '');
    }

    public function shouldRunLookup(): bool
    {
        return trim($this->getSubmittedPostcode()) !== '' && trim($this->getSubmittedHouseNumber()) !== '';
    }

    public function getLookupResult(): ?LookupResultInterface
    {
        if ($this->lookupExecuted) {
            return $this->lookupResultCache;
        }
        $this->lookupExecuted = true;

        if (!$this->shouldRunLookup()) {
            $this->lookupResultCache = null;
            return null;
        }

        if (!$this->postcodeApiConfig->isLookupActive()) {
            $this->lookupResultCache = null;
            return null;
        }

        $this->lookupResultCache = $this->postcodeLookup->lookup(
            $this->getSubmittedPostcode(),
            $this->getSubmittedHouseNumber(),
            $this->getSubmittedAddition()
        );

        return $this->lookupResultCache;
    }
}
