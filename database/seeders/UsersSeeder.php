<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'            => 'Admin Pengurus',
                'email'           => 'pengurus@vbtpay.com',
                'password'        => Hash::make('vbt123'),
                'phone'           => '081234567890',
                'block_number'    => 'A',
                'house_number'    => '01',
                'whatsapp_number' => '081234567890',
                'is_active'       => true,
                'role'            => 'pengurus',
            ],
            [
                'name'            => 'Budi Bendahara',
                'email'           => 'bendahara@vbtpay.com',
                'password'        => Hash::make('vbt123'),
                'phone'           => '081234567891',
                'block_number'    => 'A',
                'house_number'    => '02',
                'whatsapp_number' => '081234567891',
                'is_active'       => true,
                'role'            => 'bendahara',
            ],
            [
                'name'            => 'Andi Warga',
                'email'           => 'warga@vbtpay.com',
                'password'        => Hash::make('vbt123'),
                'phone'           => '081234567892',
                'block_number'    => 'B',
                'house_number'    => '05',
                'whatsapp_number' => '081234567892',
                'is_active'       => true,
                'role'            => 'warga',
            ],
            [
                'name'            => 'Sari Warga',
                'email'           => 'warga2@vbtpay.com',
                'password'        => Hash::make('vbt123'),
                'phone'           => '081234567893',
                'block_number'    => 'C',
                'house_number'    => '10',
                'whatsapp_number' => '081234567893',
                'is_active'       => true,
                'role'            => 'warga',
            ],
            [
                'name'            => 'Satpam Jaga',
                'email'           => 'satpam@vbtpay.com',
                'password'        => Hash::make('vbt123'),
                'phone'           => '081234567894',
                'block_number'    => 'POS',
                'house_number'    => '01',
                'whatsapp_number' => '081234567894',
                'is_active'       => true,
                'role'            => 'satpam',
            ],
            [
                'name'            => 'Vendor Tukang',
                'email'           => 'vendor@vbtpay.com',
                'password'        => Hash::make('vbt123'),
                'phone'           => '081234567895',
                'block_number'    => '-',
                'house_number'    => '-',
                'whatsapp_number' => '081234567895',
                'is_active'       => true,
                'role'            => 'vendor',
            ],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::updateOrCreate(
                ['email' => $data['email']],
                $data
            );

            $user->syncRoles([$role]);
        }
    }
}