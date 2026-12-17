<?php

namespace Database\Seeders;

use App\Enums\BeneficiaryType;
use App\Models\Beneficiary;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * The beneficiaries taken over from the previous application (active ones only).
 * Safe to run again: a beneficiary whose name already exists is left untouched.
 */
class BeneficiarySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach ($this->beneficiaries() as [$name, $type, $createdAt]) {
            $beneficiary = Beneficiary::query()->firstOrNew(['name' => $name]);

            if ($beneficiary->exists) {
                continue;
            }

            $beneficiary->forceFill([
                'type' => $type,
                'is_active' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }
    }

    /**
     * @return list<array{0: string, 1: BeneficiaryType, 2: string}>
     */
    private function beneficiaries(): array
    {
        return [
            ['Transporteur/Livreur, etc', BeneficiaryType::Other, '2026-01-29 02:17:56'],
            ['Autre fournisseur', BeneficiaryType::Supplier, '2026-01-29 02:18:18'],
            ['Parents', BeneficiaryType::Family, '2026-01-29 02:18:33'],
            ['Propriétaire Magasin', BeneficiaryType::Other, '2026-01-30 00:39:35'],
            ['KONE', BeneficiaryType::Other, '2026-02-08 04:48:30'],
            ['Isaac', BeneficiaryType::Employee, '2026-02-14 20:56:28'],
            ['Dimitri', BeneficiaryType::Employee, '2026-02-14 20:57:00'],
            ['Koffi Wilfried', BeneficiaryType::Employee, '2026-02-14 20:57:21'],
            ['Richmond', BeneficiaryType::Supplier, '2026-02-14 20:59:15'],
            ['Papa', BeneficiaryType::Other, '2026-02-14 20:59:29'],
            ['Ariel', BeneficiaryType::Other, '2026-02-14 20:59:37'],
            ['Maman', BeneficiaryType::Other, '2026-02-14 20:59:48'],
            ['Osée', BeneficiaryType::Employee, '2026-02-14 20:59:55'],
            ['Direction des impôts', BeneficiaryType::Other, '2026-02-14 21:24:37'],
            ['ETAT', BeneficiaryType::Other, '2026-03-12 00:46:37'],
        ];
    }
}
