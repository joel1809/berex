<?php

namespace Database\Seeders;

use App\Enums\CashEntryCategory;
use App\Enums\CustomerType;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Enums\TreasuryAccount;
use App\Models\Arrival;
use App\Models\CashEntry;
use App\Models\CashTransfer;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Order;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ArrivalService;
use App\Services\OrderService;
use App\Services\StockService;
use App\Services\SupplierAccountService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo data: staff, clinics with several requesters, individuals, a medical consumables catalogue, lots and orders.
     * Staff accounts use the password "password"; customers have no account.
     */
    public function run(StockService $stockService, OrderService $orderService, ArrivalService $arrivalService, SupplierAccountService $supplierAccountService): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Administrateur Berex', 'email' => 'admin@berex.test']);
        $manager = User::factory()->manager()->create(['name' => 'Gestionnaire Stock', 'email' => 'stock@berex.test']);

        $products = $this->seedCatalogue();
        $suppliers = collect(['MedSupply Afrique', 'Pharma Distribution SA', 'Laborex Matériel'])
            ->map(fn (string $name) => Supplier::factory()->create(['name' => $name]));

        $firstArrival = $arrivalService->create([
            'supplier_id' => $suppliers->first()->id,
            'ordered_at' => today()->subMonths(4)->toDateString(),
            'received_at' => today()->subMonths(3)->toDateString(),
            'notes' => 'Première commande fournisseur de l\'année.',
        ], $manager);
        $firstArrival->expenses()->createMany([
            ['label' => 'Transport maritime', 'amount' => 350000, 'spent_at' => today()->subMonths(3)->toDateString()],
            ['label' => 'Dédouanement', 'amount' => 180000, 'spent_at' => today()->subMonths(3)->toDateString()],
        ]);

        foreach (array_slice($products, 0, 18) as $index => $product) {
            $stockService->receive($product, [
                'arrival_id' => $firstArrival->id,
                'lot_number' => 'L'.now()->format('y').str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT).'A',
                'quantity' => $index % 7 === 3 ? 8 : random_int(60, 300),
                'expires_at' => today()->addMonths($index % 5 === 0 ? 2 : random_int(10, 30))->toDateString(),
                'unit_cost' => round((float) $product->unit_price * 0.65),
                'received_at' => today()->subMonths(3)->toDateString(),
            ], $manager);
        }

        $stockService->receive($products[0], [
            'lot_number' => 'L-ANCIEN-001',
            'quantity' => 15,
            'expires_at' => today()->addDay()->toDateString(),
            'supplier_id' => $suppliers->first()->id,
            'received_at' => today()->subYear()->toDateString(),
        ], $manager);

        $sainteMarie = Customer::factory()->clinic()->create([
            'name' => 'Clinique Sainte-Marie', 'email' => 'contact@sainte-marie.test', 'city' => 'Douala', 'address' => '12 rue des Palmiers',
        ]);
        $sainteMarieContacts = collect([
            ['name' => 'Dr Aline Mbarga', 'job_title' => 'Directrice médicale'],
            ['name' => 'Paul Ndongo', 'job_title' => 'Infirmier major'],
            ['name' => 'Chantal Ewane', 'job_title' => 'Pharmacienne'],
        ])->map(fn (array $data) => CustomerContact::factory()->for($sainteMarie)->create($data));

        $polyclinique = Customer::factory()->clinic()->create([
            'name' => 'Polyclinique du Centre', 'email' => 'achats@polycentre.test', 'city' => 'Yaoundé', 'address' => 'Avenue Kennedy',
        ]);
        $polycliniqueContacts = collect([
            ['name' => 'Jean Fotso', 'job_title' => 'Économe'],
            ['name' => 'Mireille Abena', 'job_title' => 'Surveillante de bloc'],
        ])->map(fn (array $data) => CustomerContact::factory()->for($polyclinique)->create($data));

        $individual = Customer::factory()->create(['type' => CustomerType::Individual, 'name' => 'Marie Kamga', 'email' => 'marie@example.test', 'city' => 'Douala']);
        $walkIn = Customer::factory()->create(['type' => CustomerType::Individual, 'name' => 'Samuel Tchoua', 'city' => 'Bafoussam']);

        $scenarios = [
            [$sainteMarie, $sainteMarieContacts[1], [[2, 10], [5, 20], [9, 5]], 'delivered', 5, true],
            [$sainteMarie, $sainteMarieContacts[2], [[0, 4], [11, 30]], 'delivered', 4, true],
            [$polyclinique, $polycliniqueContacts[1], [[1, 15], [3, 6], [14, 12]], 'delivered', 3, false],
            [$sainteMarie, $sainteMarieContacts[0], [[6, 8], [7, 40]], 'delivered', 2, 'partial'],
            [$individual, null, [[4, 2], [12, 1]], 'delivered', 1, true],
            [$polyclinique, $polycliniqueContacts[0], [[2, 20], [8, 10]], 'validated', 0, false],
            [$walkIn, null, [[13, 3]], 'validated', 0, true],
            [$sainteMarie, $sainteMarieContacts[1], [[0, 6], [10, 25], [15, 4]], 'pending', 0, false],
            [$individual, null, [[16, 2]], 'pending', 0, false],
            [$polyclinique, $polycliniqueContacts[1], [[17, 5]], 'cancelled', 0, false],
        ];

        foreach ($scenarios as [$customer, $contact, $lines, $status, $monthsAgo, $paid]) {
            $order = $orderService->create($customer, $contact, $manager, collect($lines)->map(fn (array $line): array => [
                'product_id' => $products[$line[0]]->id,
                'quantity' => $line[1],
            ])->all());

            if (in_array($status, ['validated', 'delivered'], true)) {
                $orderService->validate($order, $manager);
            }

            if ($status === 'delivered') {
                $orderService->deliver($order->refresh());
            }

            if ($status === 'cancelled') {
                $orderService->cancel($order, $admin);
            }

            $order->refresh();

            if ($paid) {
                $orderService->recordPayment($order, [
                    'amount' => $paid === 'partial' ? round((float) $order->total_amount / 2) : $order->total_amount,
                    'method' => collect(PaymentMethod::cases())->random()->value,
                    'reference' => 'TRX-'.random_int(100000, 999999),
                    'paid_at' => today()->subMonths($monthsAgo)->toDateString(),
                ], $manager);
            }

            if ($monthsAgo > 0) {
                $date = now()->subMonths($monthsAgo)->subDays(random_int(0, 12));
                Order::query()->whereKey($order->id)->update([
                    'ordered_at' => $date->toDateString(),
                    'created_at' => $date,
                    'validated_at' => $order->validated_at ? $date->copy()->addHours(3) : null,
                    'delivered_at' => $order->delivered_at ? $date->copy()->addDay() : null,
                ]);
            }
        }

        $secondArrival = $arrivalService->create([
            'supplier_id' => $suppliers->last()->id,
            'ordered_at' => today()->subWeeks(3)->toDateString(),
            'received_at' => today()->subWeek()->toDateString(),
        ], $manager);
        $secondArrival->expenses()->create(['label' => 'Transport', 'amount' => 95000, 'spent_at' => today()->subWeek()->toDateString()]);

        foreach ([18 => 1200, 19 => 800] as $index => $quantity) {
            $stockService->receive($products[$index], [
                'arrival_id' => $secondArrival->id,
                'lot_number' => 'RL'.now()->format('y').$index,
                'quantity' => $quantity,
                'unit_cost' => round((float) $products[$index]->unit_price * 0.6),
                'received_at' => today()->subWeek()->toDateString(),
            ], $manager);
        }

        $this->seedAccounting($admin, $firstArrival, $supplierAccountService);

        $this->command?->info("Comptes du personnel (mot de passe : password) : {$admin->email}, {$manager->email}");
    }

    /**
     * Opening balances, a few months of running costs, a bank deposit and a supplier settlement.
     */
    private function seedAccounting(User $admin, Arrival $arrival, SupplierAccountService $supplierAccountService): void
    {
        $start = today()->subMonths(4)->startOfMonth();

        foreach ([TreasuryAccount::Cash->value => 500000, TreasuryAccount::Bank->value => 4000000, TreasuryAccount::MobileMoney->value => 150000] as $account => $amount) {
            CashEntry::create([
                'category' => CashEntryCategory::OpeningBalance, 'account' => $account, 'label' => 'Solde au '.$start->format('d/m/Y'),
                'amount' => $amount, 'entry_date' => $start->toDateString(), 'recorded_by' => $admin->id,
            ]);
        }

        foreach (range(3, 0) as $monthsAgo) {
            $month = today()->subMonths($monthsAgo)->startOfMonth();
            $label = $month->translatedFormat('F Y');

            CashEntry::create(['category' => CashEntryCategory::Rent, 'account' => TreasuryAccount::Bank, 'label' => "Loyer du magasin — {$label}", 'amount' => 150000, 'entry_date' => $month->copy()->addDays(4)->toDateString(), 'recorded_by' => $admin->id]);
            CashEntry::create(['category' => CashEntryCategory::Salaries, 'account' => TreasuryAccount::Bank, 'label' => "Salaires — {$label}", 'amount' => 420000, 'entry_date' => min($month->copy()->addDays(27), today())->toDateString(), 'recorded_by' => $admin->id]);
            CashEntry::create(['category' => CashEntryCategory::Utilities, 'account' => TreasuryAccount::MobileMoney, 'label' => "Facture d'électricité — {$label}", 'amount' => 35000, 'entry_date' => $month->copy()->addDays(9)->toDateString(), 'recorded_by' => $admin->id]);
        }

        CashTransfer::create([
            'from_account' => TreasuryAccount::Cash, 'to_account' => TreasuryAccount::Bank, 'amount' => 300000,
            'transferred_at' => today()->subMonth()->toDateString(), 'label' => 'Versement des espèces en banque', 'recorded_by' => $admin->id,
        ]);

        $supplierAccountService->recordPayment([
            'arrival_id' => $arrival->id, 'account' => TreasuryAccount::Bank->value, 'amount' => 1500000,
            'paid_at' => today()->subMonths(3)->toDateString(), 'reference' => 'VIR-'.random_int(10000, 99999),
        ], $admin);
    }

    /**
     * @return list<Product>
     */
    private function seedCatalogue(): array
    {
        $catalogue = [
            'Protection individuelle' => [
                ['GANT-NIT-M', 'Gants d\'examen nitrile non poudrés, taille M', 'boîte de 100', 6500],
                ['GANT-LAT-L', 'Gants d\'examen latex poudrés, taille L', 'boîte de 100', 5000],
                ['GANT-CHIR-75', 'Gants chirurgicaux stériles, taille 7,5', 'boîte de 50 paires', 27500],
                ['MASQ-CHIR-3P', 'Masques chirurgicaux 3 plis type IIR', 'boîte de 50', 3500],
                ['MASQ-FFP2', 'Masques FFP2 sans valve', 'boîte de 20', 12000],
            ],
            'Injection et prélèvement' => [
                ['SER-5ML', 'Seringues 5 ml avec aiguille 21G', 'boîte de 100', 7500],
                ['SER-10ML', 'Seringues 10 ml Luer-Lock', 'boîte de 100', 9500],
                ['AIG-23G', 'Aiguilles hypodermiques 23G', 'boîte de 100', 4000],
                ['TUBE-EDTA', 'Tubes de prélèvement EDTA 4 ml', 'boîte de 100', 14500],
            ],
            'Pansements et compresses' => [
                ['COMP-ST-10', 'Compresses stériles 10 x 10 cm', 'paquet de 50', 3000],
                ['BANDE-VEL-10', 'Bandes Velpeau 10 cm x 4 m', 'carton de 20', 6000],
                ['SPARA-5M', 'Sparadrap micro-perforé 2,5 cm x 5 m', 'boîte de 12', 4800],
                ['PANS-ADH', 'Pansements adhésifs assortis', 'boîte de 100', 2500],
            ],
            'Perfusion' => [
                ['PERF-TUB', 'Perfuseurs à prise d\'air', 'pièce', 450],
                ['CATH-20G', 'Cathéters IV 20G (rose)', 'boîte de 50', 18000],
                ['SER-PHY-500', 'Sérum physiologique 0,9 % 500 ml', 'flacon', 900],
            ],
            'Hygiène et désinfection' => [
                ['GEL-HA-500', 'Gel hydroalcoolique 500 ml', 'flacon', 2800],
                ['ALC-70-1L', 'Alcool à 70° 1 L', 'flacon', 2200],
            ],
            'Imagerie médicale' => [
                ['UPP-110S-SONY', 'Papier thermique Sony UPP-110S', 'rouleau', 9500, ProductType::Sony],
                ['UPP-110S-COMP', 'Papier thermique compatible UPP-110S', 'rouleau', 6000, ProductType::Compatible],
            ],
        ];

        $products = [];

        foreach ($catalogue as $categoryName => $items) {
            $category = Category::create(['name' => $categoryName]);

            foreach ($items as $item) {
                [$reference, $name, $unit, $price] = $item;
                $type = $item[4] ?? null;

                $products[] = $category->products()->create([
                    'type' => $type,
                    'reference' => $reference,
                    'name' => $name,
                    'unit' => $unit,
                    'unit_price' => $price,
                    'alert_threshold' => $type ? 500 : 20,
                    'is_active' => true,
                ]);
            }
        }

        return $products;
    }
}
