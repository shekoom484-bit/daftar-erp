<?php

namespace Database\Seeders;

use App\Enums\StockReason;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Karim Fouad',
            'email' => 'admin@daftar.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);

        $accountant = User::create([
            'name' => 'Mona Adel',
            'email' => 'accountant@daftar.test',
            'password' => 'password',
            'role' => User::ROLE_ACCOUNTANT,
        ]);

        User::create([
            'name' => 'Sara Nabil',
            'email' => 'viewer@daftar.test',
            'password' => 'password',
            'role' => User::ROLE_VIEWER,
        ]);

        $customers = collect([
            ['name' => 'Hoda Fathy', 'company' => 'Nile Valley School', 'email' => 'purchasing@nilevalley.school', 'phone' => '0100 245 8891', 'city' => 'Cairo', 'address' => '12 Makram Ebeid St, Nasr City'],
            ['name' => 'Sherif Kamal', 'company' => 'Cleo Clinic', 'email' => 'admin@cleoclinic.example', 'phone' => '0111 903 4412', 'city' => 'Giza', 'address' => '8 El Haram St, Faisal'],
            ['name' => 'Amira Sultan', 'company' => 'Delta Print House', 'email' => 'orders@deltaprint.example', 'phone' => '0122 774 1180', 'city' => 'Alexandria', 'address' => '31 El Gaish Rd, Sidi Gaber'],
            ['name' => 'Tarek Amin', 'company' => 'Cairo Tech Hub', 'email' => 'ops@cairotechhub.example', 'phone' => '0106 330 7742', 'city' => 'Cairo', 'address' => '5 Ahmed Zewail St, Maadi'],
            ['name' => 'Nourhan Adel', 'company' => 'Zahra Pharmacy', 'email' => 'zahra.pharmacy@example.com', 'phone' => '0128 118 6620', 'city' => 'Mansoura', 'address' => '22 El Gomhoria St'],
            ['name' => 'Hassan Ragab', 'company' => 'Atlas Logistics', 'email' => 'hassan@atlaslogistics.example', 'phone' => '0109 554 2201', 'city' => '6th of October', 'address' => 'Warehouse 14, Industrial Zone'],
            ['name' => 'Dalia Mostafa', 'company' => 'Bright Future Academy', 'email' => 'info@brightfuture.example', 'phone' => '0114 662 3390', 'city' => 'Cairo', 'address' => '40 El Nasr Rd, Heliopolis'],
            ['name' => 'Omar Youssef', 'company' => 'Red Sea Diving Center', 'email' => 'bookings@redseadiving.example', 'phone' => '0127 445 9083', 'city' => 'Hurghada', 'address' => 'Corniche Rd, Village Road'],
        ])->map(fn (array $row) => Customer::create($row));

        $catalog = [
            ['sku' => 'PAP-A4-80', 'name' => 'A4 copy paper 80gsm', 'unit' => 'ream', 'price' => 18500, 'cost' => 14800, 'opening' => 140, 'reorder' => 40],
            ['sku' => 'PAP-A3-80', 'name' => 'A3 copy paper 80gsm', 'unit' => 'ream', 'price' => 34000, 'cost' => 28500, 'opening' => 45, 'reorder' => 20],
            ['sku' => 'TON-HP-26A', 'name' => 'HP 26A laser toner cartridge', 'unit' => 'piece', 'price' => 245000, 'cost' => 198000, 'opening' => 18, 'reorder' => 20],
            ['sku' => 'INK-EP-664', 'name' => 'Epson 664 black ink cartridge', 'unit' => 'piece', 'price' => 32000, 'cost' => 24500, 'opening' => 60, 'reorder' => 25],
            ['sku' => 'MRK-WB-SET', 'name' => 'Whiteboard marker set (4 colours)', 'unit' => 'box', 'price' => 21000, 'cost' => 15500, 'opening' => 35, 'reorder' => 15],
            ['sku' => 'HUB-USBC-7', 'name' => 'USB-C hub, 7 ports', 'unit' => 'piece', 'price' => 89000, 'cost' => 64000, 'opening' => 22, 'reorder' => 16],
            ['sku' => 'MOU-WL-01', 'name' => 'Wireless mouse', 'unit' => 'piece', 'price' => 48000, 'cost' => 35000, 'opening' => 30, 'reorder' => 12],
            ['sku' => 'KEY-USB-01', 'name' => 'USB keyboard, Arabic/English', 'unit' => 'piece', 'price' => 55000, 'cost' => 42000, 'opening' => 26, 'reorder' => 10],
            ['sku' => 'ORG-DESK-01', 'name' => 'Desk organiser', 'unit' => 'piece', 'price' => 26000, 'cost' => 18000, 'opening' => 24, 'reorder' => 10],
            ['sku' => 'FLP-PAD-01', 'name' => 'Flip chart pad, 5 pack', 'unit' => 'pack', 'price' => 17500, 'cost' => 13000, 'opening' => 19, 'reorder' => 8],
            ['sku' => 'LBL-ROLL-01', 'name' => 'Label printer roll', 'unit' => 'roll', 'price' => 9500, 'cost' => 6200, 'opening' => 80, 'reorder' => 30],
            ['sku' => 'CLN-SPR-750', 'name' => 'Screen cleaning spray 750ml', 'unit' => 'bottle', 'price' => 13000, 'cost' => 9200, 'opening' => 55, 'reorder' => 20],
        ];

        $stock = app(StockService::class);
        $products = collect();

        foreach ($catalog as $row) {
            $product = Product::create([
                'sku' => $row['sku'],
                'name' => $row['name'],
                'unit' => $row['unit'],
                'price_cents' => $row['price'],
                'cost_cents' => $row['cost'],
                'stock_qty' => 0,
                'reorder_level' => $row['reorder'],
                'active' => true,
            ]);

            $stock->record($product, $row['opening'], StockReason::Opening, $admin, 'Opening balance');
            $products->put($row['sku'], $product->refresh());
        }

        // A few realistic months of trading, built through the same service the
        // controllers use so the ledger stays consistent with the invoices.
        $invoices = app(InvoiceService::class);

        $plan = [
            ['2026-07-08', 0, [['PAP-A4-80', 12], ['MRK-WB-SET', 3]], 'issued', 'Term start order'],
            ['2026-07-22', 3, [['HUB-USBC-7', 4], ['MOU-WL-01', 6]], 'issued', null],
            ['2026-08-05', 1, [['PAP-A4-80', 20], ['TON-HP-26A', 2]], 'issued', 'Monthly restock'],
            ['2026-08-19', 6, [['FLP-PAD-01', 5], ['MRK-WB-SET', 4]], 'issued', null],
            ['2026-09-02', 2, [['PAP-A3-80', 10], ['TON-HP-26A', 1]], 'issued', 'Press run'],
            ['2026-09-16', 4, [['LBL-ROLL-01', 15], ['CLN-SPR-750', 6]], 'issued', null],
            ['2026-09-29', 5, [['KEY-USB-01', 8], ['MOU-WL-01', 8]], 'issued', 'New dispatch desk'],
            ['2026-10-07', 7, [['PAP-A4-80', 15], ['CLN-SPR-750', 10]], 'issued', null],
            ['2026-10-21', 0, [['ORG-DESK-01', 6], ['INK-EP-664', 12]], 'issued', 'New classrooms'],
            ['2026-11-04', 3, [['TON-HP-26A', 2], ['PAP-A4-80', 18]], 'issued', null],
            ['2026-11-18', 1, [['MRK-WB-SET', 6], ['FLP-PAD-01', 4]], 'issued', 'Training room'],
            ['2026-12-02', 2, [['PAP-A3-80', 8], ['INK-EP-664', 10]], 'issued', null],
            ['2026-12-14', 6, [['HUB-USBC-7', 5], ['KEY-USB-01', 4]], 'issued', 'Lab refresh'],
            ['2026-12-21', 5, [['PAP-A4-80', 10], ['LBL-ROLL-01', 12]], 'draft', 'Waiting on their PO'],
        ];

        foreach ($plan as [$date, $customerIndex, $lines, $state, $notes]) {
            $items = collect($lines)->map(function (array $line) use ($products) {
                $product = $products->get($line[0]);

                return [
                    'product_id' => $product->id,
                    'quantity' => $line[1],
                    'unit_price_cents' => $product->price_cents,
                ];
            })->all();

            $invoice = $invoices->create([
                'customer_id' => $customers[$customerIndex]->id,
                'issue_date' => $date,
                'due_date' => Carbon::parse($date)->addDays(14)->toDateString(),
                'discount_cents' => 0,
                'notes' => $notes,
                'items' => $items,
            ], $accountant);

            if ($state === 'issued') {
                $invoices->issue($invoice, $accountant);

                // Seed data should read like history: the document was issued on
                // its own date, not the moment the seeder ran.
                $issuedAt = Carbon::parse($date)->setTime(10, 15);

                $invoice->forceFill(['issued_at' => $issuedAt])->save();
                $invoice->stockMovements()->update(['created_at' => $issuedAt, 'updated_at' => $issuedAt]);
            }
        }
    }
}
