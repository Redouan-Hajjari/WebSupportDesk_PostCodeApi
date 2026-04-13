<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Model\Data;

use WebSupportDesk\PostCodeApi\Api\Data\AddressResultInterface;

class AddressResult implements AddressResultInterface
{
    public function __construct(
        private readonly ?string $street = null,
        private readonly ?string $city = null,
        private readonly ?string $municipality = null,
        private readonly ?string $province = null,
        private readonly ?string $displayAddress = null
    ) {
    }

    public function getStreet(): ?string
    {
        return $this->street;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function getMunicipality(): ?string
    {
        return $this->municipality;
    }

    public function getProvince(): ?string
    {
        return $this->province;
    }

    public function getDisplayAddress(): ?string
    {
        return $this->displayAddress;
    }
}
