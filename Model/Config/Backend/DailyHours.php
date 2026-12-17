<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Model\Config\Backend;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * The daily hours are only checked when the open status is enabled, so free text keeps working without it.
 * Blank hours stay allowed: those fall back to the general "Store Hours of Operation".
 */
class DailyHours extends AbstractHourRows
{
    private const XML_PATH_OPEN_STATUS_ENABLED = 'siteation_storeinfo/open_status/enabled';

    protected function validateRow(array $row): void
    {
        $hours = trim((string) ($row['hours'] ?? ''));
        if ($hours === '' || !$this->isOpenStatusEnabled()) {
            return;
        }

        $days = [
            'Mo' => __('Monday'),
            'Tu' => __('Tuesday'),
            'We' => __('Wednesday'),
            'Th' => __('Thursday'),
            'Fr' => __('Friday'),
            'Sa' => __('Saturday'),
            'Su' => __('Sunday'),
        ];
        $day = (string) ($row['day'] ?? '');

        $this->assertHoursReadable($hours, (string) ($days[$day] ?? $day));
    }

    /**
     * The value posted in the same save wins over the stored one, so enabling both at once is checked too.
     */
    private function isOpenStatusEnabled(): bool
    {
        $posted = $this->getData('groups/open_status/fields/enabled');
        if (is_array($posted) && empty($posted['inherit']) && array_key_exists('value', $posted)) {
            return (bool) $posted['value'];
        }

        return $this->_config->isSetFlag(
            self::XML_PATH_OPEN_STATUS_ENABLED,
            $this->getScope() ?: ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
            $this->getScopeCode()
        );
    }
}
