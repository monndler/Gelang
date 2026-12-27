<?php

namespace Database\Seeders;

use App\Models\Organizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GelangSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organizer::firstOrNew(['slug' => 'kolektif-nada']);
        $org->forceFill([
            'name' => 'Kolektif Nada Jakarta', 'status' => 'active', 'pic_name' => 'Admin',
            'contact_phone' => '081200000000', 'contact_email' => 'panitia@example.test',
        ])->save();

        $data = [
            ['Surya & Angin Malam', 'Istora Senayan', 'Jakarta', '2027-05-15', 350000, 0],
            ['Rima Kota', 'Gedung Kesenian', 'Bandung', '2027-06-12', 280000, 100],
            ['Kabar Hujan', 'Taman Budaya', 'Yogyakarta', '2027-06-26', 195000, 450],
            ['Nada Senja', 'Basket Hall Senayan', 'Jakarta', '2027-07-10', 420000, 0],
            ['Gelombang Timur', 'Balai Pemuda', 'Surabaya', '2027-07-24', 225000, 500],
        ];

        foreach ($data as [$title, $venueName, $city, $date, $price, $sold]) {
            $venue = $org->venues()->firstOrCreate(['name' => $venueName], ['address' => "$venueName, $city", 'city' => $city]);
            $start = "$date 12:30:00"; // UTC = 19.30 WIB
            $concert = $org->concerts()->firstOrCreate(['slug' => Str::slug($title)], [
                'venue_id' => $venue->id, 'title' => $title, 'artist' => $title,
                'doors_open_at' => "$date 10:30:00", 'starts_at' => $start,
                'sales_start_at' => now(), 'sales_end_at' => $start, 'status' => 'published',
            ]);
            $category = $concert->categories()->firstOrCreate(['name' => 'Festival'], ['type' => 'standing', 'price' => $price, 'quota' => 500]);
            $category->forceFill(['sold' => $sold])->save();
        }
    }
}
