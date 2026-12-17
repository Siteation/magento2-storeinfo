<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class TimeFormat implements OptionSourceInterface
{
    public const FORMAT_24H = '24h';

    public const FORMAT_BELGIAN = 'be';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::FORMAT_24H, 'label' => __('24-hour (09:00, 17:45)')],
            ['value' => self::FORMAT_BELGIAN, 'label' => __('Belgian (9u, 17u45)')],
        ];
    }
}
