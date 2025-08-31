<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Statistic;

class StatisticSeeder extends Seeder
{
    public function run()
    {
        $statistics = [
            [
                'title' => 'رضا العملاء',
                'value' => '99%',
                'icon' => 'satisfaction-icon',
                'order' => 1,
                'active' => true,
            ],
            [
                'title' => 'سنة خبرة',
                'value' => '+25',
                'icon' => 'experience-icon',
                'order' => 2,
                'active' => true,
            ],
            [
                'title' => 'دولة',
                'value' => '+50',
                'icon' => 'countries-icon',
                'order' => 3,
                'active' => true,
            ],
            [
                'title' => 'عميل سعيد',
                'value' => '+100K',
                'icon' => 'customers-icon',
                'order' => 4,
                'active' => true,
            ],
        ];

        foreach ($statistics as $statistic) {
            Statistic::create($statistic);
        }
    }
} 