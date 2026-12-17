<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Block;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Siteation\StoreInfo\Model\OpenStatusCacheIdentity;

/**
 * Renders the open status data once per page. Its identity tags every page in the full page cache,
 * also while the open status is disabled, so saving the hours or enabling it purges those pages.
 */
class OpenStatusScript extends Template implements IdentityInterface
{
    public function getIdentities(): array
    {
        return [OpenStatusCacheIdentity::CACHE_TAG];
    }
}
