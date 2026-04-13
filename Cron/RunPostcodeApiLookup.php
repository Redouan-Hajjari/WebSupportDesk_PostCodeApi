<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Cron;

use Psr\Log\LoggerInterface;
use WebSupportDesk\PostCodeApi\Api\PostcodeLookupInterface;
use WebSupportDesk\PostCodeApi\Model\Config as PostcodeApiConfig;

class RunPostcodeApiLookup
{
    public function __construct(
        private readonly PostcodeLookupInterface $postcodeLookup,
        private readonly LoggerInterface $logger,
        private readonly PostcodeApiConfig $postcodeApiConfig
    ) {
    }

    public function execute(): void
    {
        if (!$this->postcodeApiConfig->isLookupActive()) {
            return;
        }

        $lookups = [
            ['postcode' => '3011AA', 'house_number' => '1', 'house_number_addition' => ''],
            ['postcode' => '1012JS', 'house_number' => '5', 'house_number_addition' => 'B'],
            ['postcode' => '1012JS', 'house_number' => '5', 'house_number_addition' => 'C'],
        ];

        foreach ($lookups as $lookup) {
            try {
                $this->postcodeLookup->lookup(
                    $lookup['postcode'],
                    $lookup['house_number'],
                    $lookup['house_number_addition']
                );
            } catch (\Throwable $throwable) {
                $this->logger->error(
                    'WebSupportDesk PostCodeApi cron lookup failed.',
                    [
                        'exception' => $throwable->getMessage(),
                        'postcode' => $lookup['postcode'],
                        'house_number' => $lookup['house_number'],
                    ]
                );
            }
        }
    }
}
