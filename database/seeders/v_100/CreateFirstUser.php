<?php

namespace Database\Seeders\v_100;

use App\Models\User;
use Illuminate\Database\Seeder;

class CreateFirstUser extends Seeder
{
    public function run() :void{
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Developer',
                'password' => bcrypt('Mudar@123'),
                'user_doc' => '-',
                'phone' => '00000000000',
            ]
        );
    }
}
