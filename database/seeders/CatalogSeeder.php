<?php

namespace Database\Seeders;

use App\Enums\CarType;
use App\Models\Car;
use App\Models\Packet;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Seed master course packets and training fleet cars.
     */
    public function run(): void
    {
        /**
         * @var list<array{
         *     name: string,
         *     training_quota: int,
         *     price: int,
         *     car_type: CarType,
         *     best_seller: bool
         * }> $packets
         */
        $packets = [
            [
                'name' => 'Paket Dasar 5 Jam Manual',
                'training_quota' => 5,
                'price' => 450000,
                'car_type' => CarType::Manual,
                'best_seller' => false,
            ],
            [
                'name' => 'Paket Reguler 10 Jam Manual',
                'training_quota' => 10,
                'price' => 750000,
                'car_type' => CarType::Manual,
                'best_seller' => true,
            ],
            [
                'name' => 'Paket Mahir 12 Jam Manual',
                'training_quota' => 12,
                'price' => 900000,
                'car_type' => CarType::Manual,
                'best_seller' => false,
            ],
            [
                'name' => 'Paket Dasar 5 Jam Matic',
                'training_quota' => 5,
                'price' => 550000,
                'car_type' => CarType::Matic,
                'best_seller' => false,
            ],
            [
                'name' => 'Paket Reguler 10 Jam Matic',
                'training_quota' => 10,
                'price' => 850000,
                'car_type' => CarType::Matic,
                'best_seller' => true,
            ],
            [
                'name' => 'Paket Mahir 12 Jam Matic',
                'training_quota' => 12,
                'price' => 1050000,
                'car_type' => CarType::Matic,
                'best_seller' => false,
            ],
        ];

        foreach ($packets as $packetData) {
            Packet::create($packetData);
        }

        /**
         * @var list<array{
         *     brand: string,
         *     license_plate: string,
         *     car_type: CarType,
         *     photo: null
         * }> $cars
         */
        $cars = [
            [
                'brand' => 'Toyota Avanza',
                'license_plate' => 'T 1001 AS',
                'car_type' => CarType::Manual,
                'photo' => null,
            ],
            [
                'brand' => 'Daihatsu Sigra',
                'license_plate' => 'T 1002 AS',
                'car_type' => CarType::Manual,
                'photo' => null,
            ],
            [
                'brand' => 'Toyota Agya',
                'license_plate' => 'T 1003 AS',
                'car_type' => CarType::Manual,
                'photo' => null,
            ],
            [
                'brand' => 'Honda Brio',
                'license_plate' => 'T 2001 AS',
                'car_type' => CarType::Matic,
                'photo' => null,
            ],
            [
                'brand' => 'Daihatsu Ayla',
                'license_plate' => 'T 2002 AS',
                'car_type' => CarType::Matic,
                'photo' => null,
            ],
            [
                'brand' => 'Suzuki Ertiga',
                'license_plate' => 'T 2003 AS',
                'car_type' => CarType::Matic,
                'photo' => null,
            ],
        ];

        foreach ($cars as $carData) {
            Car::create($carData);
        }
    }
}
