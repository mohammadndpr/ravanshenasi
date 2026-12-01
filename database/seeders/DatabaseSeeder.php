<?php

namespace Database\\Seeders;

use Illuminate\\Database\\Seeder;
use Illuminate\\Support\\Facades\\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['individual-counseling', 'مشاورهٔ فردی'],
            ['relationships-family', 'روابط و خانواده'],
            ['children-adolescents', 'کودک و نوجوان'],
            ['anxiety-stress', 'اضطراب و استرس'],
            ['personal-growth', 'رشد فردی'],
        ] as [$slug, $name]) {
            DB::table('specialties')->updateOrInsert(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }
}
