<?php

namespace Database\Seeders;

use App\Models\HeroSection;
use Illuminate\Database\Seeder;

class HeroSectionSeeder extends Seeder
{
    public function run()
    {
        // First (Active) Hero Section
        HeroSection::create([
            'title' => 'ابدأ رحلتك مع لبان الغزال اليوم',
            'subtitle' => 'اكتشف عالم اللبان العماني الأصيل واستمتع بتجربة تسوق استثنائية',
            'shop_button_text' => 'تسوق الآن',
            'shop_button_link' => '/shop',
            'contact_button_text' => 'تواصل معنا',
            'contact_button_link' => '/contact',
            'active' => true
        ]);

        // Alternative Hero Section (Inactive)
        HeroSection::create([
            'title' => 'أجود أنواع اللبان العماني',
            'subtitle' => 'نقدم لكم أفضل وأنقى أنواع اللبان العماني من مزارع ظفار المعروفة بجودتها العالية',
            'shop_button_text' => 'اكتشف منتجاتنا',
            'shop_button_link' => '/products',
            'contact_button_text' => 'استفسر الآن',
            'contact_button_link' => '/contact',
            'active' => false
        ]);

        // Special Offer Hero Section (Inactive)
        HeroSection::create([
            'title' => 'عروض موسم الصيف',
            'subtitle' => 'استمتع بخصومات حصرية تصل إلى 25% على جميع منتجات اللبان الفاخر',
            'shop_button_text' => 'تسوق العروض',
            'shop_button_link' => '/offers',
            'contact_button_text' => 'اعرف المزيد',
            'contact_button_link' => '/about-offers',
            'active' => false
        ]);
    }
} 