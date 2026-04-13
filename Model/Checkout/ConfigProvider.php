<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Model\Checkout;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Directory\Model\ResourceModel\Region\CollectionFactory as RegionCollectionFactory;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use WebSupportDesk\PostCodeApi\Model\Config as PostcodeApiConfig;

class ConfigProvider implements ConfigProviderInterface
{
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly RegionCollectionFactory $regionCollectionFactory,
        private readonly UrlInterface $url,
        private readonly PostcodeApiConfig $postcodeApiConfig
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getConfig(): array
    {
        $store = $this->storeManager->getStore();
        $storeCode = $store->getCode();
        $storeId = (int)$store->getId();
        $lookupActive = $this->postcodeApiConfig->isLookupActive($storeId);

        return [
            'wsdPostcodeLookup' => [
                'storeCode' => $storeCode,
                'countryCode' => 'NL',
                'regionByProvince' => $this->getNlRegionMap(),
                'lookupActive' => $lookupActive,
                // Server-built URL: checkout loads before mage/url.setBaseUrl() runs, so url.build() can be wrong.
                'lookupUrl' => $lookupActive
                    ? $this->url->getUrl(
                        'wsdpostcode/index/lookup',
                        ['_secure' => $store->isCurrentlySecure()]
                    )
                    : '',
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function getNlRegionMap(): array
    {
        $collection = $this->regionCollectionFactory->create();
        $collection->addCountryFilter('NL');
        $map = [];
        foreach ($collection as $region) {
            $name = $region->getDefaultName();
            if ($name) {
                $map[$this->normalizeProvinceKey($name)] = (int)$region->getRegionId();
            }
        }

        return $map;
    }

    private function normalizeProvinceKey(string $name): string
    {
        $normalized = mb_strtolower($name);

        return str_replace([' ', '-', "'", '"'], '', $normalized);
    }
}
