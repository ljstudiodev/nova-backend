<?php

namespace Resource;

use App\Enums\RoleNames;
use App\Http\Resources\UserResource;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    private const PERSONAL_KEYS = ['email', 'user_doc', 'phone', 'voucher'];

    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private function resolve(User $target, ?User $viewer): array
    {
        $request = Request::create('/');
        $request->setUserResolver(fn () => $viewer);

        return (new UserResource($target))->resolve($request);
    }

    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['voucher' => 'VOUCHER-' . uniqid()], $attributes));
        $user->roles()->attach(Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']));

        return $user;
    }

    private function assertPersonalDataExposed(User $target, array $data): void
    {
        $this->assertSame($target->email, $data['email']);
        $this->assertSame($target->user_doc, $data['user_doc']);
        $this->assertSame($target->phone, $data['phone']);
        $this->assertSame($target->voucher, $data['voucher']);
    }

    private function assertPersonalDataHidden(array $data): void
    {
        foreach (self::PERSONAL_KEYS as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
    }

    #[Test]
    public function developer_receives_personal_data_of_any_user()
    {
        $developer = $this->userWithRole(RoleNames::DEVELOPER->value);
        $target = $this->userWithRole(RoleNames::ADMIN->value);

        $this->assertPersonalDataExposed($target, $this->resolve($target, $developer));
    }

    #[Test]
    public function admin_receives_personal_data_of_lower_roles()
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $target = $this->userWithRole(RoleNames::STUDENT->value);

        $this->assertPersonalDataExposed($target, $this->resolve($target, $admin));
    }

    #[Test]
    public function every_role_receives_its_own_personal_data()
    {
        foreach (RoleNames::cases() as $role) {
            $user = $this->userWithRole($role->value);

            $this->assertPersonalDataExposed($user, $this->resolve($user, $user));
        }
    }

    #[Test]
    public function student_does_not_receive_personal_data_of_other_users()
    {
        $student = $this->userWithRole(RoleNames::STUDENT->value);
        $other = $this->userWithRole(RoleNames::STUDENT->value);

        $this->assertPersonalDataHidden($this->resolve($other, $student));
    }

    #[Test]
    public function trainer_does_not_receive_personal_data_of_other_users()
    {
        $trainer = $this->userWithRole(RoleNames::TRAINER->value);
        $student = $this->userWithRole(RoleNames::STUDENT->value);

        $this->assertPersonalDataHidden($this->resolve($student, $trainer));
    }

    #[Test]
    public function director_receives_personal_data_only_within_the_tenant()
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $sameTenant = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $tenant->id]);
        $otherTenant = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => Tenant::factory()->create()->id]);

        $this->assertPersonalDataExposed($sameTenant, $this->resolve($sameTenant, $director));
        $this->assertPersonalDataHidden($this->resolve($otherTenant, $director));
    }

    #[Test]
    public function director_does_not_receive_personal_data_of_a_peer_in_the_same_tenant()
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $peer = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);

        $this->assertPersonalDataHidden($this->resolve($peer, $director));
    }

    #[Test]
    public function manager_receives_personal_data_only_within_the_customer()
    {
        $customer = Customer::factory()->create();
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);
        $sameCustomer = $this->userWithRole(RoleNames::STUDENT->value, ['customer_id' => $customer->id]);
        $otherCustomer = $this->userWithRole(RoleNames::STUDENT->value, ['customer_id' => Customer::factory()->create()->id]);

        $this->assertPersonalDataExposed($sameCustomer, $this->resolve($sameCustomer, $manager));
        $this->assertPersonalDataHidden($this->resolve($otherCustomer, $manager));
    }

    #[Test]
    public function personal_data_is_omitted_without_an_authenticated_user()
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value);

        $this->assertPersonalDataHidden($this->resolve($target, null));
    }

    #[Test]
    public function with_contact_exposes_personal_data_even_without_an_authenticated_user()
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value);
        $request = Request::create('/');
        $request->setUserResolver(fn () => null);

        $data = (new UserResource($target))->withContact()->resolve($request);

        $this->assertPersonalDataExposed($target, $data);
    }

    #[Test]
    public function non_personal_fields_are_always_present()
    {
        $student = $this->userWithRole(RoleNames::STUDENT->value);
        $other = $this->userWithRole(RoleNames::STUDENT->value);

        $data = $this->resolve($other, $student);

        foreach (['id', 'name', 'customer', 'tenant', 'wish_list', 'roles', 'groups', 'courses', 'achievements', 'trails', 'email_verified_at', 'created_at', 'updated_at'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
        $this->assertSame($other->id, $data['id']);
        $this->assertSame($other->name, $data['name']);
    }

    #[Test]
    public function showing_a_user_as_admin_returns_personal_data_for_lower_roles()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = $this->userWithRole(RoleNames::STUDENT->value);

        $response = $this->actingAs($admin)->getJson("/api/users/{$target->id}", self::HEADERS);

        $response->assertSuccessful();
        $this->assertSame($target->email, $response->json('data.email'));
        $this->assertSame($target->user_doc, $response->json('data.user_doc'));
    }

    #[Test]
    public function listing_users_as_trainer_does_not_return_personal_data_of_others()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $student = $this->userWithRole(RoleNames::STUDENT->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id, 'is_active' => true]);
        $student->courses()->attach($course->id);

        $response = $this->actingAs($trainer)->getJson('/api/users/list', self::HEADERS);

        $response->assertSuccessful();
        $others = array_filter($response->json('data'), fn ($item) => $item['id'] !== $trainer->id);
        $this->assertNotEmpty($others);
        foreach ($others as $item) {
            foreach (self::PERSONAL_KEYS as $key) {
                $this->assertArrayNotHasKey($key, $item);
            }
        }
    }
}
