<?php

declare(strict_types=1);

namespace {

    defined('ABSPATH') or exit;
}

namespace Cdek\Helpers {

    use Cdek\Enums\PriceRounding;

    class PriceRounder
    {
        private const PRECISION = 2;
        private const NOISE_PRECISION = 6;

        /**
         * @param  mixed  $mode  значение настройки delivery_price_rounding
         * @param  mixed  $step  значение настройки delivery_price_rounding_step
         */
        final public static function round(float $cost, $mode, $step): float
        {
            $mode = PriceRounding::normalizeMode($mode);

            if ($mode === PriceRounding::MODE_NONE) {
                return round($cost, self::PRECISION);
            }

            $step  = PriceRounding::normalizeStep($step);
            $units = round($cost, self::NOISE_PRECISION) / $step;

            return ($mode === PriceRounding::MODE_DOWN ? floor($units) : ceil($units)) * $step;
        }
    }
}
