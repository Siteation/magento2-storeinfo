<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use Siteation\StoreInfo\Model\OpenStatusCacheIdentity;
use Siteation\StoreInfo\Observer\CleanOpenStatusCache;

class CleanOpenStatusCacheTest extends TestCase
{
    /**
     * @dataProvider changedPaths
     */
    public function testItPurgesOnlyWhenAStatusSettingChanged(array $paths, bool $expectPurge): void
    {
        $eventManager = $this->createMock(ManagerInterface::class);
        $eventManager->expects($expectPurge ? self::once() : self::never())
            ->method('dispatch')
            ->with(
                'clean_cache_by_tags',
                self::callback(
                    fn(array $data): bool => $data['object'] instanceof OpenStatusCacheIdentity
                        && $data['object']->getIdentities() === [OpenStatusCacheIdentity::CACHE_TAG]
                )
            );

        $observer = new Observer(['event' => new Event(['changed_paths' => $paths])]);
        (new CleanOpenStatusCache($eventManager))->execute($observer);
    }

    public static function changedPaths(): array
    {
        return [
            'daily hours' => [['siteation_storeinfo/opening_hours/daily_hours'], true],
            'exceptions' => [['siteation_storeinfo/opening_hours/exceptions'], true],
            'status setting' => [['siteation_storeinfo/open_status/phrase_open'], true],
            'several at once' => [['general/locale/timezone', 'general/locale/code'], true],
            'general fallback hours' => [['general/store_information/hours'], true],
            'socials only' => [['siteation_storeinfo/socials/facebook'], false],
            'store phone only' => [['general/store_information/phone'], false],
            'nothing' => [[], false],
        ];
    }
}
