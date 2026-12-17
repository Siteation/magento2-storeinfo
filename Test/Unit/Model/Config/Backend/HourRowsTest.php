<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Test\Unit\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Siteation\StoreInfo\Model\Config\Backend\AbstractHourRows;
use Siteation\StoreInfo\Model\Config\Backend\DailyHours;
use Siteation\StoreInfo\Model\Config\Backend\HourExceptions;
use Siteation\StoreInfo\Model\HoursParser;

class HourRowsTest extends TestCase
{
    public function testExceptionsAcceptValidRows(): void
    {
        $model = $this->createModel(HourExceptions::class, [
            '__empty' => '',
            '_1' => ['date' => '2026-12-25', 'hours' => '', 'label' => 'Christmas'],
            '_2' => ['date' => '2026-12-31', 'hours' => '9:00-16:00', 'label' => ''],
        ]);

        $model->beforeSave();

        self::assertIsString($model->getValue());
    }

    /**
     * @dataProvider invalidExceptions
     */
    public function testExceptionsRefuseInvalidRows(array $row, string $messagePart): void
    {
        $model = $this->createModel(HourExceptions::class, ['_1' => $row]);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage($messagePart);

        $model->beforeSave();
    }

    public static function invalidExceptions(): array
    {
        return [
            'day first date' => [['date' => '25/12/2026', 'hours' => ''], 'not a valid date'],
            'impossible date' => [['date' => '2026-02-30', 'hours' => ''], 'not a valid date'],
            'unreadable hours' => [['date' => '2026-12-24', 'hours' => 'until noon'], 'not valid opening hours'],
        ];
    }

    public function testDailyHoursAllowBlankButRefuseTyposWhenOpenStatusIsEnabled(): void
    {
        $enabled = ['open_status' => ['fields' => ['enabled' => ['value' => '1']]]];
        $this->createModel(DailyHours::class, ['_1' => ['day' => 'Mo', 'hours' => '']], $enabled)->beforeSave();

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('"from 9:00" is not valid opening hours');

        $this->createModel(DailyHours::class, ['_1' => ['day' => 'Mo', 'hours' => 'from 9:00']], $enabled)
            ->beforeSave();
    }

    public function testDailyHoursKeepFreeTextWhenOpenStatusIsDisabled(): void
    {
        $disabled = ['open_status' => ['fields' => ['enabled' => ['value' => '0']]]];
        $model = $this->createModel(DailyHours::class, ['_1' => ['day' => 'Mo', 'hours' => 'by appointment']], $disabled);

        $model->beforeSave();

        self::assertIsString($model->getValue());
    }

    public function testDailyHoursUseTheStoredSettingWhenNotPosted(): void
    {
        $model = $this->createModel(DailyHours::class, ['_1' => ['day' => 'Mo', 'hours' => 'by appointment']], [], true);

        $this->expectException(LocalizedException::class);

        $model->beforeSave();
    }

    private function createModel(
        string $class,
        array $value,
        array $groups = [],
        bool $storedEnabled = false
    ): AbstractHourRows {
        $context = $this->createMock(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createMock(ManagerInterface::class));

        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturn($storedEnabled);

        $model = new $class(
            $context,
            $this->createMock(Registry::class),
            $config,
            $this->createMock(TypeListInterface::class),
            new HoursParser(),
            null,
            null,
            ['groups' => $groups],
            new Json()
        );
        $model->setValue($value);

        return $model;
    }
}
