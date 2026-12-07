<?php
declare(strict_types=1);

namespace {

    defined('ABSPATH') or exit;
}


namespace Cdek\Enums {

    final class PriceRounding
    {
        public const MODE_NONE = 'none';
        public const MODE_UP = 'up';
        public const MODE_DOWN = 'down';

        public const DEFAULT_MODE = self::MODE_UP;
        public const DEFAULT_STEP = 1;

        private const STEPS = [1, 10, 20, 50, 100];

        /**
         * @return array<string, string>
         */
        public static function getModes(): array
        {
            return [
                self::MODE_NONE => esc_html__('Do not round', 'cdekdelivery'),
                self::MODE_UP   => esc_html__('Round up', 'cdekdelivery'),
                self::MODE_DOWN => esc_html__('Round down', 'cdekdelivery'),
            ];
        }

        /**
         * @return array<int, string>
         */
        public static function getSteps(): array
        {
            return array_combine(self::STEPS, array_map('strval', self::STEPS));
        }

        /**
         * @param  mixed  $mode
         */
        public static function normalizeMode($mode): string
        {
            return in_array($mode, [self::MODE_NONE, self::MODE_UP, self::MODE_DOWN], true)
                ? $mode : self::DEFAULT_MODE;
        }

        /**
         * @param  mixed  $step
         */
        public static function normalizeStep($step): int
        {
            if (!is_numeric($step) || (int)$step != $step) {
                return self::DEFAULT_STEP;
            }

            return in_array((int)$step, self::STEPS, true) ? (int)$step : self::DEFAULT_STEP;
        }
    }
}
