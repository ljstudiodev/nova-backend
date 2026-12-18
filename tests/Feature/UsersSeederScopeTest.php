<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\BaseTablesSeeder;
use Database\Seeders\CustomersSeeder;
use Database\Seeders\UsersSeeder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UsersSeederScopeTest extends TestCase
{
    private function seedDependencies(): void
    {
        $this->seed(BaseTablesSeeder::class);
        $this->seed(CustomersSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    #[Test]
    public function director_and_manager_receive_tenant_and_customer()
    {
        $this->seedDependencies();
        $this->seed(UsersSeeder::class);

        $nova = Tenant::where('name', 'Nova Training')->first();
        $beta = Tenant::where('name', 'Beta')->first();
        $alfa = Customer::where('company_alias', 'Alfa Corp')->first();
        $beta = Customer::where('company_alias', 'Beta Corp')->first();

        $this->assertSame($nova->id, $this->user('director@test.com')->tenant_id);
        $this->assertSame($beta->id, $this->user('director2@test.com')->tenant_id);

        $manager = $this->user('manager@test.com');
        $this->assertSame($alfa->id, $manager->customer_id);
        $this->assertSame($alfa->tenant_id, $manager->tenant_id);

        $manager2 = $this->user('manager2@test.com');
        $this->assertSame($beta->id, $manager2->customer_id);
        $this->assertNotSame($manager->customer_id, $manager2->customer_id);
    }

    #[Test]
    public function running_twice_does_not_duplicate_users()
    {
        $this->seedDependencies();
        $this->seed(UsersSeeder::class);
        $count = User::count();

        $this->seed(UsersSeeder::class);

        $this->assertSame($count, User::count());
    }

    #[Test]
    public function existing_accounts_without_link_get_filled()
    {
        $this->seedDependencies();
        $this->seed(UsersSeeder::class);

        User::whereIn('email', ['director@test.com', 'manager@test.com'])
            ->update(['tenant_id' => null, 'customer_id' => null]);

        $this->seed(UsersSeeder::class);

        $this->assertNotNull($this->user('director@test.com')->tenant_id);
        $this->assertNotNull($this->user('manager@test.com')->customer_id);
    }

    #[Test]
    public function existing_links_are_not_overwritten()
    {
        $this->seedDependencies();
        $this->seed(UsersSeeder::class);

        $other = Customer::where('company_alias', 'Gama Corp')->first();
        $this->user('manager@test.com')->update(['customer_id' => $other->id]);

        $this->seed(UsersSeeder::class);

        $this->assertSame($other->id, $this->user('manager@test.com')->customer_id);
    }

    #[Test]
    public function students_and_trainer_are_not_forced_into_a_customer()
    {
        $this->seedDependencies();
        $this->seed(UsersSeeder::class);

        $this->assertNull($this->user('trainer@test.com')->customer_id);
        $this->assertNull($this->user('student1@test.com')->customer_id);
    }
}
