<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Model\Data;

use WebSupportDesk\PostCodeApi\Api\Data\AddressResultInterface;
use WebSupportDesk\PostCodeApi\Api\Data\LookupResultInterface;

class LookupResult implements LookupResultInterface
{
    public function __construct(
        private readonly bool $success,
        private readonly string $postcode,
        private readonly string $houseNumber,
        private readonly string $houseNumberAddition,
        private readonly ?int $responseCode,
        private readonly string $requestUrl,
        private readonly ?int $pdokNumFound,
        private readonly ?AddressResultInterface $address,
        private readonly string $pdokResponseDataJson,
        private readonly ?string $rawResponse
    ) {
    }

    public function getSuccess(): bool
    {
        return $this->success;
    }

    public function getPostcode(): string
    {
        return $this->postcode;
    }

    public function getHouseNumber(): string
    {
        return $this->houseNumber;
    }

    public function getHouseNumberAddition(): string
    {
        return $this->houseNumberAddition;
    }

    public function getResponseCode(): ?int
    {
        return $this->responseCode;
    }

    public function getRequestUrl(): string
    {
        return $this->requestUrl;
    }

    public function getPdokNumFound(): ?int
    {
        return $this->pdokNumFound;
    }

    public function getAddress(): ?AddressResultInterface
    {
        return $this->address;
    }

    public function getPdokResponseDataJson(): string
    {
        return $this->pdokResponseDataJson;
    }

    public function getRawResponse(): ?string
    {
        return $this->rawResponse;
    }
}
