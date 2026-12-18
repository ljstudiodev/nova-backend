<?php

namespace Database\Seeders\v_100;

use App\Enums\RoleNames;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class CreateRoles extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $initial = RoleNames::toArray();

        foreach($initial as $i){
            Role::firstOrCreate(['name' => $i, 'guard_name' => 'api']);
        }

        User::where('email', 'test@example.com')->firstOrFail()->assignRole(RoleNames::DEVELOPER);
    }
}
