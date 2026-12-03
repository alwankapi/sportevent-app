<?php

namespace Database\Seeders;

use App\Models\Sport;
use Illuminate\Database\Seeder;

class CoreMasterSeeder extends Seeder
{
    public function run(): void
    {
        $sports = [
            ['code' => 'football', 'name' => 'Sepak Bola', 'scoring_model' => 'goal_based', 'description' => 'Sepak bola 11 pemain.'],
            ['code' => 'futsal', 'name' => 'Futsal', 'scoring_model' => 'goal_based', 'description' => 'Futsal 5 pemain indoor.'],
            ['code' => 'volleyball', 'name' => 'Bola Voli', 'scoring_model' => 'set_based', 'description' => 'Bola voli 6 pemain.'],
        ];
        foreach ($sports as $sport) {
            Sport::firstOrCreate(['code' => $sport['code']], array_merge($sport, ['is_active' => true]));
        }
    }
}
