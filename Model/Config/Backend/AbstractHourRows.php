<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use Siteation\StoreInfo\Model\HoursParser;

/**
 * Dynamic rows with an "hours" column that the open status has to read.
 * A typo blocks the save, instead of showing a wrong status on the storefront.
 */
abstract class AbstractHourRows extends ArraySerialized
{
    protected HoursParser $hoursParser;

    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        HoursParser $hoursParser,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = [],
        ?Json $serializer = null
    ) {
        $this->hoursParser = $hoursParser;

        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $resource,
            $resourceCollection,
            $data,
            $serializer
        );
    }

    /**
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value)) {
            foreach ($value as $key => $row) {
                if ($key === '__empty' || !is_array($row)) {
                    continue;
                }

                $this->validateRow($row);
            }
        }

        return parent::beforeSave();
    }

    /**
     * @throws LocalizedException
     */
    abstract protected function validateRow(array $row): void;

    /**
     * @throws LocalizedException
     */
    protected function assertHoursReadable(string $hours, string $rowLabel): void
    {
        if ($this->hoursParser->parse($hours) !== null) {
            return;
        }

        throw new LocalizedException(__(
            '%1: "%2" is not valid opening hours. Use e.g. "9:00-18:00", "9:00-12:00, 13:00-18:00" or "Closed".',
            $rowLabel,
            $hours
        ));
    }
}
