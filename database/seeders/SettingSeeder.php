<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'store_name', 'value' => 'thrift_topia8000', 'group' => 'store'],
            ['key' => 'store_tagline', 'value' => 'Curated One-of-One Preloved Finds Shipped Nationwide', 'group' => 'store'],
            ['key' => 'free_shipping_threshold', 'value' => '3500', 'group' => 'shipping'],
            ['key' => 'contact_email', 'value' => 'hello@ukaystore.local', 'group' => 'contact'],
            ['key' => 'contact_phone', 'value' => '+63 917 123 4567', 'group' => 'contact'],
            ['key' => 'store_address', 'value' => 'Quezon City, Metro Manila, Philippines', 'group' => 'contact'],
            ['key' => 'instagram_url', 'value' => 'https://instagram.com', 'group' => 'social'],
            ['key' => 'facebook_url', 'value' => 'https://facebook.com', 'group' => 'social'],
            ['key' => 'tiktok_url', 'value' => 'https://tiktok.com', 'group' => 'social'],
            ['key' => 'store_policy_summary', 'value' => 'All ukay-ukay items are preloved, washed, and one-of-one unless stated otherwise. Please check measurements before checkout. Returns accepted within 7 days for wrong or undisclosed major damage.', 'group' => 'policy'],
        ];

        foreach ($defaults as $setting) {
            Setting::query()->updateOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'group' => $setting['group']]
            );
        }
    }
}
