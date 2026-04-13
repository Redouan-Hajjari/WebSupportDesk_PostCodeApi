<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use WebSupportDesk\PostCodeApi\Api\Data\AddressResultInterface;
use WebSupportDesk\PostCodeApi\Api\Data\LookupResultInterface;
use WebSupportDesk\PostCodeApi\Api\PostcodeLookupInterface;

/**
 * Storefront JSON lookup (same service as REST + demo). Query: postcode, house_number, addition.
 */
class Lookup implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $resultJsonFactory,
        private readonly PostcodeLookupInterface $postcodeLookup
    ) {
    }

    public function execute(): Json
    {
        $postcode = trim((string)$this->request->getParam('postcode', ''));
        $houseNumber = trim((string)$this->request->getParam(
            'house_number',
            (string)$this->request->getParam('houseNumber', '')
        ));
        $addition = trim((string)$this->request->getParam(
            'addition',
            (string)$this->request->getParam('houseNumberAddition', '')
        ));

        if ($postcode === '' || $houseNumber === '') {
            return $this->jsonResponse([
                'success' => false,
                'postcode' => $postcode,
                'house_number' => $houseNumber,
                'house_number_addition' => $addition,
                'address' => null,
            ]);
        }

        $result = $this->postcodeLookup->lookup($postcode, $houseNumber, $addition);

        return $this->jsonResponse($this->lookupResultToArray($result));
    }

    private function lookupResultToArray(LookupResultInterface $result): array
    {
        return [
            'success' => $result->getSuccess(),
            'postcode' => $result->getPostcode(),
            'house_number' => $result->getHouseNumber(),
            'house_number_addition' => $result->getHouseNumberAddition(),
            'response_code' => $result->getResponseCode(),
            'request_url' => $result->getRequestUrl(),
            'pdok_num_found' => $result->getPdokNumFound(),
            'address' => $this->addressToArray($result->getAddress()),
            'pdok_response_data_json' => $result->getPdokResponseDataJson(),
            'raw_response' => $result->getRawResponse(),
        ];
    }

    private function addressToArray(?AddressResultInterface $address): ?array
    {
        if ($address === null) {
            return null;
        }

        return [
            'street' => $address->getStreet(),
            'city' => $address->getCity(),
            'municipality' => $address->getMunicipality(),
            'province' => $address->getProvince(),
            'display_address' => $address->getDisplayAddress(),
        ];
    }

    private function jsonResponse(array $data): Json
    {
        $json = $this->resultJsonFactory->create();
        $json->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate', true);
        $json->setData($data);

        return $json;
    }
}
