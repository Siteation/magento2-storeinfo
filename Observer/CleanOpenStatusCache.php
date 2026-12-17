<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Observer;

use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Siteation\StoreInfo\Model\OpenStatusCacheIdentity;

/**
 * Purges the pages that carry the open status (built-in FPC and Varnish both listen to clean_cache_by_tags)
 * when a setting that changes the status is saved. Other fields in the same sections never purge pages.
 */
class CleanOpenStatusCache implements ObserverInterface
{
    private const RELEVANT_PATHS = [
        'siteation_storeinfo/opening_hours/',
        'siteation_storeinfo/open_status/',
        'general/store_information/hours',
        'general/locale/timezone',
        'general/locale/code',
    ];

    private EventManager $eventManager;

    public function __construct(EventManager $eventManager)
    {
        $this->eventManager = $eventManager;
    }

    public function execute(Observer $observer)
    {
        $changedPaths = (array) $observer->getEvent()->getData('changed_paths');

        foreach ($changedPaths as $path) {
            foreach (self::RELEVANT_PATHS as $prefix) {
                if (str_starts_with((string) $path, $prefix)) {
                    $this->eventManager->dispatch('clean_cache_by_tags', ['object' => new OpenStatusCacheIdentity()]);
                    return;
                }
            }
        }
    }
}
