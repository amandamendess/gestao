<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate([
            'usu_email' => 'admin@erp.test',
        ], [
            'usu_name' => 'Administrador',
            'usu_password' => 'password',
            'usu_cpf' => '00000000000',
            'usu_status' => 1,
            'usu_date_created' => now(),
        ]);

    }
}
