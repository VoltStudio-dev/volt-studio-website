<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class DemoResetService
{
    public function reset(): void
    {
        DB::transaction(function (): void {
            DB::table('demo_order_items')->delete();
            DB::table('demo_orders')->delete();
            DB::table('demo_customers')->delete();
            DB::table('demo_products')->delete();
            DB::table('demo_expenses')->delete();

            $now = now();
            $customers = $this->insertCustomers($now);
            $products = $this->insertProducts($now);
            $this->insertOrders($now, $customers, $products);
            $this->insertExpenses($now);
        });
    }

    /** @return array<int, array{id: int, city: string}> */
    private function insertCustomers($now): array
    {
        $rows = [
            ['Meridian d.o.o.', 'Banja Luka', 'Marko Kovačević'],
            ['Kora d.o.o.', 'Sarajevo', 'Amira Hasanović'],
            ['Vektor d.o.o.', 'Mostar', 'Ivan Petrović'],
            ['Jasen d.o.o.', 'Tuzla', 'Exilda Mujić'],
            ['Kamen d.o.o.', 'Zenica', 'Dragan Jurić'],
            ['Rijeka d.o.o.', 'Bijeljina', 'Maja Stanišić'],
            ['Hrast d.o.o.', 'Prijedor', 'Nemanja Vuković'],
            ['Most d.o.o.', 'Doboj', 'Sanel Đurić'],
            ['Zora d.o.o.', 'Brčko', 'Vesna Marković'],
            ['Biser d.o.o.', 'Trebinje', 'Luka Popović'],
            ['Bor d.o.o.', 'Bihać', 'Alma Beganović'],
            ['Lipa d.o.o.', 'Kakanj', 'Tarik Hodžić'],
        ];

        $insert = [];
        foreach ($rows as $index => [$name, $city, $person]) {
            $number = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $insert[] = [
                'name' => $name,
                'city' => $city,
                'address' => "Ulica primjera 12, {$city}",
                'contact_person' => $person,
                'email' => "kontakt{$number}@example.test",
                'phone' => "+387 00 100 0{$number}",
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('demo_customers')->insert($insert);

        return DB::table('demo_customers')->orderBy('id')->get(['id', 'city'])
            ->map(fn ($row): array => ['id' => (int) $row->id, 'city' => (string) $row->city])
            ->all();
    }

    /** @return array<int, array{id: int, sku: string, name: string, active: bool, unit_price_bam: float}> */
    private function insertProducts($now): array
    {
        // [sku, name, category, unit, price, cost, stock, reorder_level, active]
        $rows = [
            ['DEMO-EL-001', 'Kabelski kanal 40x25', 'electrical', 'kom', 12.50, 7.80, 140, 20, true],
            ['DEMO-EL-002', 'Prekidač jednopolni', 'electrical', 'kom', 6.50, 4.10, 96, 15, true],
            ['DEMO-EL-003', 'Automatski osigurač 16A', 'electrical', 'kom', 18.00, 11.20, 74, 12, true],
            ['DEMO-EL-004', 'Razvodna kutija IP65', 'electrical', 'kom', 34.00, 21.50, 42, 10, true],
            ['DEMO-EL-005', 'Elektromotor 1.5 kW', 'electrical', 'kom', 780.00, 520.00, 12, 4, true],
            ['DEMO-RE-001', 'Kompresor rashladni 1/2 HP', 'refrigeration', 'kom', 420.00, 285.00, 14, 5, true],
            ['DEMO-RE-002', 'Isparivač bakreni', 'refrigeration', 'kom', 185.00, 122.00, 28, 8, true],
            ['DEMO-RE-003', 'Termostat rashladni', 'refrigeration', 'kom', 48.00, 30.00, 36, 10, true],
            ['DEMO-RE-004', 'Cijev rashladna 6 mm', 'refrigeration', 'm', 9.80, 6.20, 120, 25, true],
            ['DEMO-HV-001', 'Ventilator aksijalni 300 mm', 'hvac', 'kom', 62.00, 40.00, 30, 8, true],
            ['DEMO-HV-002', 'Filter pločasti', 'hvac', 'kom', 22.00, 14.00, 55, 12, true],
            ['DEMO-HV-003', 'Regulacijski ventil', 'hvac', 'kom', 96.00, 62.00, 18, 6, true],
            ['DEMO-HV-004', 'Senzor temperature', 'hvac', 'kom', 54.00, 35.00, 0, 5, true],
            ['DEMO-ME-001', 'Aluminijska profilna šipka', 'metalwork', 'm', 28.00, 18.00, 88, 15, true],
            ['DEMO-ME-002', 'Prirubnica čelična DN50', 'metalwork', 'kom', 74.00, 49.00, 3, 8, true],
            ['DEMO-ME-003', 'Nerđajući vijak M8', 'metalwork', 'kom', 12.00, 7.20, 200, 30, true],
            ['DEMO-CO-001', 'Izolacijska traka', 'consumables', 'rolna', 14.50, 9.40, 64, 12, true],
            ['DEMO-CO-002', 'Sredstvo za čišćenje kontakata', 'consumables', 'boca', 19.00, 12.50, 6, 10, false],
        ];

        $insert = [];
        foreach ($rows as [$sku, $name, $category, $unit, $price, $cost, $stock, $reorder, $active]) {
            $insert[] = [
                'sku' => $sku,
                'name' => $name,
                'category' => $category,
                'unit' => $unit,
                'unit_price_bam' => $price,
                'unit_cost_bam' => $cost,
                'stock_quantity' => $stock,
                'reorder_level' => $reorder,
                'active' => $active,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('demo_products')->insert($insert);

        return DB::table('demo_products')->orderBy('id')->get(['id', 'sku', 'unit_price_bam', 'active'])
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'sku' => (string) $row->sku,
                'unit_price_bam' => (float) $row->unit_price_bam,
                'active' => (bool) $row->active,
            ])
            ->all();
    }

    /** @param array<int, array{id: int, city: string}> $customers
     * @param  array<int, array{id: int, sku: string, unit_price_bam: float, active: bool}>  $products
     */
    private function insertOrders($now, array $customers, array $products): void
    {
        mt_srand(20261227);

        $dayOffsets = [3, 6, 9, 12, 15, 18, 21, 24, 27];
        $patterns = [
            ['completed', 'completed', 'completed', 'completed', 'completed', 'shipped', 'shipped', 'in_progress', 'confirmed'],
            ['completed', 'completed', 'completed', 'completed', 'completed', 'shipped', 'in_progress', 'new', 'cancelled'],
            ['completed', 'completed', 'completed', 'completed', 'completed', 'shipped', 'shipped', 'in_progress', 'confirmed'],
            ['completed', 'completed', 'completed', 'completed', 'completed', 'shipped', 'in_progress', 'new', 'cancelled'],
            ['completed', 'completed', 'completed', 'completed', 'completed', 'shipped', 'shipped', 'in_progress', 'confirmed'],
            ['completed', 'completed', 'completed', 'completed', 'completed', 'completed', 'completed', 'shipped', 'new'],
        ];

        $activeProducts = array_values(array_filter($products, fn (array $p): bool => $p['active']));
        $sequence = 1;

        for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
            $monthStart = $now->copy()->startOfMonth()->subMonths($monthOffset);
            $patternIndex = 5 - $monthOffset;
            $statuses = $patterns[$patternIndex];

            for ($slot = 0; $slot < 9; $slot++) {
                $day = min($dayOffsets[$slot], $monthStart->daysInMonth);
                $orderDate = $monthStart->copy()->day($day);
                $deliveryDate = $orderDate->copy()->addDays(3 + mt_rand(0, 7));
                $customer = $customers[($sequence + $monthOffset + $slot) % count($customers)];
                $orderNumber = 'DEMO-'.$orderDate->year.'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

                $orderId = DB::table('demo_orders')->insertGetId([
                    'order_number' => $orderNumber,
                    'customer_id' => $customer['id'],
                    'status' => $statuses[$slot],
                    'order_date' => $orderDate->toDateString(),
                    'planned_delivery_date' => $deliveryDate->toDateString(),
                    'notes' => $slot % 3 === 0 ? 'Primjer napomene za demo narudžbu.' : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $itemCount = 1 + mt_rand(0, 3);
                $chosen = [];
                $items = [];
                for ($i = 0; $i < $itemCount; $i++) {
                    $productIndex = mt_rand(0, count($activeProducts) - 1);
                    if (isset($chosen[$productIndex])) {
                        continue;
                    }
                    $chosen[$productIndex] = true;
                    $product = $activeProducts[$productIndex];
                    $items[] = [
                        'order_id' => $orderId,
                        'product_id' => $product['id'],
                        'quantity' => 1 + mt_rand(0, 11),
                        'unit_price_bam' => $product['unit_price_bam'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('demo_order_items')->insert($items);
                $sequence++;
            }
        }
    }

    private function insertExpenses($now): void
    {
        $templates = [
            ['materials', 'Materijal za mjesečnu proizvodnju', 850.00],
            ['labor', 'Radni sati i nadnica', 1250.00],
            ['logistics', 'Prijevoz i dostava', 320.00],
            ['utilities', 'Električna energija i potrošnja', 240.00],
            ['software', 'Licence i softverske pretplate', 185.00],
            ['other', 'Ostali operativni troškovi', 95.00],
        ];

        $insert = [];
        for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
            $monthStart = $now->copy()->startOfMonth()->subMonths($monthOffset);
            for ($i = 0; $i < 4; $i++) {
                $template = $templates[($monthOffset * 2 + $i) % count($templates)];
                $day = min(5 + $i * 6, $monthStart->daysInMonth);
                $amount = round($template[2] + ($monthOffset * 13.5) + ($i * 17.25), 2);
                $insert[] = [
                    'expense_date' => $monthStart->copy()->day($day)->toDateString(),
                    'category' => $template[0],
                    'title' => $template[1],
                    'amount_bam' => $amount,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('demo_expenses')->insert($insert);
    }
}
