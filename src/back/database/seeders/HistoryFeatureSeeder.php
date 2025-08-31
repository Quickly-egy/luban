<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\HistoryFeature;

class HistoryFeatureSeeder extends Seeder
{
    public function run()
    {
        $features = [
            [
                'title' => 'لبان عماني أصيل 100%',
                'description' => 'نحن نقدم أجود أنواع اللبان العماني الأصيل',
                'icon' => 'authentic-icon',
                'has_checkmark' => true,
                'order' => 1,
                'active' => true,
            ],
            [
                'title' => 'منتجات طبيعية بدون إضافات',
                'description' => 'نضمن لكم منتجات طبيعية خالية من أي إضافات صناعية',
                'icon' => 'natural-icon',
                'has_checkmark' => true,
                'order' => 2,
                'active' => true,
            ],
            [
                'title' => 'شحن سريع وآمن',
                'description' => 'نوفر خدمة شحن سريعة وآمنة لجميع طلباتكم',
                'icon' => 'shipping-icon',
                'has_checkmark' => true,
                'order' => 3,
                'active' => true,
            ],
            [
                'title' => 'ضمان الجودة والرضا',
                'description' => 'نضمن لكم أعلى معايير الجودة ورضا العملاء',
                'icon' => 'quality-icon',
                'has_checkmark' => true,
                'order' => 4,
                'active' => true,
            ],
        ];

        foreach ($features as $feature) {
            HistoryFeature::create($feature);
        }
    }
} 