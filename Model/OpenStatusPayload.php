<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Model;

use Magento\Framework\App\State;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;
use Siteation\StoreInfo\Config\Config as ModuleConfig;
use Siteation\StoreInfo\Model\Config\Source\TimeFormat;
use Siteation\StoreInfo\ViewModel\StoreInfoHours;

/**
 * Builds the data the browser needs to compute the open status: weekly ranges, upcoming exceptions,
 * settings and sentences. It holds no "now", pages are cached so the browser decides what time it is.
 */
class OpenStatusPayload
{
    /**
     * Sentence keys and their default (translatable) sentence. The *_one variants are used for exactly one minute.
     */
    public const PHRASES = [
        'open' => 'Open today until %1',
        'closes_in' => 'Closes in %1 minutes, at %2',
        'closes_in_one' => 'Closes in 1 minute, at %2',
        'opens_today' => 'Closed, opens today at %1',
        'opens_in' => 'Opens in %1 minutes',
        'opens_in_one' => 'Opens in 1 minute',
        'opens_tomorrow' => 'Closed, opens tomorrow at %1',
        'opens_on' => 'Closed, opens %2 at %1',
        'closed_exception' => 'Closed today, opens %2 at %1',
    ];

    /** Day codes of the daily hours to JS Date.getDay() */
    private const DAY_MAP = ['Su' => 0, 'Mo' => 1, 'Tu' => 2, 'We' => 3, 'Th' => 4, 'Fr' => 5, 'Sa' => 6];

    private ModuleConfig $moduleConfig;

    private StoreInfoHours $storeInfoHours;

    private HoursParser $hoursParser;

    private TimezoneInterface $timezone;

    private ResolverInterface $localeResolver;

    private State $appState;

    private LoggerInterface $logger;

    public function __construct(
        ModuleConfig $moduleConfig,
        StoreInfoHours $storeInfoHours,
        HoursParser $hoursParser,
        TimezoneInterface $timezone,
        ResolverInterface $localeResolver,
        State $appState,
        LoggerInterface $logger
    ) {
        $this->moduleConfig = $moduleConfig;
        $this->storeInfoHours = $storeInfoHours;
        $this->hoursParser = $hoursParser;
        $this->timezone = $timezone;
        $this->localeResolver = $localeResolver;
        $this->appState = $appState;
        $this->logger = $logger;
    }

    public function build(): array
    {
        return [
            'timezone' => (string) $this->timezone->getConfigTimezone(ScopeInterface::SCOPE_STORE),
            'locale' => str_replace('_', '-', (string) $this->localeResolver->getLocale()),
            'week' => $this->getWeek(),
            'exceptions' => (object) $this->getExceptions(),
            'closingSoon' => $this->getMinutes('closing_soon_minutes'),
            'countdown' => $this->getMinutes('countdown_minutes'),
            'lookahead' => max(1, min(60, $this->getMinutes('lookahead_days'))),
            'timeFormat' => $this->getTimeFormat(),
            'phrases' => $this->getPhrases(),
            'debug' => $this->appState->getMode() === State::MODE_DEVELOPER,
        ];
    }

    /**
     * Returns the ranges per day of the week, index 0 is Sunday.
     */
    private function getWeek(): array
    {
        $week = array_fill(0, 7, []);

        // getOpeningHours() already falls back to the general store hours for blank rows
        foreach ($this->storeInfoHours->getOpeningHours() as $row) {
            $day = self::DAY_MAP[(string) ($row['day'] ?? '')] ?? null;
            if ($day === null) {
                continue;
            }

            $hours = (string) ($row['hours'] ?? '');
            $ranges = $this->hoursParser->parse($hours);
            if ($ranges === null) {
                $this->logger->warning('StoreInfo: opening hours not readable, day treated as closed', [
                    'day' => $row['day'],
                    'hours' => $hours,
                ]);
                continue;
            }

            $week[$day] = $this->hoursParser->merge($week[$day], $ranges);
        }

        return $week;
    }

    /**
     * Only today and later, the payload stays small and past dates are irrelevant.
     */
    private function getExceptions(): array
    {
        $today = $this->timezone->date()->format('Y-m-d');
        $exceptions = [];

        foreach ($this->storeInfoHours->getHourExceptions() as $row) {
            $date = trim((string) ($row['date'] ?? ''));
            $label = trim((string) ($row['label'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $today) {
                continue;
            }

            $hours = (string) ($row['hours'] ?? '');
            $ranges = $this->hoursParser->parse($hours);
            if ($ranges === null) {
                $this->logger->warning('StoreInfo: opening hours exception not readable, date skipped', [
                    'date' => $date,
                    'hours' => $hours,
                ]);
                continue;
            }

            $exceptions[$date] = [
                'ranges' => $this->hoursParser->merge($exceptions[$date]['ranges'] ?? [], $ranges),
                'label' => $label !== '' ? $label : ($exceptions[$date]['label'] ?? ''),
            ];
        }

        ksort($exceptions);

        return $exceptions;
    }

    private function getPhrases(): array
    {
        $phrases = [];
        foreach (self::PHRASES as $key => $default) {
            $override = trim((string) $this->moduleConfig->getStoreInfoOpenStatus('phrase_' . $key));
            $phrases[$key] = $override !== '' ? $override : (string) __($default);
        }

        return $phrases;
    }

    private function getMinutes(string $attribute): int
    {
        return max(0, (int) $this->moduleConfig->getStoreInfoOpenStatus($attribute));
    }

    private function getTimeFormat(): string
    {
        $format = (string) $this->moduleConfig->getStoreInfoOpenStatus('time_format');

        return $format === TimeFormat::FORMAT_BELGIAN ? TimeFormat::FORMAT_BELGIAN : TimeFormat::FORMAT_24H;
    }
}
