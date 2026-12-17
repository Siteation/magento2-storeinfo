<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Model;

use Magento\Framework\DataObject\IdentityInterface;

/**
 * Cache tag of every page that carries the open status data.
 * Cleaning it purges those pages, in the built-in full page cache and in Varnish.
 */
class OpenStatusCacheIdentity implements IdentityInterface
{
    public const CACHE_TAG = 'siteation_storeinfo_open_status';

    public function getIdentities(): array
    {
        return [self::CACHE_TAG];
    }
}
