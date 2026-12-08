<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get or create a customer user
        $customer = User::firstOrCreate(
            ['email' => 'customer@lowkey.test'],
            [
                'name' => 'Rizky',
                'password' => bcrypt('password'),
                'role' => 'customer',
            ]
        );

        // Get or create admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@lowkey.test'],
            [
                'name' => 'Administrator',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );

        // Get completed reservations for the customer
        $reservations = Reservation::where('user_id', $customer->id)
            ->where('status', 'selesai')
            ->get();

        if ($reservations->isEmpty()) {
            // Create a completed reservation for seeding reviews
            $reservation = Reservation::factory()->create([
                'user_id' => $customer->id,
                'status' => 'selesai',
                'event_date' => now()->subDays(30),
            ]);
            $reservations = collect([$reservation]);
        }

        $reviewsData = [
            [
                'rating' => 5,
                'comment' => 'Tim Lowkey Decoration sangat detail dan profesional. Kami memilih Paket Gold untuk resepsi kami, hasilnya terlihat sangat mewah dan elegan. Bunga-bunganya fresh import, tata letaknya rapi, dan pencahayaan sangat mendukung suasana. Keluarga besar kami sangat menikmati setiap momen acaranya. Terima kasih banyak!',
            ],
            [
                'rating' => 5,
                'comment' => 'Paket Silver sangat cocok untuk lamaran kami di rumah. Timnya ramah, sangat tanggap terhadap request kami, dan hasil dekorasinya melebihi ekspektasi. Terlihat seperti dekorasi hotel berbintang. Harganya pun terjangkau untuk kualitas seperti ini. Highly recommended!',
            ],
            [
                'rating' => 4,
                'comment' => 'Secara keseluruhan puas dengan pelayanannya. Tim datang tepat waktu, dekorasi sesuai konsep yang kita minta. Cuma agak kaget ada sedikit perubahan warna bunga dari yang kita pilih karena stok, tapi tetap cantik kok. Kommunikasi dengan tim sales juga lancar.',
            ],
        ];

        foreach ($reservations as $index => $reservation) {
            $data = $reviewsData[$index % count($reviewsData)];

            Review::firstOrCreate(
                [
                    'user_id' => $customer->id,
                    'reservation_id' => $reservation->id,
                ],
                [
                    'rating' => $data['rating'],
                    'comment' => $data['comment'],
                    'images' => null,
                    'is_approved' => true,
                    'approved_at' => now(),
                    'approved_by' => $admin->id,
                ]
            );
        }

        // Also create a few more reviews from other customers for display
        $otherCustomers = User::factory()->count(3)->create(['role' => 'customer']);
        $otherReservations = Reservation::factory()->count(3)->create([
            'status' => 'selesai',
        ]);

        foreach ($otherCustomers as $index => $user) {
            $reservation = $otherReservations[$index];
            $reservation->update(['user_id' => $user->id]);

            Review::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'reservation_id' => $reservation->id,
                ],
                [
                    'rating' => rand(4, 5),
                    'comment' => $this->faker(),
                    'images' => null,
                    'is_approved' => true,
                    'approved_at' => now(),
                    'approved_by' => $admin->id,
                ]
            );
        }
    }

    private function faker()
    {
        $comments = [
            'Sangat puas dengan pelayanan Lowkey Decoration. Timnya profesional dan hasil dekorasi sangat memuaskan!',
            'Dekorasi pernikahan kami terlihat sangat mewah dan elegan. Terima kasih Lowkey!',
            'Paketnya lengkap, harganya bersahabat, dan timnya sangat membantu. Recommended banget!',
            'Acara kami berjalan lancar berkat dekorasi yang indah dari Lowkey. Makasih ya!',
            'Detailnya sangat memuaskan, mulai dari bunga, lighting, sampai tata letak meja. Top!',
        ];
        return $comments[array_rand($comments)];
    }
}