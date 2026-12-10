<?php

namespace Tests\Unit;

use App\Models\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProductUnitTest extends TestCase
{
    /**
     * @return array<string, array{string, int, string}>
     */
    public static function unitAgreements(): array
    {
        return [
            'singular for one' => ['flacon', 1, 'flacon'],
            'singular for zero' => ['flacon', 0, 'flacon'],
            'plural with s' => ['flacon', 8, 'flacons'],
            'plural with x' => ['seau', 3, 'seaux'],
            'already plural' => ['rouleaux', 4, 'rouleaux'],
            'word ending in s' => ['pansements', 2, 'pansements'],
            'first word only' => ['boîte de 10', 5, 'boîtes de 10'],
            'abbreviation' => ['L', 20, 'L'],
            'short abbreviation' => ['kg', 20, 'kg'],
        ];
    }

    #[DataProvider('unitAgreements')]
    public function test_unit_agrees_with_quantity(string $unit, int $quantity, string $expected): void
    {
        $product = new Product(['unit' => $unit]);

        $this->assertSame($expected, $product->unitFor($quantity));
    }

    public function test_quantity_label_formats_thousands_and_agrees_unit(): void
    {
        $product = new Product(['unit' => 'flacon']);

        $this->assertSame('1 200 flacons', $product->quantityLabel(1200));
    }
}
