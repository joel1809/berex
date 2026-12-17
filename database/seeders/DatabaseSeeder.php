<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * The administrator account and the data taken over from the previous application:
     * customers, types of charges and beneficiaries. No demo data is seeded.
     * The account uses the password "password": change it after the first sign-in.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Administrateur Berex', 'email' => 'admin@berex.test']);

        $this->call([CustomerSeeder::class, ExpenseTypeSeeder::class, BeneficiarySeeder::class]);

        $this->command?->info("Compte administrateur (mot de passe : password, à changer) : {$admin->email}");
    }
}
