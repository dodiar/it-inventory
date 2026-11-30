<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        Role::updateOrCreate(
            ['code' => 'ADMIN'],
            ['name' => 'Administrator', 'description' => 'Akses penuh']
        );
        Role::updateOrCreate(
            ['code' => 'IT_STAFF'],
            ['name' => 'IT Staff', 'description' => 'Petugas operasional']
        );
        Role::updateOrCreate(
            ['code' => 'VIEWER'],
            ['name' => 'Viewer', 'description' => 'Hanya baca']
        );

        Category::updateOrCreate(['code' => 'CAT-LAP'], ['name' => 'Laptop']);
        Category::updateOrCreate(['code' => 'CAT-PRN'], ['name' => 'Printer']);
        Category::updateOrCreate(['code' => 'CAT-NET'], ['name' => 'Networking']);
        Category::updateOrCreate(['code' => 'CAT-CSM'], ['name' => 'Consumables']);

        Unit::updateOrCreate(['code' => 'UNIT'], ['name' => 'Unit', 'symbol' => 'unit']);
        Unit::updateOrCreate(['code' => 'PCS'], ['name' => 'Piece', 'symbol' => 'pcs']);
        Unit::updateOrCreate(['code' => 'MTR'], ['name' => 'Meter', 'symbol' => 'm']);
        Unit::updateOrCreate(['code' => 'BOX'], ['name' => 'Box', 'symbol' => 'box']);

        Location::updateOrCreate(
            ['code' => 'LOC-GDG-IT'],
            ['name' => 'Gudang IT', 'location_type' => 'WAREHOUSE', 'is_stock_location' => true]
        );
        Location::updateOrCreate(
            ['code' => 'LOC-FIN'],
            ['name' => 'Ruang Finance', 'location_type' => 'ROOM', 'is_stock_location' => false]
        );

        $adminRole = Role::where('code', 'ADMIN')->firstOrFail();

        User::updateOrCreate(
            ['email' => 'admin@itinventory.local'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Admin IT',
                'password' => Hash::make(env('SEED_ADMIN_PASSWORD', 'password')),
                'is_active' => true,
            ]
        );
    }
}
