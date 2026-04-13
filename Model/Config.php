<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class Config
{
    public const XML_PATH_ENABLED = 'websupportdesk_postcodeapi/general/enabled';

    public const XML_PATH_API_MODE = 'websupportdesk_postcodeapi/general/api_mode';

    public const API_MODE_ONLINE = 'online';

    public const API_MODE_OFFLINE = 'offline';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Master switch: module features (checkout block, API, demo) respect this.
     */
    public function isModuleEnabled(?int $storeId = null): bool
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);

        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, $scopeType, $scopeCode);
    }

    /**
     * When false, PDOK must not be called (manual address / fallback UI).
     */
    public function isApiModeOnline(?int $storeId = null): bool
    {
        [$scopeType, $scopeCode] = $this->resolveScope($storeId);
        $mode = (string)$this->scopeConfig->getValue(
            self::XML_PATH_API_MODE,
            $scopeType,
            $scopeCode
        );

        return $mode === '' || $mode === self::API_MODE_ONLINE;
    }

    /**
     * True when module is on and PDOK may be used.
     */
    public function isLookupActive(?int $storeId = null): bool
    {
        return $this->isModuleEnabled($storeId) && $this->isApiModeOnline($storeId);
    }

    /**
     * @return array{0: string, 1: int|string|null}
     */
    private function resolveScope(?int $storeId): array
    {
        if ($storeId !== null) {
            if ($storeId > 0) {
                return [ScopeInterface::SCOPE_STORE, $storeId];
            }

            return [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null];
        }

        try {
            $id = (int)$this->storeManager->getStore()->getId();
            if ($id > 0) {
                return [ScopeInterface::SCOPE_STORE, $id];
            }
        } catch (\Throwable) {
            // fall through to default scope
        }

        return [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null];
    }
}
