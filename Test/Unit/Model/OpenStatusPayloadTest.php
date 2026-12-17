<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Test\Unit\Model;

use Magento\Framework\App\State;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Siteation\StoreInfo\Config\Config as ModuleConfig;
use Siteation\StoreInfo\Model\HoursParser;
use Siteation\StoreInfo\Model\OpenStatusPayload;
use Siteation\StoreInfo\ViewModel\StoreInfoHours;

class OpenStatusPayloadTest extends TestCase
{
    private StoreInfoHours&MockObject $storeInfoHours;

    private LoggerInterface&MockObject $logger;

    private array $openStatusConfig = [
        'closing_soon_minutes' => '30',
        'countdown_minutes' => '60',
        'lookahead_days' => '14',
        'time_format' => 'be',
    ];

    protected function setUp(): void
    {
        $this->storeInfoHours = $this->createMock(StoreInfoHours::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testItMapsDaysToJsWeekdaysAndMergesRows(): void
    {
        $this->storeInfoHours->method('getHourExceptions')->willReturn([]);
        $this->storeInfoHours->method('getOpeningHours')->willReturn([
            ['day' => 'Mo', 'hours' => '9:00 - 12:00'],
            ['day' => 'Mo', 'hours' => '13:30 - 18:00'],
            ['day' => 'Sa', 'hours' => '9u-18u'],
            ['day' => 'Su', 'hours' => 'Closed'],
            ['day' => 'xx', 'hours' => '9-18'],
        ]);

        $week = $this->createPayload()->build()['week'];

        self::assertSame([], $week[0]);
        self::assertSame([[540, 720], [810, 1080]], $week[1]);
        self::assertSame([], $week[2], 'A day missing from the list counts as closed');
        self::assertSame([[540, 1080]], $week[6]);
    }

    public function testItTreatsUnreadableHoursAsClosedAndLogs(): void
    {
        $this->storeInfoHours->method('getHourExceptions')->willReturn([]);
        $this->storeInfoHours->method('getOpeningHours')->willReturn([['day' => 'Tu', 'hours' => 'by appointment']]);

        $this->logger->expects(self::once())->method('warning');

        self::assertSame([], $this->createPayload()->build()['week'][2]);
    }

    public function testItKeepsOnlyValidUpcomingExceptions(): void
    {
        $this->storeInfoHours->method('getOpeningHours')->willReturn([]);
        $this->storeInfoHours->method('getHourExceptions')->willReturn([
            ['date' => '2026-12-19', 'hours' => '', 'label' => 'Yesterday'],
            ['date' => '2026-12-26', 'hours' => '10-16', 'label' => ''],
            ['date' => '2026-12-25', 'hours' => 'Closed', 'label' => 'Christmas'],
            ['date' => '2026-12-20', 'hours' => '', 'label' => 'Today'],
            ['date' => '25/12/2026', 'hours' => '', 'label' => 'Wrong format'],
        ]);

        $exceptions = (array) $this->createPayload()->build()['exceptions'];

        self::assertSame(['2026-12-20', '2026-12-25', '2026-12-26'], array_keys($exceptions));
        self::assertSame(['ranges' => [], 'label' => 'Christmas'], $exceptions['2026-12-25']);
        self::assertSame(['ranges' => [[600, 960]], 'label' => ''], $exceptions['2026-12-26']);
    }

    public function testItUsesSentenceOverridesAndStoreSettings(): void
    {
        $this->storeInfoHours->method('getOpeningHours')->willReturn([]);
        $this->storeInfoHours->method('getHourExceptions')->willReturn([]);
        $this->openStatusConfig['phrase_open'] = 'Now open, until %1';
        $this->openStatusConfig['lookahead_days'] = '90';

        $payload = $this->createPayload()->build();

        self::assertSame('Now open, until %1', $payload['phrases']['open']);
        self::assertSame('Closed, opens today at %1', $payload['phrases']['opens_today']);
        self::assertSame('Europe/Amsterdam', $payload['timezone']);
        self::assertSame('nl-NL', $payload['locale']);
        self::assertSame(30, $payload['closingSoon']);
        self::assertSame(60, $payload['lookahead']);
        self::assertSame('be', $payload['timeFormat']);
        self::assertFalse($payload['debug']);
    }

    public function testItFallsBackTo24HourTime(): void
    {
        $this->storeInfoHours->method('getOpeningHours')->willReturn([]);
        $this->storeInfoHours->method('getHourExceptions')->willReturn([]);
        $this->openStatusConfig['time_format'] = 'unknown';

        self::assertSame('24h', $this->createPayload()->build()['timeFormat']);
    }

    private function createPayload(): OpenStatusPayload
    {
        $moduleConfig = $this->createMock(ModuleConfig::class);
        $moduleConfig->method('getStoreInfoOpenStatus')->willReturnCallback(
            fn(string $attribute) => $this->openStatusConfig[$attribute] ?? null
        );

        $timezone = $this->createMock(TimezoneInterface::class);
        $timezone->method('getConfigTimezone')->willReturn('Europe/Amsterdam');
        $timezone->method('date')->willReturn(new \DateTime('2026-12-20 10:00:00'));

        $localeResolver = $this->createMock(ResolverInterface::class);
        $localeResolver->method('getLocale')->willReturn('nl_NL');

        $appState = $this->createMock(State::class);
        $appState->method('getMode')->willReturn(State::MODE_PRODUCTION);

        return new OpenStatusPayload(
            $moduleConfig,
            $this->storeInfoHours,
            new HoursParser(),
            $timezone,
            $localeResolver,
            $appState,
            $this->logger
        );
    }
}
