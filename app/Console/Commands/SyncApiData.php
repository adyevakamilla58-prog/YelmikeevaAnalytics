<?php

namespace App\Console\Commands;

use App\Models\Income;
use App\Models\Order;
use App\Models\Sale;
use App\Models\Stock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncApiData extends Command
{
    protected $signature = 'api:sync {--date-from=} {--date-to=} {--page-size=500} {--limit=0}';
    protected $description = 'Стягивает данные по всем эндпоинтам и сохраняет в БД';

    public function handle(): int
    {
        $this->info('Начинаем загрузку данных...');

        $host = rtrim((string) env('WB_API_HOST'), '/');
        $apiKey = (string) env('WB_API_KEY');
        $dateFrom = $this->option('date-from') ?: '2024-01-01';
        $dateTo = $this->option('date-to') ?: now()->toDateString();
        $pageSize = (int) $this->option('page-size');
        $limit = (int) $this->option('limit');

        $this->syncEndpoint('orders', '/api/orders', $host, $apiKey, $dateFrom, $dateTo, $pageSize, $limit, [
            'g_number' => 'g_number',
            'date' => 'date',
            'last_change_date' => 'last_change_date',
            'supplier_article' => 'supplier_article',
            'tech_size' => 'tech_size',
            'barcode' => 'barcode',
            'total_price' => 'total_price',
            'discount_percent' => 'discount_percent',
            'warehouse_name' => 'warehouse_name',
            'oblast' => 'oblast',
            'income_id' => 'income_id',
            'odid' => 'odid',
            'nm_id' => 'nm_id',
            'subject' => 'subject',
            'category' => 'category',
            'brand' => 'brand',
            'is_cancel' => 'is_cancel',
            'cancel_dt' => 'cancel_dt',
        ], Order::class, 'g_number');

        $this->syncEndpoint('sales', '/api/sales', $host, $apiKey, $dateFrom, $dateTo, $pageSize, $limit, [
            'g_number' => 'g_number',
            'date' => 'date',
            'last_change_date' => 'last_change_date',
            'supplier_article' => 'supplier_article',
            'tech_size' => 'tech_size',
            'barcode' => 'barcode',
            'total_price' => 'total_price',
            'discount_percent' => 'discount_percent',
            'is_supply' => 'is_supply',
            'is_realization' => 'is_realization',
            'promo_code_discount' => 'promo_code_discount',
            'warehouse_name' => 'warehouse_name',
            'country_name' => 'country_name',
            'oblast_okrug_name' => 'oblast_okrug_name',
            'region_name' => 'region_name',
            'income_id' => 'income_id',
            'sale_id' => 'sale_id',
            'odid' => 'odid',
            'spp' => 'spp',
            'for_pay' => 'for_pay',
            'finished_price' => 'finished_price',
            'price_with_disc' => 'price_with_disc',
            'nm_id' => 'nm_id',
            'subject' => 'subject',
            'category' => 'category',
            'brand' => 'brand',
            'is_storno' => 'is_storno',
        ], Sale::class, 'g_number');

        $this->syncEndpoint('stocks', '/api/stocks', $host, $apiKey, $dateFrom, $dateTo, $pageSize, $limit, [
            'date' => 'date',
            'last_change_date' => 'last_change_date',
            'supplier_article' => 'supplier_article',
            'tech_size' => 'tech_size',
            'barcode' => 'barcode',
            'quantity' => 'quantity',
            'is_supply' => 'is_supply',
            'is_realization' => 'is_realization',
            'quantity_full' => 'quantity_full',
            'warehouse_name' => 'warehouse_name',
            'in_way_to_client' => 'in_way_to_client',
            'in_way_from_client' => 'in_way_from_client',
            'nm_id' => 'nm_id',
            'subject' => 'subject',
            'category' => 'category',
            'brand' => 'brand',
            'sc_code' => 'sc_code',
            'price' => 'price',
            'discount' => 'discount',
        ], Stock::class, 'barcode');

        $this->syncEndpoint('incomes', '/api/incomes', $host, $apiKey, $dateFrom, $dateTo, $pageSize, $limit, [
            'income_id' => 'income_id',
            'number' => 'number',
            'date' => 'date',
            'last_change_date' => 'last_change_date',
            'supplier_article' => 'supplier_article',
            'tech_size' => 'tech_size',
            'barcode' => 'barcode',
            'quantity' => 'quantity',
            'total_price' => 'total_price',
            'date_close' => 'date_close',
            'warehouse_name' => 'warehouse_name',
            'nm_id' => 'nm_id',
        ], Income::class, 'income_id');

        $this->newLine();
        $this->info('Синхронизация завершена!');

        return Command::SUCCESS;
    }

    protected function syncEndpoint(string $entityName, string $endpoint, string $host, string $apiKey, string $dateFrom, string $dateTo, int $pageSize, int $limit, array $fieldMap, string $modelClass, string $uniqueKey): void
    {
        $this->info("Стягиваем {$entityName} ({$endpoint})...");

        $page = 1;
        $imported = 0;
        $baseQuery = [
            'page' => $page,
            'limit' => $pageSize,
            'key' => $apiKey,
        ];

        if ($endpoint === '/api/stocks') {
            $baseQuery['dateFrom'] = $dateFrom ?: now()->subDay()->toDateString();
        } else {
            $baseQuery['dateFrom'] = $dateFrom;
            $baseQuery['dateTo'] = $dateTo;
        }

        while (true) {
            $query = $baseQuery;
            $query['page'] = $page;

            $response = Http::get("{$host}{$endpoint}", $query);

            if ($response->failed()) {
                $this->warn("Пропускаем {$entityName} на странице {$page}: HTTP {$response->status()}");
                break;
            }

            $payload = $response->json();
            $items = $payload['data'] ?? [];

            if (! is_array($items) || count($items) === 0) {
                break;
            }

            foreach ($items as $itemData) {
                $payloadData = [];

                foreach ($fieldMap as $dbField => $apiField) {
                    $payloadData[$dbField] = $itemData[$apiField] ?? null;
                }

                $uniqueValue = $itemData[$uniqueKey] ?? $itemData[$fieldMap[$uniqueKey] ?? ''] ?? null;

                if ($uniqueValue === null || $uniqueValue === '') {
                    continue;
                }

                $modelClass::updateOrCreate([
                    $uniqueKey => $uniqueValue,
                ], $payloadData);

                $imported++;
            }

            if ($limit > 0 && $imported >= $limit) {
                break;
            }

            $meta = $payload['meta'] ?? [];
            if (! isset($meta['current_page'], $meta['last_page']) || (int) $meta['current_page'] >= (int) $meta['last_page']) {
                break;
            }

            $page++;
        }

        $this->info("{$entityName}: сохранено {$imported} записей");
    }
}
