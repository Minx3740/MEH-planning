<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityCategorySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $category = ActivityCategory::firstOrCreate(
                [
                    'direction_id' => null,
                    'name' => 'Sans catégorie',
                ],
                [
                    'description' => 'Catégorie système utilisée lorsqu’aucune catégorie particulière n’est sélectionnée.',
                    'color' => '#97a5b9ce',
                    'is_active' => true,
                    'is_system' => true,
                ]
            );

            // Garantit les propriétés de la catégorie système.
            $category->update([
                'description' => 'Catégorie système utilisée lorsqu’aucune catégorie particulière n’est sélectionnée.',
                'color' => '#97a5b9ce',
                'is_active' => true,
                'is_system' => true,
            ]);

            // Associe les activités qui n'ont pas encore de catégorie.
            Activity::whereNull('category_id')->update([
                'category_id' => $category->id,
            ]);
        });
    }
}
