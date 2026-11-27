<?php

declare(strict_types=1);

namespace Cdek\Tests\Unit\Helpers;

use Cdek\Helpers\PriceRounder;
use Cdek\Tests\TestCase;

final class PriceRounderTest extends TestCase
{
    /**
     * @dataProvider roundingProvider
     * @param  mixed  $mode
     * @param  mixed  $step
     */
    public function testRound(float $cost, $mode, $step, float $expected): void
    {
        self::assertSame($expected, PriceRounder::round($cost, $mode, $step));
    }

    public static function roundingProvider(): array
    {
        return [
            // none — копейки сохраняются, шаг игнорируется
            'none keeps kopecks'                  => [1234.56, 'none', '1', 1234.56],
            'none ignores step'                   => [1234.56, 'none', '100', 1234.56],
            'none trims to 2 decimals'            => [1234.567, 'none', '1', 1234.57],
            'none removes float noise'            => [770.0000000000001, 'none', '1', 770.0],

            // up
            'up step 1'                           => [1234.56, 'up', '1', 1235.0],
            'up step 10'                          => [1234.56, 'up', '10', 1240.0],
            'up step 20'                          => [1234.56, 'up', '20', 1240.0],
            'up step 50'                          => [1234.56, 'up', '50', 1250.0],
            'up step 100'                         => [1234.56, 'up', '100', 1300.0],
            'up exact multiple stays'             => [1250.0, 'up', '50', 1250.0],
            'up integer step 1 stays'             => [300.0, 'up', '1', 300.0],

            // down
            'down step 1'                         => [1234.56, 'down', '1', 1234.0],
            'down step 10'                        => [1234.56, 'down', '10', 1230.0],
            'down step 20'                        => [1234.56, 'down', '20', 1220.0],
            'down step 50'                        => [1234.56, 'down', '50', 1200.0],
            'down step 100'                       => [1234.56, 'down', '100', 1200.0],
            'down exact multiple stays'           => [1200.0, 'down', '100', 1200.0],
            // особенность: крупный шаг вниз может обнулить доставку
            'down below step gives zero'          => [30.0, 'down', '100', 0.0],

            // регрессия: float-погрешность после процентной наценки давала +1
            'up 700 x 110% is 770, not 771'       => [700 * (110 / 100), 'up', '1', 770.0],
            'up 50 x 110% is 55, not 56'          => [50 * (110 / 100), 'up', '1', 55.0],
            'up 25 x 112% is 28, not 29'          => [25 * (112 / 100), 'up', '1', 28.0],
            'down 700 x 110% is 770'              => [700 * (110 / 100), 'down', '1', 770.0],
            'up step 10 after markup noise'       => [700 * (110 / 100), 'up', '10', 770.0],

            // невалидные настройки откатываются к дефолту up/1
            'unknown mode falls back to up'       => [1234.56, 'math', '1', 1235.0],
            'null mode and step fall back to up/1' => [1234.56, null, null, 1235.0],
            'unknown step falls back to 1'        => [1234.56, 'up', '7', 1235.0],
            'unknown step with down'              => [1234.56, 'down', '1000', 1234.0],

            'zero cost'                           => [0.0, 'up', '100', 0.0],
        ];
    }
}
