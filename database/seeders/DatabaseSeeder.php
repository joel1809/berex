<?php

namespace Database\Seeders;

use App\Enums\CashEntryCategory;
use App\Enums\ProductType;
use App\Enums\TreasuryAccount;
use App\Models\Arrival;
use App\Models\Beneficiary;
use App\Models\CashEntry;
use App\Models\CashTransfer;
use App\Models\Category;
use App\Models\ExpenseType;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ArrivalService;
use App\Services\StockService;
use App\Services\SupplierAccountService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo staff, a Sony ultrasound consumables catalogue, arrivals, lots and accounting, plus the real customers, types of charges and beneficiaries of the previous application.
     * No order is seeded. Staff accounts use the password "password"; customers have no account.
     */
    public function run(StockService $stockService, ArrivalService $arrivalService, SupplierAccountService $supplierAccountService): void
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

        $this->call([CustomerSeeder::class, ExpenseTypeSeeder::class, BeneficiarySeeder::class]);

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

        $rent = ExpenseType::query()->where('name', 'Loyer du magasin')->sole();
        $salaries = ExpenseType::query()->where('name', 'Salaires')->sole();
        $charges = ExpenseType::query()->where('name', 'Charges')->sole();
        $landlord = Beneficiary::query()->where('name', 'Propriétaire Magasin')->sole();

        foreach (range(3, 0) as $monthsAgo) {
            $month = today()->subMonths($monthsAgo)->startOfMonth();
            $label = $month->translatedFormat('F Y');

            CashEntry::create(['category' => $rent->category, 'expense_type_id' => $rent->id, 'beneficiary_id' => $landlord->id, 'account' => TreasuryAccount::Bank, 'label' => "Loyer du magasin — {$label}", 'amount' => 150000, 'entry_date' => $month->copy()->addDays(4)->toDateString(), 'recorded_by' => $admin->id]);
            CashEntry::create(['category' => $salaries->category, 'expense_type_id' => $salaries->id, 'account' => TreasuryAccount::Bank, 'label' => "Salaires — {$label}", 'amount' => 420000, 'entry_date' => min($month->copy()->addDays(27), today())->toDateString(), 'recorded_by' => $admin->id]);
            CashEntry::create(['category' => $charges->category, 'expense_type_id' => $charges->id, 'account' => TreasuryAccount::MobileMoney, 'label' => "Facture d'électricité — {$label}", 'amount' => 35000, 'entry_date' => $month->copy()->addDays(9)->toDateString(), 'recorded_by' => $admin->id]);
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
     * Catalogue limited to consumables for Sony ultrasound printers: genuine Sony references and their compatible alternatives.
     *
     * @return list<Product>
     */
    private function seedCatalogue(): array
    {
        $catalogue = [
            'Papier thermique 110 mm' => [
                'description' => 'Rouleaux noir et blanc pour imprimantes vidéo d\'échographie Sony UP-897MD, UP-X898MD et UP-D898MD.',
                'products' => [
                    ['UPP-110S', 'Papier thermique Sony UPP-110S standard, 110 mm x 20 m', 'rouleau', 9500, ProductType::Sony],
                    ['UPP-110S-COMP', 'Papier thermique compatible UPP-110S, 110 mm x 20 m', 'rouleau', 6000, ProductType::Compatible],
                    ['UPP-110HG', 'Papier thermique Sony UPP-110HG haute brillance, 110 mm x 18 m', 'rouleau', 12500, ProductType::Sony],
                    ['UPP-110HG-COMP', 'Papier thermique compatible UPP-110HG haute brillance, 110 mm x 18 m', 'rouleau', 8000, ProductType::Compatible],
                    ['UPP-110HD', 'Papier thermique Sony UPP-110HD haute densité, 110 mm x 20 m', 'rouleau', 13500, ProductType::Sony],
                    ['UPP-110HD-COMP', 'Papier thermique compatible UPP-110HD haute densité, 110 mm x 20 m', 'rouleau', 8500, ProductType::Compatible],
                    ['UPP-110HA', 'Papier thermique Sony UPP-110HA haute qualité, 110 mm x 20 m', 'rouleau', 11000, ProductType::Sony],
                ],
            ],
            'Papier thermique 210 mm' => [
                'description' => 'Rouleaux grand format pour imprimantes Sony UP-970AD, UP-990AD et UP-991AD.',
                'products' => [
                    ['UPP-210SE', 'Papier thermique Sony UPP-210SE standard, 210 mm x 25 m', 'rouleau', 24000, ProductType::Sony],
                    ['UPP-210SE-COMP', 'Papier thermique compatible UPP-210SE, 210 mm x 25 m', 'rouleau', 16000, ProductType::Compatible],
                    ['UPP-210HD', 'Papier thermique Sony UPP-210HD haute densité, 210 mm x 25 m', 'rouleau', 29000, ProductType::Sony],
                ],
            ],
            'Papier thermique 84 mm' => [
                'description' => 'Rouleaux petit format pour imprimantes Sony UP-711MD et UP-D711MD.',
                'products' => [
                    ['UPP-84S', 'Papier thermique Sony UPP-84S standard, 84 mm x 13,5 m', 'rouleau', 7500, ProductType::Sony],
                    ['UPP-84S-COMP', 'Papier thermique compatible UPP-84S, 84 mm x 13,5 m', 'rouleau', 4500, ProductType::Compatible],
                    ['UPP-84HG', 'Papier thermique Sony UPP-84HG haute brillance, 84 mm', 'rouleau', 9000, ProductType::Sony],
                ],
            ],
            'Film thermique bleu' => [
                'description' => 'Films transparents pour négatoscope, imprimantes Sony UP-971AD, UP-991AD et UP-DF500.',
                'products' => [
                    ['UPT-517BL', 'Film thermique bleu Sony UPT-517BL, 8 x 10 pouces', 'boîte', 145000, ProductType::Sony],
                    ['UPT-210BL', 'Film thermique bleu Sony UPT-210BL, format A4', 'boîte', 155000, ProductType::Sony],
                ],
            ],
            'Kits d\'impression couleur' => [
                'description' => 'Rubans et papier pour imprimantes couleur Sony UP-D23MD, UP-D25MD et UP-55MD.',
                'products' => [
                    ['UPC-21S', 'Kit d\'impression couleur Sony UPC-21S, petit format', 'carton de 320 tirages', 48000, ProductType::Sony],
                    ['UPC-21S-COMP', 'Kit d\'impression couleur compatible UPC-21S, petit format', 'carton de 320 tirages', 32000, ProductType::Compatible],
                    ['UPC-21L', 'Kit d\'impression couleur Sony UPC-21L, grand format', 'carton de 200 tirages', 52000, ProductType::Sony],
                    ['UPC-21L-COMP', 'Kit d\'impression couleur compatible UPC-21L, grand format', 'carton de 200 tirages', 35000, ProductType::Compatible],
                    ['UPC-55', 'Kit d\'impression couleur Sony UPC-55', 'carton', 58000, ProductType::Sony],
                ],
            ],
        ];

        $products = [];
        $rollAlertThreshold = Setting::rollAlertThreshold();

        foreach ($catalogue as $categoryName => $data) {
            $category = Category::create(['name' => $categoryName, 'description' => $data['description']]);

            foreach ($data['products'] as [$reference, $name, $unit, $price, $type]) {
                $products[] = $category->products()->create([
                    'type' => $type,
                    'reference' => $reference,
                    'name' => $name,
                    'unit' => $unit,
                    'unit_price' => $price,
                    'alert_threshold' => in_array($unit, Product::ROLL_UNITS, true) ? $rollAlertThreshold : 10,
                    'is_active' => true,
                ]);
            }
        }

        return $products;
    }
}
