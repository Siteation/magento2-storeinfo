<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\ViewModel;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Siteation\StoreInfo\Config\Config as ModuleConfig;
use Siteation\StoreInfo\Model\OpenStatusCacheIdentity;
use Siteation\StoreInfo\Model\OpenStatusPayload;

/**
 * Its identity tags the page in the full page cache when it is used through the Hyvä view model registry,
 * the storeinfo.open-status.script block does the same on every page.
 */
class StoreInfoOpenStatus implements ArgumentInterface, IdentityInterface
{
    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    private ModuleConfig $moduleConfig;

    private OpenStatusPayload $payload;

    public function __construct(ModuleConfig $moduleConfig, OpenStatusPayload $payload)
    {
        $this->moduleConfig = $moduleConfig;
        $this->payload = $payload;
    }

    public function enabled(): bool
    {
        return (bool) $this->moduleConfig->getStoreInfoOpenStatus('enabled');
    }

    /**
     * Returns JSON that is safe to print inside a script element.
     */
    public function getPayloadJson(): string
    {
        return json_encode($this->payload->build(), self::JSON_FLAGS);
    }

    public function getIdentities(): array
    {
        return [OpenStatusCacheIdentity::CACHE_TAG];
    }
}
