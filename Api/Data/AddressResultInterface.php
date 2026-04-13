<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Api\Data;

interface AddressResultInterface
{
    public function getStreet(): ?string;

    public function getCity(): ?string;

    public function getMunicipality(): ?string;

    public function getProvince(): ?string;

    public function getDisplayAddress(): ?string;
}
