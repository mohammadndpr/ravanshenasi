<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'مشاورهٔ فردی',
            'روابط و خانواده',
            'کودک و نوجوان',
            'اضطراب و استرس',
            'رشد فردی',
        ] as $name) {
            DB::table('specialties')->updateOrInsert(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }
}
