<?php

namespace Database\Seeders;

use App\Enums\CustomerType;
use App\Models\Customer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * The real customers taken over from the previous application (active ones only, deleted ones are left out).
 * Safe to run again: a customer whose name already exists is left untouched.
 */
class CustomerSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach ($this->customers() as [$type, $name, $phone, $createdAt]) {
            $customer = Customer::query()->firstOrNew(['name' => $name]);

            if ($customer->exists) {
                continue;
            }

            $customer->forceFill([
                'type' => $type,
                'phone' => $phone,
                'is_active' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }
    }

    /**
     * @return list<array{0: CustomerType, 1: string, 2: string|null, 3: string}>
     */
    private function customers(): array
    {
        return [
            [CustomerType::Clinic, 'HOPITAL PORT BOUET 2', null, '2026-02-10 22:05:44'],
            [CustomerType::Doctor, 'Dr ODIENNE', null, '2026-02-10 22:09:22'],
            [CustomerType::Clinic, 'CLINIQUE AZALEE', null, '2026-02-10 22:12:38'],
            [CustomerType::Clinic, 'GCMRA', '0779625986', '2026-02-10 22:21:22'],
            [CustomerType::Doctor, 'DR BOUAKE', '0757438501', '2026-02-10 22:26:42'],
            [CustomerType::Doctor, 'DR OUASSAKARA', '0546276416', '2026-02-10 22:30:32'],
            [CustomerType::Doctor, 'DR AGBAN', '0707558586', '2026-02-10 22:35:16'],
            [CustomerType::Clinic, 'CLINIQUE LA GUARDIA', null, '2026-02-10 22:37:46'],
            [CustomerType::Clinic, 'POLYCLINIQUE AVICENNES', '0172447615', '2026-02-10 22:41:36'],
            [CustomerType::Clinic, 'CLINIQUE MEDICAL AVENUE CAZA', '0707506414', '2026-02-10 22:46:45'],
            [CustomerType::Doctor, 'DR MAN', '0709083228', '2026-02-10 22:50:11'],
            [CustomerType::Clinic, 'SIPOREX', '0749531720', '2026-02-11 18:39:10'],
            [CustomerType::Clinic, 'HOPTAL MILITAIRE D ABIDJAN', null, '2026-02-11 18:43:40'],
            [CustomerType::Clinic, 'CENTRE MEDICAL JERICHO', null, '2026-02-11 18:45:21'],
            [CustomerType::Clinic, 'CENTRE MEDICAL MAMI ADJOUA', null, '2026-02-11 18:47:47'],
            [CustomerType::Clinic, 'BLEU MARINE', null, '2026-02-11 18:49:42'],
            [CustomerType::Clinic, 'CSU GESCO', '0140728722', '2026-02-11 18:57:49'],
            [CustomerType::Doctor, 'DR ABO GESCO', '0708579559', '2026-02-11 19:00:00'],
            [CustomerType::Clinic, 'HOPITAL GENERAL MACORY', null, '2026-02-11 19:03:06'],
            [CustomerType::Doctor, 'SANS FRONTIERE', '0707213671', '2026-02-11 19:05:32'],
            [CustomerType::Individual, 'TIKEN DJA', '0708589603', '2026-02-11 21:34:19'],
            [CustomerType::Individual, 'HGAN6', '0758255082', '2026-02-11 21:49:12'],
            [CustomerType::Clinic, 'HOPITAL GENERAL KOUMASSI', '0707605151', '2026-02-11 21:52:13'],
            [CustomerType::Clinic, 'MEAGUI', '0747438889', '2026-02-11 21:54:48'],
            [CustomerType::Clinic, 'HOPITAL DES SOEURS MAROC', '0708972113', '2026-02-11 21:58:26'],
            [CustomerType::Individual, 'ECHO AMIE', '0748145786', '2026-02-11 22:06:34'],
            [CustomerType::Clinic, 'AIME TON PROCHAIN', '0758069291', '2026-02-11 22:17:11'],
            [CustomerType::Clinic, 'CLINIQUE HOPE', '0789704481', '2026-02-11 22:20:18'],
            [CustomerType::Clinic, 'CEPREF YOP', '0748087920', '2026-02-11 22:23:19'],
            [CustomerType::Doctor, 'DR BASSAM', null, '2026-02-25 21:35:05'],
            [CustomerType::Individual, 'MISS KOUAME', '0708259893', '2026-02-25 21:38:10'],
            [CustomerType::Doctor, 'DR OUATTARA', '0708510832', '2026-02-25 21:43:07'],
            [CustomerType::Doctor, 'DR SEGUELA', '0153412744', '2026-02-25 21:44:40'],
            [CustomerType::Doctor, 'DR BANGOLO', '0779635091', '2026-02-25 21:47:44'],
            [CustomerType::Clinic, 'EL RAPHA', null, '2026-02-25 21:50:58'],
            [CustomerType::Clinic, 'FSU AGUOETO PK18', null, '2026-02-25 22:28:57'],
            [CustomerType::Clinic, 'FSU KENNEDY', null, '2026-03-04 21:18:11'],
            [CustomerType::Individual, 'ELITE MEDICAL', null, '2026-03-04 21:39:23'],
            [CustomerType::Doctor, 'Le Secours', null, '2026-03-04 22:02:16'],
            [CustomerType::Clinic, 'Coopec ananeraie', null, '2026-03-04 22:03:11'],
            [CustomerType::Clinic, 'CLINIQUE ANNAELLE', null, '2026-03-04 22:16:47'],
            [CustomerType::Clinic, 'CLINIQUE NDOTRE', null, '2026-03-04 22:17:25'],
            [CustomerType::Clinic, 'FSU ABOBO BAOULE', null, '2026-03-04 22:17:52'],
            [CustomerType::Doctor, 'DR NOUVEAU CHU ANGRE', null, '2026-03-04 22:18:44'],
            [CustomerType::Clinic, 'CLINIQUE PLURIEL', null, '2026-03-04 22:19:06'],
            [CustomerType::Doctor, 'DR ABO AGBOVILLE', null, '2026-03-04 22:20:14'],
            [CustomerType::Clinic, 'CLINIQUE THERESA', null, '2026-03-04 22:21:40'],
            [CustomerType::Clinic, 'DR TRAORE TYPE 1', null, '2026-03-04 22:22:49'],
            [CustomerType::Clinic, 'FSU TAFERE', null, '2026-03-04 22:24:00'],
            [CustomerType::Individual, 'CONSTANT', null, '2026-03-04 22:24:36'],
            [CustomerType::Individual, 'ECHO WILLIASVILLE', null, '2026-03-04 22:27:40'],
            [CustomerType::Clinic, 'CLINIQUE DALOA', null, '2026-03-04 22:28:33'],
            [CustomerType::Doctor, 'DR BUYO', null, '2026-03-04 22:30:19'],
            [CustomerType::Clinic, 'CLINIQUE EMS', null, '2026-03-04 22:31:01'],
            [CustomerType::Clinic, 'CLINIQUE RHEMA', null, '2026-03-04 22:31:30'],
            [CustomerType::Clinic, 'HOPITAL GENERAL ADJAME', null, '2026-03-04 22:32:28'],
            [CustomerType::Clinic, 'HOPITAL MILITAIRE ABIDJAN', null, '2026-03-04 22:48:24'],
            [CustomerType::Individual, 'ECHO AKA', null, '2026-03-05 23:05:22'],
            [CustomerType::Clinic, 'FSU OUASSAKARA', null, '2026-03-06 22:29:59'],
            [CustomerType::Individual, 'ECHO WILLIAMSVILLE', null, '2026-03-09 16:35:53'],
            [CustomerType::Clinic, 'ECHO BANCO', null, '2026-03-09 17:08:37'],
            [CustomerType::Doctor, 'DR DIABATE', null, '2026-03-10 19:55:41'],
            [CustomerType::Clinic, 'ECHO LYMA', null, '2026-03-16 21:18:58'],
            [CustomerType::Clinic, 'RHEMA', null, '2026-03-17 21:41:49'],
            [CustomerType::Clinic, 'AZUR', null, '2026-03-17 21:42:38'],
            [CustomerType::Clinic, 'CLINIQUE SILOE', '0708855365', '2026-03-19 21:11:47'],
            [CustomerType::Clinic, 'CLINIQUE LES BLEUETS', '0505736487', '2026-03-30 23:06:11'],
        ];
    }
}
