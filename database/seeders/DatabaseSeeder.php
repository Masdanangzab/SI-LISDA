<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Data dasar yang aman untuk produksi. Data contoh ada di DemoSeeder dan harus dipanggil sendiri. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([WilayahTanbuSeeder::class, IpmSeeder::class, EducationSeeder::class]);
    }
}
