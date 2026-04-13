<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use WebSupportDesk\PostCodeApi\Model\Config;

class ApiMode implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => Config::API_MODE_ONLINE, 'label' => __('Online (call PDOK)')],
            ['value' => Config::API_MODE_OFFLINE, 'label' => __('Offline (do not call PDOK)')],
        ];
    }
}
