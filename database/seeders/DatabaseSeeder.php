<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * The administrator account and the data taken over from the previous application:
     * customers, types of charges and beneficiaries. No demo data is seeded.
     * The account gets a random password, shown only once; it is left alone when an administrator already exists.
     */
    public function run(): void
    {
        $this->call([CustomerSeeder::class, ExpenseTypeSeeder::class, BeneficiarySeeder::class]);

        if (User::query()->where('role', UserRole::Admin)->exists()) {
            return;
        }

        $password = Str::password(16, symbols: false);
        $admin = User::query()->create([
            'name' => 'Administrateur Berex', 'email' => 'admin@berex.test', 'password' => $password, 'role' => UserRole::Admin, 'is_active' => true,
        ]);

        $this->command?->warn("Compte administrateur : {$admin->email} — mot de passe à noter maintenant : {$password}");
    }
}
