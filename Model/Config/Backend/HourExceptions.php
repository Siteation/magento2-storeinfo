<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Model\Config\Backend;

use Magento\Framework\Exception\LocalizedException;

/**
 * Dates as YYYY-MM-DD, with hours in the same notation as the daily hours. Blank hours means closed.
 */
class HourExceptions extends AbstractHourRows
{
    protected function validateRow(array $row): void
    {
        $date = trim((string) ($row['date'] ?? ''));
        if (!$this->isValidDate($date)) {
            throw new LocalizedException(__(
                'Opening hours exception: "%1" is not a valid date. Use the format YYYY-MM-DD, e.g. 2026-12-25.',
                $date
            ));
        }

        $this->assertHoursReadable((string) ($row['hours'] ?? ''), $date);
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }
}
