<?php

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            'title'            => 'fa-pencil',
            'description'      => 'fa-file',
            'images'           => 'fa-picture-o',
            'tags'             => 'fa-tags',
            'product_type'     => 'fa-sliders',
            'variants'         => 'fa-folder-open',
            'vendor'           => 'fa-user',
            'background_color' => '#f7aa77',
        ];

        foreach ($data as $key => $value) {
            Setting::firstOrCreate([
                'key'   => $key,
                'value' => $value,
            ]);
        }
    }
}
