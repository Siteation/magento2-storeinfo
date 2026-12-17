<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Test\Unit\Model;

use Siteation\StoreInfo\Model\HoursParser;
use PHPUnit\Framework\TestCase;

class HoursParserTest extends TestCase
{
    private HoursParser $parser;

    protected function setUp(): void
    {
        $this->parser = new HoursParser();
    }

    /**
     * @dataProvider validNotations
     */
    public function testItParsesCommonNotations(string $value, array $expected): void
    {
        self::assertSame($expected, $this->parser->parse($value));
    }

    public static function validNotations(): array
    {
        return [
            'plain hours' => ['9-18', [[540, 1080]]],
            'colon' => ['09:00-18:00', [[540, 1080]]],
            'dot' => ['9.00 - 18.00', [[540, 1080]]],
            'belgian with spaces' => ['9u00 - 18u', [[540, 1080]]],
            'belgian minutes' => ['9u30-17u45', [[570, 1065]]],
            'h notation' => ['09h00-18h00', [[540, 1080]]],
            'uur suffix' => ['9 tot 18uur', [[540, 1080]]],
            'en dash' => ['9:00–18:00', [[540, 1080]]],
            'midday break comma' => ['09:00-12:00, 13:30-18:00', [[540, 720], [810, 1080]]],
            'midday break en' => ['9u-12u en 13u30-18u', [[540, 720], [810, 1080]]],
            'unsorted ranges' => ['13:30-18:00; 9:00-12:00', [[540, 720], [810, 1080]]],
            'whole day' => ['0-24', [[0, 1440]]],
        ];
    }

    /**
     * @dataProvider closedNotations
     */
    public function testItTreatsClosedKeywordsAsClosed(string $value): void
    {
        self::assertSame([], $this->parser->parse($value));
    }

    public static function closedNotations(): array
    {
        return [[''], ['  '], ['Gesloten'], ['closed'], ['Geschlossen'], ['Fermé'], ['-']];
    }

    /**
     * @dataProvider invalidNotations
     */
    public function testItRejectsUnreadableHours(string $value): void
    {
        self::assertNull($this->parser->parse($value));
    }

    public static function invalidNotations(): array
    {
        return [
            'end before start' => ['18-9'],
            'hour too high' => ['9-25'],
            'minutes too high' => ['9:75-18:00'],
            'past midnight' => ['24:30-25:00'],
            'overlap' => ['9-13, 12-18'],
            'free text' => ['op afspraak'],
            'single time' => ['9:00'],
            'one bad range' => ['9-12, later'],
        ];
    }

    public function testItMergesRowsOfTheSameDay(): void
    {
        self::assertSame(
            [[540, 720], [810, 1080]],
            $this->parser->merge([[810, 1080]], [[540, 720]])
        );
        self::assertSame([[540, 1080]], $this->parser->merge([[540, 780]], [[720, 1080]]));
        self::assertSame([], $this->parser->merge([], []));
    }
}
