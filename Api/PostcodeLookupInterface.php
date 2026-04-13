<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Api;

use WebSupportDesk\PostCodeApi\Api\Data\LookupResultInterface;

interface PostcodeLookupInterface
{
    /**
     * Look up postcode details via external API and persist the result.
     *
     * @param string $postcode
     * @param string $houseNumber
     * @param string $houseNumberAddition
     */
    public function lookup(
        string $postcode,
        string $houseNumber,
        string $houseNumberAddition = ''
    ): LookupResultInterface;
}
