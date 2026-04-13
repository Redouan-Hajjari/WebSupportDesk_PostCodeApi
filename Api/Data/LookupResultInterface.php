<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Api\Data;

interface LookupResultInterface
{
    public function getSuccess(): bool;

    public function getPostcode(): string;

    public function getHouseNumber(): string;

    public function getHouseNumberAddition(): string;

    public function getResponseCode(): ?int;

    public function getRequestUrl(): string;

    public function getPdokNumFound(): ?int;

    public function getAddress(): ?AddressResultInterface;

    /**
     * JSON-encoded PDOK response document (for debugging).
     */
    public function getPdokResponseDataJson(): string;

    public function getRawResponse(): ?string;
}
