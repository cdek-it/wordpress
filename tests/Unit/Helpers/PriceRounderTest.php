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
            // сумма меньше шага не округляется: платная доставка не должна становиться бесплатной
            'down below step keeps cost'          => [30.0, 'down', '100', 30.0],
            'down below step keeps kopecks'       => [30.56, 'down', '100', 30.56],
            'down just below step keeps cost'     => [99.99, 'down', '100', 99.99],
            'down equal to step stays'            => [100.0, 'down', '100', 100.0],
            'down just above step'                => [100.01, 'down', '100', 100.0],
            'down below 1 with step 1 keeps cost' => [0.56, 'down', '1', 0.56],
            'down noise below step is the step'   => [99.99999999999999, 'down', '100', 100.0],
            'down zero stays zero'                => [0.0, 'down', '100', 0.0],

            // регрессия: float-погрешность после процентной наценки давала +1
            'up 700 x 110% is 770, not 771'       => [700 * (110 / 100), 'up', '1', 770.0],
            'up 50 x 110% is 55, not 56'          => [50 * (110 / 100), 'up', '1', 55.0],
            'up 25 x 112% is 28, not 29'          => [25 * (112 / 100), 'up', '1', 28.0],
            'down 700 x 110% is 770'              => [700 * (110 / 100), 'down', '1', 770.0],
            'up step 10 after markup noise'       => [700 * (110 / 100), 'up', '10', 770.0],

            // режим применяется к точной сумме, а не к округлённой до копеек
            'down 222.22 x 90% step 100 is 100'   => [222.22 * (90 / 100), 'down', '100', 100.0],
            'up 100.01 x 10% is 11'               => [100.01 * (10 / 100), 'up', '1', 11.0],
            'down just below multiple, step 1'    => [199.998, 'down', '1', 199.0],
            'down just above multiple, step 1'    => [200.002, 'down', '1', 200.0],
            'up just below multiple, step 1'      => [199.998, 'up', '1', 200.0],
            'up just above multiple, step 1'      => [200.002, 'up', '1', 201.0],
            'down just below multiple, step 100'  => [199.998, 'down', '100', 100.0],
            'down just above multiple, step 100'  => [200.002, 'down', '100', 200.0],
            'up just below multiple, step 100'    => [199.998, 'up', '100', 200.0],
            'up just above multiple, step 100'    => [200.002, 'up', '100', 300.0],
            'down smallest real difference'       => [199.999999, 'down', '100', 100.0],
            'up smallest real difference'         => [200.000001, 'up', '100', 300.0],

            // погрешность float у кратной суммы снимается в обе стороны
            'down noise below multiple'           => [199.99999999999997, 'down', '100', 200.0],
            'up noise above multiple'             => [200.00000000000003, 'up', '100', 200.0],

            // невалидные настройки откатываются к дефолту up/1
            'unknown mode falls back to up'       => [1234.56, 'math', '1', 1235.0],
            'null mode and step fall back to up/1' => [1234.56, null, null, 1235.0],
            'unknown step falls back to 1'        => [1234.56, 'up', '7', 1235.0],
            'unknown step with down'              => [1234.56, 'down', '1000', 1234.0],

            'zero cost'                           => [0.0, 'up', '100', 0.0],
        ];
    }
}
