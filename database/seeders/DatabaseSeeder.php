<?php

namespace Database\Seeders;

use App\Models\BarberProfile;
use App\Models\BookingSlot;
use App\Models\ProductCategory;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Admin ────────────────────────────────────────────
        $admin = User::create([
            'name'      => 'Admin Hafer',
            'email'     => 'admin@haferbarber.com',
            'phone'     => '081200000001',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        // ─── Barbers ──────────────────────────────────────────
        $barber1 = User::create([
            'name'      => 'Ahmad Hafer',
            'email'     => 'hafer@haferbarber.com',
            'phone'     => '081200000002',
            'password'  => Hash::make('password123'),
            'role'      => 'barber',
            'gender'    => 'male',
            'is_active' => true,
        ]);

        BarberProfile::create([
            'user_id'          => $barber1->id,
            'nickname'         => 'Mas Hafer',
            'bio'              => 'Spesialis fade dan pompadour dengan pengalaman 5 tahun.',
            'experience_years' => 5,
            'specialization'   => 'Fade, Pompadour, Undercut',
            'is_available'     => true,
        ]);

        $barber2 = User::create([
            'name'      => 'Rizky Barber',
            'email'     => 'rizky@haferbarber.com',
            'phone'     => '081200000003',
            'password'  => Hash::make('password123'),
            'role'      => 'barber',
            'gender'    => 'male',
            'is_active' => true,
        ]);

        BarberProfile::create([
            'user_id'          => $barber2->id,
            'nickname'         => 'Mas Rizky',
            'bio'              => 'Spesialis desain rambut kreatif dan coloring.',
            'experience_years' => 3,
            'specialization'   => 'Creative Design, Coloring, Mohawk',
            'is_available'     => true,
        ]);

        // ─── Customer ─────────────────────────────────────────
        User::create([
            'name'      => 'Budi Santoso',
            'email'     => 'budi@example.com',
            'phone'     => '081200000010',
            'password'  => Hash::make('password123'),
            'role'      => 'customer',
            'gender'    => 'male',
            'is_active' => true,
        ]);

        // ─── Jadwal Kerja Barbers (Senin-Sabtu) ───────────────
        foreach ([$barber1->id, $barber2->id] as $barberId) {
            foreach ([1, 2, 3, 4, 5, 6] as $day) { // Mon-Sat
                WorkSchedule::create([
                    'barber_id'   => $barberId,
                    'day_of_week' => $day,
                    'start_time'  => '09:00:00',
                    'end_time'    => '18:00:00',
                    'is_active'   => true,
                ]);
            }
        }

        // ─── Generate Booking Slots (7 hari ke depan) ─────────
        foreach ([$barber1->id, $barber2->id] as $barberId) {
            for ($i = 0; $i < 7; $i++) {
                $date      = now()->addDays($i)->format('Y-m-d');
                $dayOfWeek = (int) date('w', strtotime($date));
                if ($dayOfWeek === 0) continue; // Skip Sunday

                $startHour = 9;
                while ($startHour < 18) {
                    BookingSlot::create([
                        'barber_id'  => $barberId,
                        'slot_date'  => $date,
                        'start_time' => sprintf('%02d:00:00', $startHour),
                        'end_time'   => sprintf('%02d:00:00', $startHour + 1),
                        'status'     => 'available',
                    ]);
                    $startHour++;
                }
            }
        }

        // ─── Service Categories ───────────────────────────────
        $catHaircut = ServiceCategory::create([
            'name'       => 'Haircut',
            'slug'       => 'haircut',
            'icon'       => 'scissors',
            'sort_order' => 1,
            'is_active'  => true,
        ]);

        $catBeard = ServiceCategory::create([
            'name'       => 'Beard & Shave',
            'slug'       => 'beard-shave',
            'icon'       => 'razor',
            'sort_order' => 2,
            'is_active'  => true,
        ]);

        $catTreatment = ServiceCategory::create([
            'name'       => 'Hair Treatment',
            'slug'       => 'hair-treatment',
            'icon'       => 'sparkles',
            'sort_order' => 3,
            'is_active'  => true,
        ]);

        // ─── Services ─────────────────────────────────────────
        $services = [
            ['category_id' => $catHaircut->id,  'name' => 'Reguler Cut',      'price' => 35000,  'duration_minutes' => 30],
            ['category_id' => $catHaircut->id,  'name' => 'Fade Cut',         'price' => 50000,  'duration_minutes' => 45],
            ['category_id' => $catHaircut->id,  'name' => 'Pompadour',        'price' => 60000,  'duration_minutes' => 60],
            ['category_id' => $catHaircut->id,  'name' => 'Undercut',         'price' => 55000,  'duration_minutes' => 50],
            ['category_id' => $catHaircut->id,  'name' => 'Kids Cut (< 12)',  'price' => 30000,  'duration_minutes' => 25],
            ['category_id' => $catBeard->id,    'name' => 'Beard Trim',       'price' => 25000,  'duration_minutes' => 20],
            ['category_id' => $catBeard->id,    'name' => 'Shaving',          'price' => 30000,  'duration_minutes' => 25],
            ['category_id' => $catBeard->id,    'name' => 'Beard Styling',    'price' => 40000,  'duration_minutes' => 30],
            ['category_id' => $catTreatment->id,'name' => 'Hair Wash',        'price' => 20000,  'duration_minutes' => 15],
            ['category_id' => $catTreatment->id,'name' => 'Creambath',        'price' => 75000,  'duration_minutes' => 60],
            ['category_id' => $catTreatment->id,'name' => 'Hair Mask',        'price' => 85000,  'duration_minutes' => 60],
            ['category_id' => $catTreatment->id,'name' => 'Coloring',         'price' => 150000, 'duration_minutes' => 90],
        ];

        foreach ($services as $index => $service) {
            \App\Models\Service::create(array_merge($service, [
                'slug'       => \Illuminate\Support\Str::slug($service['name']) . '-' . ($index + 1),
                'is_active'  => true,
                'sort_order' => $index + 1,
            ]));
        }

        // ─── Product Categories ───────────────────────────────
        $catParfum = ProductCategory::create([
            'name'       => 'Parfum',
            'slug'       => 'parfum',
            'icon'       => 'spray-can',
            'sort_order' => 1,
            'is_active'  => true,
        ]);

        $catPomade = ProductCategory::create([
            'name'       => 'Pomade & Hair Wax',
            'slug'       => 'pomade-hair-wax',
            'icon'       => 'jar',
            'sort_order' => 2,
            'is_active'  => true,
        ]);

        $catMinyak = ProductCategory::create([
            'name'       => 'Minyak Rambut',
            'slug'       => 'minyak-rambut',
            'icon'       => 'droplets',
            'sort_order' => 3,
            'is_active'  => true,
        ]);

        $catShampoo = ProductCategory::create([
            'name'       => 'Shampoo & Conditioner',
            'slug'       => 'shampoo-conditioner',
            'icon'       => 'bottle',
            'sort_order' => 4,
            'is_active'  => true,
        ]);

        // ─── Products ─────────────────────────────────────────
        $products = [
            ['category_id' => $catParfum->id,  'name' => 'Parfum Oud Hafer Edition',   'brand' => 'Hafer',   'price' => 150000, 'stock' => 50,  'unit' => 'botol', 'weight_gram' => 100, 'is_featured' => true],
            ['category_id' => $catParfum->id,  'name' => 'Parfum Fresh Citrus',         'brand' => 'Hafer',   'price' => 120000, 'stock' => 30,  'unit' => 'botol', 'weight_gram' => 100],
            ['category_id' => $catPomade->id,  'name' => 'Pomade Strong Hold',          'brand' => 'Suavecito','price' => 85000,  'stock' => 100, 'unit' => 'pcs',   'weight_gram' => 150, 'is_featured' => true],
            ['category_id' => $catPomade->id,  'name' => 'Hair Wax Matte Finish',       'brand' => 'Gatsby',  'price' => 45000,  'stock' => 80,  'unit' => 'pcs',   'weight_gram' => 75],
            ['category_id' => $catPomade->id,  'name' => 'Clay Pomade Natural Look',    'brand' => 'Johnny B','price' => 95000,  'stock' => 60,  'unit' => 'pcs',   'weight_gram' => 100],
            ['category_id' => $catMinyak->id,  'name' => 'Minyak Kemiri Murni 100ml',   'brand' => 'Nusantara','price' => 35000, 'stock' => 120, 'unit' => 'botol', 'weight_gram' => 120],
            ['category_id' => $catMinyak->id,  'name' => 'Hair Serum Anti Frizz',       'brand' => 'Makarizo','price' => 55000,  'stock' => 70,  'unit' => 'botol', 'weight_gram' => 80],
            ['category_id' => $catMinyak->id,  'name' => 'Coconut Oil Hair Treatmen',   'brand' => 'Wardah',  'price' => 40000,  'stock' => 90,  'unit' => 'botol', 'weight_gram' => 100, 'is_featured' => true],
            ['category_id' => $catShampoo->id, 'name' => 'Shampoo For Men Anti Dandruff','brand' => 'Head & Shoulders','price' => 35000,'stock' => 150,'unit' => 'botol','weight_gram' => 170],
            ['category_id' => $catShampoo->id, 'name' => 'Conditioner Men Moisture',    'brand' => 'Dove Men','price' => 42000,  'stock' => 100, 'unit' => 'botol', 'weight_gram' => 160],
        ];

        foreach ($products as $index => $product) {
            \App\Models\Product::create(array_merge($product, [
                'slug'        => \Illuminate\Support\Str::slug($product['name']) . '-' . ($index + 1),
                'sku'         => 'HFR-PRD-' . str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                'is_active'   => true,
                'is_featured' => $product['is_featured'] ?? false,
                'sort_order'  => $index + 1,
            ]));
        }

        $this->command->info('✅ Hafer Barber Shop seeded successfully!');
        $this->command->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin',    'admin@haferbarber.com', 'password123'],
                ['Barber 1', 'hafer@haferbarber.com', 'password123'],
                ['Barber 2', 'rizky@haferbarber.com', 'password123'],
                ['Customer', 'budi@example.com',      'password123'],
            ]
        );
    }
}
