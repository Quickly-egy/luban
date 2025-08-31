<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Feature;

class FeatureSeeder extends Seeder
{
    public function run()
    {
        $features = [
            [
                'title' => 'إرجاع مجاني',
                'subtitle' => 'خلال 30 يوم',
                'icon' => 'return-icon',
                'order' => 1,
                'active' => true,
            ],
            [
                'title' => 'دعم 24/7',
                'subtitle' => 'خدمة عملاء متميزة',
                'icon' => 'support-icon',
                'order' => 2,
                'active' => true,
            ],
            [
                'title' => 'ضمان الجودة',
                'subtitle' => 'منتجات طبيعية 100%',
                'icon' => 'quality-icon',
                'order' => 3,
                'active' => true,
            ],
            [
                'title' => 'شحن مجاني',
                'subtitle' => 'للطلبات أكثر من 100 ريال',
                'icon' => 'shipping-icon',
                'order' => 4,
                'active' => true,
            ],
        ];

        foreach ($features as $feature) {
            Feature::create($feature);
        }
    }
} 