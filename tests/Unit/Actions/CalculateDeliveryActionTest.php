<?php

declare(strict_types=1);

namespace Cdek\Tests\Unit\Actions;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Cdek\Actions\CalculateDeliveryAction;
use Cdek\CdekApi;
use Cdek\MetaKeys;
use Cdek\Model\Tariff;
use Cdek\ShippingMethod;
use Cdek\Tests\TestCase;
use Mockery;
use Mockery\MockInterface;
use ReflectionMethod;
use ReflectionProperty;

final class CalculateDeliveryActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Functions\when('esc_html__')->returnArg();
        Functions\when('wc_get_logger')->justReturn(null);
        Functions\when('absint')->alias(static fn($value = 0) => abs((int)$value));
        Functions\when('get_option')->alias(static function (string $key) {
            return [
                'woocommerce_dimension_unit' => 'cm',
                'woocommerce_weight_unit'    => 'kg',
            ][$key] ?? false;
        });
    }

    /**
     * @return mixed
     */
    private function invokePrivate(object $object, string $method, array $args = [])
    {
        $reflection = new ReflectionMethod($object, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs($object, $args);
    }

    /**
     * @param  mixed  $value
     */
    private function setPrivateProperty(object $object, string $property, $value): void
    {
        $reflection = new ReflectionProperty($object, $property);
        $reflection->setAccessible(true);
        $reflection->setValue($object, $value);
    }

    /**
     * `getPackagesData()` читает `$this->method` напрямую, а через `WeightConverter`
     * ещё раз вызывает *статический* `ShippingMethod::factory()` - оба пути должны
     * возвращать один и тот же настроенный мок, поэтому `factory()` замокан на $self.
     *
     * @return array{0: CalculateDeliveryAction, 1: MockInterface}
     */
    private function buildActionForPackages(string $volumeRatio = '1'): array
    {
        $shippingMethod = Mockery::mock('alias:' . ShippingMethod::class);
        $shippingMethod->shouldReceive('factory')->andReturn($shippingMethod);
        $shippingMethod->product_package_default_toggle = false;
        $shippingMethod->product_weight_default          = '0';
        $shippingMethod->shouldReceive('get_option')
                        ->with('product_package_volume_ratio')
                        ->andReturn($volumeRatio);

        $action = new CalculateDeliveryAction();
        $this->setPrivateProperty($action, 'method', $shippingMethod);

        return [$action, $shippingMethod];
    }

    private function stubDefaultDimensions(MockInterface $shippingMethod, int $length, int $width, int $height): void
    {
        $shippingMethod->shouldReceive('get_option')->with('product_length_default')->andReturn((string)$length);
        $shippingMethod->shouldReceive('get_option')->with('product_width_default')->andReturn((string)$width);
        $shippingMethod->shouldReceive('get_option')->with('product_height_default')->andReturn((string)$height);
    }

    private function mockProduct(string $weight, string $length, string $width, string $height): MockInterface
    {
        $product = Mockery::mock();
        $product->shouldReceive('get_weight')->andReturn($weight);
        $product->shouldReceive('get_length')->andReturn($length);
        $product->shouldReceive('get_width')->andReturn($width);
        $product->shouldReceive('get_height')->andReturn($height);

        return $product;
    }

    public function testGetPackagesDataConvertsMillimeterDimensionsToCentimeters(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        Functions\when('get_option')->alias(static function (string $key) {
            return [
                'woocommerce_dimension_unit' => 'mm',
                'woocommerce_weight_unit'    => 'kg',
            ][$key] ?? false;
        });

        $contents = [
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1.5', '1000', '500', '300'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // мм/10 => [100, 50, 30], сортировка по возрастанию => length=30, width=100
        // k=1 (по умолчанию) - старый алгоритм: height берётся по рангу (средняя грань) = 50
        self::assertSame(30, $packages['length']);
        self::assertSame(100, $packages['width']);
        self::assertSame(50, $packages['height']);
        self::assertSame(1500, $packages['weight']);
    }

    public function testGetPackagesDataMultipliesSmallestDimensionByQuantity(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        $contents = [
            [
                'quantity' => 3,
                'data'     => $this->mockProduct('2', '10', '20', '5'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // по возрастанию [5, 10, 20]; наименьшее (5) * qty(3) = 15 => пересортировка [10, 15, 20]
        // k=1 (по умолчанию) - старый алгоритм: height берётся по рангу (средняя грань) = 15
        self::assertSame(10, $packages['length']);
        self::assertSame(20, $packages['width']);
        self::assertSame(15, $packages['height']);
        self::assertSame(6000, $packages['weight']);
    }

    /**
     * WooCommerce Store API (`WC_Cart::set_quantity()`) передаёт quantity как float (например 5.0),
     * `applyQuantityToLineDimensions()` типизирован под `int $quantity`
     * при `declare(strict_types=1)` - без явного приведения это падает с TypeError.
     */
    public function testGetPackagesDataAcceptsFloatQuantityFromStoreApi(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        $contents = [
            [
                'quantity' => 3.0,
                'data'     => $this->mockProduct('2', '10', '20', '5'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // тот же сценарий, что и с int quantity=3: [5,10,20] * qty(3) по наименьшей грани => [10,15,20]
        self::assertSame(10, $packages['length']);
        self::assertSame(20, $packages['width']);
        self::assertSame(15, $packages['height']);
        self::assertSame(6000, $packages['weight']);
    }

    /**
     * Дробное quantity (например, из импорта внешних заказов) усекается до int только для
     * габаритных расчётов (типизированы под int при strict_types=1) - вес считается по исходному
     * дробному значению, как и до рефакторинга.
     */
    public function testGetPackagesDataKeepsFractionalQuantityForWeightButTruncatesForDimensions(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        $contents = [
            [
                'quantity' => 2.5,
                'data'     => $this->mockProduct('2', '10', '20', '5'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // Габариты: [5,10,20] * qty(int(2.5)=2) по наименьшей грани => [10,10,20]
        self::assertSame(10, $packages['length']);
        self::assertSame(20, $packages['width']);
        self::assertSame(10, $packages['height']);
        // Вес: 2.5 (не усечённое) * 2кг = 5кг = 5000г, а не 2 (усечённое) * 2кг = 4000г
        self::assertSame(5000, $packages['weight']);
    }

    public function testGetPackagesDataPicksMaximumLengthAndWidthAcrossProductsPerAxis(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        $contents = [
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '6', '4', '2'),
            ],
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('2', '1', '10', '3'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // товар A отсортирован [2,4,6] -> length=2 height=4 width=6
        // товар B отсортирован [1,3,10] -> length=1 height=3 width=10
        // k=1 (по умолчанию) - старый алгоритм: каждая ось берётся по рангу (максимум) отдельно:
        // length=max(2,1)=2, width=max(6,10)=10, height=max(4,3)=4
        self::assertSame(2, $packages['length']);
        self::assertSame(10, $packages['width']);
        self::assertSame(4, $packages['height']);
        self::assertSame(3000, $packages['weight']);
    }

    public function testGetPackagesDataUsesLegacyRankedHeightByDefault(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        $contents = [
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '10', '10', '10'),
            ],
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '10', '10', '10'),
            ],
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '10', '10', '10'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // k=1 (по умолчанию) - старый алгоритм (максимум по рангу) даёт height=10, полностью
        // игнорируя объём 2-й и 3-й позиций - именно это занижало объёмный вес при 3+ позициях
        // в заказе и воспроизводит пример из ТЗ (0,9 кг вместо 1,07 кг суммарных).
        self::assertSame(10, $packages['length']);
        self::assertSame(10, $packages['width']);
        self::assertSame(10, $packages['height']);
    }

    public function testGetPackagesDataDerivesHeightFromTotalVolumeAcrossMultiplePositions(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages('1.1');
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        $contents = [
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '10', '10', '10'),
            ],
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '10', '10', '10'),
            ],
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '10', '10', '10'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // k>1 (1.1) - новый алгоритм: height = ceil(суммарный объём(3*1000=3000) / (length*width=100) * k(1.1)) = 33
        self::assertSame(10, $packages['length']);
        self::assertSame(10, $packages['width']);
        self::assertSame(33, $packages['height']);
    }

    public function testGetPackagesDataDoesNotLeakDefaultDimensionsWhenToggleDisabled(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 10, 10, 10);

        $contents = [
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('1', '4', '7', '15'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        self::assertSame(4, $packages['length']);
        self::assertSame(15, $packages['width']);
        self::assertSame(7, $packages['height']);
    }

    public function testGetPackagesDataForcesDefaultDimensionsWhenToggleEnabled(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $shippingMethod->product_package_default_toggle = true;
        $this->stubDefaultDimensions($shippingMethod, 15, 25, 35);

        $contents = [
            [
                'quantity' => 1,
                // крупные размеры товара, которые иначе доминировали бы в результате
                'data'     => $this->mockProduct('5', '100', '80', '60'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // Дефолты (15,25,35) сопоставляются с осями сырым способом (без переранжирования):
        // length=15, width=25, height=35 - как заданы в настройках, quantity=1 не меняет высоту.
        self::assertSame(15, $packages['length']);
        self::assertSame(25, $packages['width']);
        self::assertSame(35, $packages['height']);
    }

    public function testGetPackagesDataAppliesQuantityAndVolumeRatioToDefaultDimensionsWhenToggleEnabled(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages('1.3');
        $shippingMethod->product_package_default_toggle = true;
        $this->stubDefaultDimensions($shippingMethod, 10, 10, 10);

        $contents = [
            [
                'quantity' => 2,
                'data'     => $this->mockProduct('1', '1', '1', '1'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // Дефолты [10,10,10] сопоставляются с осями сырым способом; quantity(2) складывает
        // упаковки по высоте: height=10*2=20 => объём=10*10*20=2000.
        // k>1 (1.3) - волюметрический алгоритм: length=10, width=10;
        // height = ceil(2000 / (10*10) * k(1.3)) = 26
        self::assertSame(10, $packages['length']);
        self::assertSame(10, $packages['width']);
        self::assertSame(26, $packages['height']);
    }

    /**
     * @dataProvider invalidVolumeRatioProvider
     */
    public function testGetVolumeRatioFallsBackToOneOnInvalidOption(string $storedValue): void
    {
        [$action] = $this->buildActionForPackages($storedValue);

        // Пустая/нечисловая опция даёт (float)0.0 - вне диапазона [1, 1.15], поэтому вместо
        // случайного 0.0 должен вернуться безопасный дефолт 1.0 (старый алгоритм).
        self::assertSame(1.0, $this->invokePrivate($action, 'getVolumeRatio'));
    }

    public static function invalidVolumeRatioProvider(): array
    {
        return [
            'empty string'  => [''],
            'non-numeric'   => ['abc'],
        ];
    }

    public function testGetPackagesDataAppliesWeightFallbackWhenProductWeightIsEmpty(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $shippingMethod->product_weight_default = '2,5';
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        $contents = [
            [
                'quantity' => 2,
                'data'     => $this->mockProduct('', '10', '10', '10'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        // дефолтный вес 2.5кг (запятая конвертирована в точку) * qty 2 = 5кг -> 5000г
        self::assertSame(5000, $packages['weight']);
    }

    public function testGetPackagesDataConvertsWeightAccordingToConfiguredMeasurementUnit(): void
    {
        [$action, $shippingMethod] = $this->buildActionForPackages();
        $this->stubDefaultDimensions($shippingMethod, 1, 1, 1);

        Functions\when('get_option')->alias(static function (string $key) {
            return [
                'woocommerce_dimension_unit' => 'cm',
                'woocommerce_weight_unit'    => 'g',
            ][$key] ?? false;
        });

        $contents = [
            [
                'quantity' => 1,
                'data'     => $this->mockProduct('750', '10', '10', '10'),
            ],
        ];

        $packages = $this->invokePrivate($action, 'getPackagesData', [$contents]);

        self::assertSame(750, $packages['weight']);
    }

    /**
     * @return array{0: CalculateDeliveryAction, 1: MockInterface, 2: MockInterface}
     */
    private function buildActionWithMocks(?string $authError = null): array
    {
        $shippingMethod = Mockery::mock('alias:' . ShippingMethod::class);
        $shippingMethod->shouldReceive('factory')->andReturn($shippingMethod);
        $shippingMethod->city_code                          = '44';
        $shippingMethod->insurance                           = false;
        $shippingMethod->delivery_price_rules                = '';
        $shippingMethod->delivery_price_rounding             = 'up';
        $shippingMethod->delivery_price_rounding_step        = '1';
        $shippingMethod->tariff_list                         = ['139', '138', '748'];
        $shippingMethod->extra_day                            = '0';
        $shippingMethod->tariff_name                          = '';
        $shippingMethod->product_package_default_toggle      = false;
        $shippingMethod->product_weight_default               = '0';
        $shippingMethod->services_ban_attachment_inspection  = false;
        $shippingMethod->services_trying_on                   = false;
        $shippingMethod->services_part_deliv                  = false;
        $shippingMethod->shouldReceive('get_option')
            ->with(Mockery::pattern('/^product_.+_default$/'))
            ->andReturn('10');
        $shippingMethod->shouldReceive('get_option')
            ->with('product_package_volume_ratio')
            ->andReturn('1');

        $cdekApi = Mockery::mock('overload:' . CdekApi::class);
        $cdekApi->shouldReceive('authGetError')->andReturn($authError);

        $action = new CalculateDeliveryAction();

        return [$action, $cdekApi, $shippingMethod];
    }

    private function basePackage(array $overrides = []): array
    {
        return array_replace_recursive(
            [
                'destination'   => [
                    'postcode' => '101000',
                    'city'     => 'Moscow',
                    'country'  => 'RU',
                ],
                'contents_cost' => 1000,
                'contents'      => [],
            ],
            $overrides,
        );
    }

    private function tariffCode(
        int $code,
        int $periodMin = 1,
        int $periodMax = 1,
        int $deliverySum = 300,
        int $deliveryMode = 1
    ): array {
        return [
            'tariff_code'   => $code,
            'tariff_name'   => "Tariff $code",
            'period_min'    => $periodMin,
            'period_max'    => $periodMax,
            'delivery_sum'  => $deliverySum,
            'delivery_mode' => $deliveryMode,
        ];
    }

    public function testInvokeReturnsEmptyArrayWhenCityCodeIsEmpty(): void
    {
        [$action, , $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->city_code = '';

        $result = $action($this->basePackage(), $shippingMethod);

        self::assertSame([], $result);
    }

    public function testInvokeReturnsEmptyArrayWhenAuthFails(): void
    {
        [$action, , $shippingMethod] = $this->buildActionWithMocks('invalid_client');

        $result = $action($this->basePackage(), $shippingMethod);

        self::assertSame([], $result);
    }

    /**
     * @dataProvider deliveryPeriodLabelProvider
     */
    public function testInvokeLabelReflectsDeliveryPeriod(
        int $periodMin,
        int $periodMax,
        string $expectedFragment
    ): void {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list = ['139'];

        $cdekApi->shouldReceive('calculateList')->andReturnUsing(
            function (array $param) use ($periodMin, $periodMax) {
                if ($param['type'] !== Tariff::SHOP_TYPE) {
                    return [];
                }

                return ['tariff_codes' => [$this->tariffCode(139, $periodMin, $periodMax)]];
            },
        );
        $cdekApi->shouldReceive('calculateGet')->andReturn(null);

        $rates = $action($this->basePackage(), $shippingMethod);

        self::assertCount(1, $rates);
        self::assertStringContainsString($expectedFragment, $rates[139]['label']);
    }

    public static function deliveryPeriodLabelProvider(): array
    {
        return [
            'single day when min equals max period' => [3, 3, '(3 day)'],
            'range when min differs from max period' => [2, 5, '(2-5 days)'],
        ];
    }

    public function testInvokeSkipsDuplicateTariffCodeAcrossShopAndDeliveryTypes(): void
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list = ['139'];

        // Один и тот же tariff_code возвращается и для SHOP_TYPE, и для DELIVERY_TYPE запроса.
        $cdekApi->shouldReceive('calculateList')->andReturn(['tariff_codes' => [$this->tariffCode(139)]]);
        $cdekApi->shouldReceive('calculateGet')->andReturn(null);

        $rates = $action($this->basePackage(), $shippingMethod);

        self::assertCount(1, $rates);
    }

    /**
     * @dataProvider missingDeliverySumProvider
     */
    public function testInvokeSkipsTariffWithoutDeliverySum(array $override): void
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list = ['139', '138'];

        $broken = array_merge($this->tariffCode(139), $override);
        if ($override === []) {
            unset($broken['delivery_sum']);
        }

        $cdekApi->shouldReceive('calculateList')->andReturn(['tariff_codes' => [$broken, $this->tariffCode(138)]]);
        $cdekApi->shouldReceive('calculateGet')->andReturn(null);

        $rates = $action($this->basePackage(), $shippingMethod);

        self::assertSame([138], array_keys($rates));
    }

    public static function missingDeliverySumProvider(): array
    {
        return [
            'key is absent'   => [[]],
            'value is null'   => [['delivery_sum' => null]],
            'value is empty'  => [['delivery_sum' => '']],
        ];
    }

    public function testInvokeKeepsTariffWithZeroDeliverySum(): void
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list = ['139'];

        $cdekApi->shouldReceive('calculateList')
            ->andReturn(['tariff_codes' => [$this->tariffCode(139, 1, 1, 0)]]);
        $cdekApi->shouldReceive('calculateGet')->andReturn(null);

        self::assertArrayHasKey(139, $action($this->basePackage(), $shippingMethod));
    }

    public function testInvokeFiltersOutTariffsNotInMethodTariffList(): void
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list = ['139'];

        $cdekApi->shouldReceive('calculateList')->andReturnUsing(function (array $param) {
            if ($param['type'] !== Tariff::SHOP_TYPE) {
                return [];
            }

            return ['tariff_codes' => [$this->tariffCode(139), $this->tariffCode(138)]];
        });
        $cdekApi->shouldReceive('calculateGet')->andReturn(null);

        $rates = $action($this->basePackage(), $shippingMethod);

        self::assertCount(1, $rates);
        self::assertSame(139, $rates[139]['meta_data'][MetaKeys::TARIFF_CODE]);
    }

    public function testInvokeExcludesToOfficeTariffsWhenAddTariffsToOfficeIsFalse(): void
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        // 138 = "посылка дверь-склад", Tariff::isToOffice(138) === true
        $shippingMethod->tariff_list = ['138'];

        $cdekApi->shouldReceive('calculateList')->andReturnUsing(function (array $param) {
            if ($param['type'] !== Tariff::SHOP_TYPE) {
                return [];
            }

            return ['tariff_codes' => [$this->tariffCode(138, 1, 1, 200, 3)]];
        });
        $cdekApi->shouldReceive('calculateGet')->andReturn(null);

        $rates = $action($this->basePackage(), $shippingMethod, false);

        self::assertSame([], $rates);
    }

    public function testInvokeKeepsSessionOfficeCodeOnlyForToOfficeTariffs(): void
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        // 138 = дверь-склад (до ПВЗ), 139 = дверь-дверь
        $shippingMethod->tariff_list = ['138', '139'];

        $cdekApi->shouldReceive('calculateList')->andReturnUsing(function (array $param) {
            if ($param['type'] !== Tariff::SHOP_TYPE) {
                return [];
            }

            return ['tariff_codes' => [$this->tariffCode(138, 1, 1, 200, 3), $this->tariffCode(139)]];
        });
        $cdekApi->shouldReceive('calculateGet')->andReturn(null);

        $package                                           = $this->basePackage();
        $package['destination'][MetaKeys::OFFICE_CODE] = 'NSK17';

        $rates = $action($package, $shippingMethod);

        self::assertSame('NSK17', $rates[138]['meta_data'][MetaKeys::OFFICE_CODE]);
        self::assertNull($rates[139]['meta_data'][MetaKeys::OFFICE_CODE]);
    }

    /**
     * @dataProvider costComputationProvider
     */
    public function testInvokeComputesFinalCost(array $rule, ?float $calculateGetResult, $expectedCost): void
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list          = ['139'];
        $shippingMethod->delivery_price_rules = json_encode([
            'office' => [['type' => 'percentage', 'to' => null, 'value' => 100]],
            'door'   => [$rule],
        ]);

        $cdekApi->shouldReceive('calculateList')->andReturnUsing(function (array $param) {
            if ($param['type'] !== Tariff::SHOP_TYPE) {
                return [];
            }

            return ['tariff_codes' => [$this->tariffCode(139, 1, 1, 300)]];
        });
        $cdekApi->shouldReceive('calculateGet')->andReturn($calculateGetResult);

        $rates = $action($this->basePackage(), $shippingMethod);

        self::assertSame($expectedCost, $rates[139]['cost']);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     * @dataProvider zeroCostRuleProvider
     */
    public function testInvokeSkipsWpmlConversionWhenRuleZeroesCost(
        array $rule,
        float $calculateGetResult,
        $expectedCost
    ): void
    {
        Functions\when('wcml_get_woocommerce_currency_option')->justReturn([]);
        Filters\expectApplied('wcml_raw_price_amount')->never();

        self::assertSame($expectedCost, $this->computeDoorCost($rule, $calculateGetResult));
    }

    public static function zeroCostRuleProvider(): array
    {
        return [
            'amount rule cancels the tariff price' => [
                ['type' => 'amount', 'to' => null, 'value' => -250], 250.0, 0.0,
            ],
            'zero percentage rule' => [
                ['type' => 'percentage', 'to' => null, 'value' => 0], 250.0, 0.0,
            ],
            // max(ceil(-50.0), 0) возвращает int 0 - так было и до фикса
            'amount rule makes price negative' => [
                ['type' => 'amount', 'to' => null, 'value' => -300], 250.0, 0,
            ],
        ];
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testInvokeConvertsPositiveCostThroughWpml(): void
    {
        Functions\when('wcml_get_woocommerce_currency_option')->justReturn([]);
        Filters\expectApplied('wcml_raw_price_amount')
            ->once()
            ->with(200.0, 'RUB')
            ->andReturn(400.0);

        self::assertSame(
            100.0,
            $this->computeDoorCost(['type' => 'percentage', 'to' => null, 'value' => 100], 200.0),
        );
    }

    private function computeDoorCost(array $rule, float $calculateGetResult)
    {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list          = ['139'];
        $shippingMethod->delivery_price_rules = json_encode([
            'office' => [['type' => 'percentage', 'to' => null, 'value' => 100]],
            'door'   => [$rule],
        ]);

        $cdekApi->shouldReceive('calculateList')->andReturnUsing(function (array $param) {
            if ($param['type'] !== Tariff::SHOP_TYPE) {
                return [];
            }

            return ['tariff_codes' => [$this->tariffCode(139, 1, 1, 300)]];
        });
        $cdekApi->shouldReceive('calculateGet')->andReturn($calculateGetResult);

        return $action($this->basePackage(), $shippingMethod)[139]['cost'];
    }

    public static function costComputationProvider(): array
    {
        return [
            'free rule zeroes cost regardless of calculated price' => [
                ['type' => 'free', 'to' => null, 'value' => 0], 500.0, 0,
            ],
            'fixed rule overrides cost with the configured value' => [
                ['type' => 'fixed', 'to' => null, 'value' => 250], 500.0, 250,
            ],
            'amount rule adds a flat value on top of the calculated price' => [
                ['type' => 'amount', 'to' => null, 'value' => 50], 200.0, 250.0,
            ],
            'percentage rule scales the calculated price' => [
                ['type' => 'percentage', 'to' => null, 'value' => 150], 200.0, 300.0,
            ],
            'falls back to tariff list cost when live calculation is unavailable' => [
                ['type' => 'percentage', 'to' => null, 'value' => 100], null, 300.0,
            ],
        ];
    }

    /**
     * @dataProvider roundingSettingsProvider
     * @param  float|int  $expectedCost
     */
    public function testInvokeAppliesRoundingSettingsToFinalCost(
        string $mode,
        string $step,
        array $rule,
        ?float $calculateGetResult,
        float $deliverySum,
        $expectedCost
    ): void {
        [$action, $cdekApi, $shippingMethod] = $this->buildActionWithMocks();
        $shippingMethod->tariff_list                  = ['139'];
        $shippingMethod->delivery_price_rounding      = $mode;
        $shippingMethod->delivery_price_rounding_step = $step;
        $shippingMethod->delivery_price_rules         = json_encode([
            'office' => [['type' => 'percentage', 'to' => null, 'value' => 100]],
            'door'   => [$rule],
        ]);

        $tariff                 = $this->tariffCode(139);
        $tariff['delivery_sum'] = $deliverySum;

        $cdekApi->shouldReceive('calculateList')->andReturnUsing(static function (array $param) use ($tariff) {
            return $param['type'] === Tariff::SHOP_TYPE ? ['tariff_codes' => [$tariff]] : [];
        });
        $cdekApi->shouldReceive('calculateGet')->andReturn($calculateGetResult);

        $rates = $action($this->basePackage(), $shippingMethod);

        self::assertSame($expectedCost, $rates[139]['cost']);
    }

    public static function roundingSettingsProvider(): array
    {
        $noMarkup = ['type' => 'percentage', 'to' => null, 'value' => 100];

        return [
            'none keeps kopecks from live calculation' => [
                'none', '1', $noMarkup, 1234.56, 300.0, 1234.56,
            ],
            'up step 1 (default) rounds kopecks up' => [
                'up', '1', $noMarkup, 1234.56, 300.0, 1235.0,
            ],
            'down step 1 drops kopecks' => [
                'down', '1', $noMarkup, 1234.56, 300.0, 1234.0,
            ],
            'up step 50' => [
                'up', '50', $noMarkup, 1234.56, 300.0, 1250.0,
            ],
            'down step 100' => [
                'down', '100', $noMarkup, 1234.56, 300.0, 1200.0,
            ],
            'rounding is applied after amount markup' => [
                'up', '10', ['type' => 'amount', 'to' => null, 'value' => 15], 1234.56, 300.0, 1250.0,
            ],
            'percentage markup 110% on 700 gives 770, not 771' => [
                'up', '1', ['type' => 'percentage', 'to' => null, 'value' => 110], 700.0, 300.0, 770.0,
            ],
            'down step 100 does not make paid delivery free' => [
                'down', '100', $noMarkup, 30.0, 300.0, 30.0,
            ],
            'down step 100 uses exact 199.998 after 90% markup' => [
                'down', '100', ['type' => 'percentage', 'to' => null, 'value' => 90], 222.22, 300.0, 100.0,
            ],
            'up step 1 uses exact 10.001 after 10% markup' => [
                'up', '1', ['type' => 'percentage', 'to' => null, 'value' => 10], 100.01, 300.0, 11.0,
            ],
            'fallback to tariff list keeps kopecks' => [
                'none', '1', $noMarkup, null, 456.78, 456.78,
            ],
            'fallback to tariff list rounds up by default' => [
                'up', '1', $noMarkup, null, 456.78, 457.0,
            ],
            'free rule is not affected by rounding' => [
                'up', '100', ['type' => 'free', 'to' => null, 'value' => 0], 1234.56, 300.0, 0,
            ],
            'fixed rule is not affected by rounding' => [
                'up', '100', ['type' => 'fixed', 'to' => null, 'value' => 249.9], 1234.56, 300.0, 249.9,
            ],
        ];
    }
}
