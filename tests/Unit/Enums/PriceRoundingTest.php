<?php

declare(strict_types=1);

namespace Cdek\Tests\Unit\Enums;

use Brain\Monkey\Functions;
use Cdek\Enums\PriceRounding;
use Cdek\Tests\TestCase;

final class PriceRoundingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Functions\when('esc_html__')->returnArg();
    }

    public function testGetModesReturnsAllModesInOrder(): void
    {
        self::assertSame(
            [PriceRounding::MODE_NONE, PriceRounding::MODE_UP, PriceRounding::MODE_DOWN],
            array_keys(PriceRounding::getModes()),
        );
    }

    public function testGetStepsUsesValueAsKeyAndLabel(): void
    {
        self::assertSame(
            [1 => '1', 10 => '10', 20 => '20', 50 => '50', 100 => '100'],
            PriceRounding::getSteps(),
        );
    }

    public function testDefaultsKeepLegacyCeilToInteger(): void
    {
        self::assertSame(PriceRounding::MODE_UP, PriceRounding::DEFAULT_MODE);
        self::assertSame(1, PriceRounding::DEFAULT_STEP);
    }

    /**
     * @dataProvider modeProvider
     * @param  mixed  $mode
     */
    public function testNormalizeMode($mode, string $expected): void
    {
        self::assertSame($expected, PriceRounding::normalizeMode($mode));
    }

    public static function modeProvider(): array
    {
        return [
            'none'             => ['none', PriceRounding::MODE_NONE],
            'up'               => ['up', PriceRounding::MODE_UP],
            'down'             => ['down', PriceRounding::MODE_DOWN],
            'unknown string'   => ['math', PriceRounding::DEFAULT_MODE],
            'wrong case'       => ['UP', PriceRounding::DEFAULT_MODE],
            'empty string'     => ['', PriceRounding::DEFAULT_MODE],
            'null (not saved)' => [null, PriceRounding::DEFAULT_MODE],
            'bool from __get'  => [true, PriceRounding::DEFAULT_MODE],
        ];
    }

    /**
     * @dataProvider stepProvider
     * @param  mixed  $step
     */
    public function testNormalizeStep($step, int $expected): void
    {
        self::assertSame($expected, PriceRounding::normalizeStep($step));
    }

    public static function stepProvider(): array
    {
        return [
            'int 1'               => [1, 1],
            'string 10 (option)'  => ['10', 10],
            'string 20'           => ['20', 20],
            'int 50'              => [50, 50],
            'string 100'          => ['100', 100],
            'not allowed 7'       => ['7', PriceRounding::DEFAULT_STEP],
            'not allowed 1000'    => [1000, PriceRounding::DEFAULT_STEP],
            'fractional 10.5'     => ['10.5', PriceRounding::DEFAULT_STEP],
            'zero'                => ['0', PriceRounding::DEFAULT_STEP],
            'negative'            => ['-10', PriceRounding::DEFAULT_STEP],
            'non-numeric'         => ['abc', PriceRounding::DEFAULT_STEP],
            'empty string'        => ['', PriceRounding::DEFAULT_STEP],
            'null (not saved)'    => [null, PriceRounding::DEFAULT_STEP],
        ];
    }
}
