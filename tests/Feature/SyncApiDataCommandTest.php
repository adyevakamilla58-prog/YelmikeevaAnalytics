<?php

namespace Tests\Feature;

use App\Models\Income;
use App\Models\Order;
use App\Models\Sale;
use App\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncApiDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_imports_all_entities_from_api(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, '/api/orders')) {
                return Http::response([
                    'data' => [[
                        'g_number' => 'order-1',
                        'date' => '2026-01-01 10:00:00',
                        'last_change_date' => '2026-01-02',
                        'supplier_article' => 'sku-1',
                        'tech_size' => 'size-1',
                        'barcode' => '111',
                        'total_price' => '100.50',
                        'discount_percent' => 10,
                        'warehouse_name' => 'Main',
                        'oblast' => 'Region',
                        'income_id' => 5,
                        'odid' => 'od-1',
                        'nm_id' => 123,
                        'subject' => 'subject-1',
                        'category' => 'category-1',
                        'brand' => 'brand-1',
                        'is_cancel' => false,
                        'cancel_dt' => null,
                    ]],
                    'meta' => ['current_page' => 1, 'last_page' => 1],
                ]);
            }

            if (str_contains($url, '/api/sales')) {
                return Http::response([
                    'data' => [[
                        'g_number' => 'sale-1',
                        'date' => '2026-01-01',
                        'last_change_date' => '2026-01-02',
                        'supplier_article' => 'sku-2',
                        'tech_size' => 'size-2',
                        'barcode' => '222',
                        'total_price' => '250.00',
                        'discount_percent' => 15,
                        'is_supply' => false,
                        'is_realization' => true,
                        'promo_code_discount' => null,
                        'warehouse_name' => 'Main',
                        'country_name' => 'Russia',
                        'oblast_okrug_name' => 'Central',
                        'region_name' => 'Moscow',
                        'income_id' => 0,
                        'sale_id' => 'S-1',
                        'odid' => null,
                        'spp' => '20',
                        'for_pay' => '200.00',
                        'finished_price' => '220.00',
                        'price_with_disc' => '190.00',
                        'nm_id' => 321,
                        'subject' => 'subject-2',
                        'category' => 'category-2',
                        'brand' => 'brand-2',
                        'is_storno' => null,
                    ]],
                    'meta' => ['current_page' => 1, 'last_page' => 1],
                ]);
            }

            if (str_contains($url, '/api/stocks')) {
                return Http::response([
                    'data' => [[
                        'date' => '2026-07-05',
                        'last_change_date' => null,
                        'supplier_article' => null,
                        'tech_size' => null,
                        'barcode' => '333',
                        'quantity' => 10,
                        'is_supply' => null,
                        'is_realization' => null,
                        'quantity_full' => null,
                        'warehouse_name' => 'Main',
                        'in_way_to_client' => null,
                        'in_way_from_client' => null,
                        'nm_id' => 444,
                        'subject' => null,
                        'category' => null,
                        'brand' => null,
                        'sc_code' => null,
                        'price' => null,
                        'discount' => null,
                    ]],
                    'meta' => ['current_page' => 1, 'last_page' => 1],
                ]);
            }

            if (str_contains($url, '/api/incomes')) {
                return Http::response([
                    'data' => [[
                        'income_id' => 777,
                        'number' => 'INV-1',
                        'date' => '2026-01-03',
                        'last_change_date' => '2026-01-04',
                        'supplier_article' => 'sku-3',
                        'tech_size' => 'size-3',
                        'barcode' => '444',
                        'quantity' => 3,
                        'total_price' => '30.00',
                        'date_close' => '2026-01-05',
                        'warehouse_name' => 'Main',
                        'nm_id' => 555,
                    ]],
                    'meta' => ['current_page' => 1, 'last_page' => 1],
                ]);
            }

            return Http::response(['data' => []], 404);
        });

        $this->artisan('api:sync', ['--date-from' => '2026-01-01', '--date-to' => '2026-01-31'])
            ->expectsOutputToContain('Синхронизация завершена')
            ->assertExitCode(0);

        $this->assertDatabaseHas('orders', ['g_number' => 'order-1']);
        $this->assertDatabaseHas('sales', ['g_number' => 'sale-1']);
        $this->assertDatabaseHas('stocks', ['barcode' => '333']);
        $this->assertDatabaseHas('incomes', ['income_id' => 777]);

        $this->assertSame('Main', Order::first()->warehouse_name);
        $this->assertSame('Main', Sale::first()->warehouse_name);
        $this->assertSame('Main', Stock::first()->warehouse_name);
        $this->assertSame('Main', Income::first()->warehouse_name);
    }
}
