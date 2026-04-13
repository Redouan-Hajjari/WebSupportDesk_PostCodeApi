<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Model;

use Exception;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Lightweight PDOK reachability check (admin “Test connection”).
 */
class PdokConnectivityChecker
{
    private const PDOK_PING_URL = 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free?q=type:adres&rows=1';

    public function __construct(
        private readonly Curl $curl,
        private readonly Json $json
    ) {
    }

    /**
     * @return array{success: bool, message: string, http_status: ?int}
     */
    public function ping(): array
    {
        try {
            $this->curl->setTimeout(15);
            $this->curl->get(self::PDOK_PING_URL);
            $code = (int)$this->curl->getStatus();
            $body = (string)$this->curl->getBody();

            if ($code >= 200 && $code < 300 && $body !== '') {
                $data = $this->json->unserialize($body);
                if (is_array($data) && isset($data['response'])) {
                    return [
                        'success' => true,
                        'message' => __('PDOK responded successfully.')->render(),
                        'http_status' => $code,
                    ];
                }
            }

            return [
                'success' => false,
                'message' => __('Unexpected response from PDOK.')->render(),
                'http_status' => $code > 0 ? $code : null,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'http_status' => null,
            ];
        }
    }
}
