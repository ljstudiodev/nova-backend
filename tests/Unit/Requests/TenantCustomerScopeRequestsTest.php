<?php

namespace Tests\Unit\Requests;

use App\Enums\ContentVisibility;
use App\Enums\RoleNames;
use App\Http\Requests\Course\CourseListRequest;
use App\Http\Requests\Course\CourseShowRequest;
use App\Http\Requests\Lesson\LessonListRequest;
use App\Http\Requests\Lesson\LessonShowRequest;
use App\Http\Requests\Node\NodeListRequest;
use App\Http\Requests\Node\NodeShowRequest;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * prepareForValidation dos requests de listagem/show de Course, Node e Lesson:
 * quem nao e Admin/Developer tem tenant_id, customer_id e content_visibility sobrescritos pelos do proprio usuario.
 */
class TenantCustomerScopeRequestsTest extends TestCase
{
    private Tenant $defaultTenant;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultTenant = Tenant::factory()->create(['is_default' => true]);
        $this->tenant = Tenant::factory()->create();
    }

    public static function requests(): array
    {
        return [
            'course list' => [CourseListRequest::class],
            'course show' => [CourseShowRequest::class],
            'node list' => [NodeListRequest::class],
            'node show' => [NodeShowRequest::class],
            'lesson list' => [LessonListRequest::class],
            'lesson show' => [LessonShowRequest::class],
        ];
    }

    #[Test]
    #[DataProvider('requests')]
    public function director_gets_the_own_tenant_and_sees_it_whole(string $request): void
    {
        foreach ([$this->tenant, $this->defaultTenant] as $tenant) {
            $data = $this->prepare($request, $this->userWithRole(RoleNames::DIRECTOR->value, $tenant));

            $this->assertSame($tenant->id, $data['tenant_id']);
            $this->assertNull($data['customer_id']);
            $this->assertSame(ContentVisibility::WHOLE_TENANT->value, $data['content_visibility']);
        }
    }

    #[Test]
    #[DataProvider('requests')]
    public function student_trainer_and_manager_get_own_tenant_and_customer(string $request): void
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);

        foreach ([RoleNames::STUDENT->value, RoleNames::TRAINER->value, RoleNames::MANAGER->value] as $role) {
            $data = $this->prepare($request, $this->userWithRole($role, $this->tenant, $customer));

            $this->assertSame($this->tenant->id, $data['tenant_id'], $role);
            $this->assertSame($customer->id, $data['customer_id'], $role);
            $this->assertSame(ContentVisibility::OWN_CUSTOMER->value, $data['content_visibility'], $role);
        }
    }

    #[Test]
    #[DataProvider('requests')]
    public function user_without_tenant_is_scoped_as_default_tenant(string $request): void
    {
        $user = $this->userWithRole(RoleNames::STUDENT->value);
        $this->assertNull($user->tenant_id);

        $data = $this->prepare($request, $user);

        $this->assertSame($this->defaultTenant->id, $data['tenant_id']);
        $this->assertNull($data['customer_id']);
    }

    #[Test]
    #[DataProvider('requests')]
    public function values_sent_by_the_client_are_overridden(string $request): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherCustomer = Customer::factory()->create(['tenant_id' => $otherTenant->id]);
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        $user = $this->userWithRole(RoleNames::MANAGER->value, $this->tenant, $customer);

        $data = $this->prepare($request, $user, [
            'tenant_id' => $otherTenant->id,
            'customer_id' => $otherCustomer->id,
            'content_visibility' => ContentVisibility::WHOLE_TENANT->value,
        ]);

        $this->assertSame($this->tenant->id, $data['tenant_id']);
        $this->assertSame($customer->id, $data['customer_id']);
        $this->assertSame(ContentVisibility::OWN_CUSTOMER->value, $data['content_visibility']);
    }

    #[Test]
    #[DataProvider('requests')]
    public function admin_and_developer_keep_what_the_client_sent(string $request): void
    {
        foreach ([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value] as $role) {
            $user = $this->userWithRole($role);

            $data = $this->prepare($request, $user, [
                'tenant_id' => $this->tenant->id,
                'content_visibility' => ContentVisibility::OWN_CUSTOMER->value,
            ]);

            $this->assertSame($this->tenant->id, $data['tenant_id'], $role);
            $this->assertArrayNotHasKey('customer_id', $data, $role);
            $this->assertArrayNotHasKey('content_visibility', $data, $role);
        }
    }

    #[Test]
    #[DataProvider('requests')]
    public function admin_and_developer_without_filters_are_not_scoped(string $request): void
    {
        foreach ([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value] as $role) {
            $data = $this->prepare($request, $this->userWithRole($role));

            $this->assertArrayNotHasKey('tenant_id', $data, $role);
            $this->assertArrayNotHasKey('customer_id', $data, $role);
        }
    }

    #[Test]
    #[DataProvider('requests')]
    public function scope_values_pass_the_tenant_and_customer_rules(string $request): void
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        $user = $this->userWithRole(RoleNames::MANAGER->value, $this->tenant, $customer);

        $data = $this->prepare($request, $user);
        $rules = array_intersect_key((new $request())->rules(), array_flip(['tenant_id', 'customer_id', 'content_visibility']));

        $validator = validator(array_intersect_key($data, $rules), $rules);

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->all()));
    }

    // ------------------------------------------------------------- helpers

    private function userWithRole(string $role, ?Tenant $tenant = null, ?Customer $customer = null): User
    {
        return User::factory()->withRole($role)->create([
            'tenant_id' => $tenant?->id,
            'customer_id' => $customer?->id,
        ]);
    }

    /**
     * Executa o prepareForValidation (protected) como o usuario informado e devolve o input resultante.
     * Os campos que a regra nao toca vem null/ausentes conforme o caso.
     */
    private function prepare(string $requestClass, User $user, array $input = []): array
    {
        $this->actingAs($user, 'api');

        /** @var FormRequest $request */
        $request = $requestClass::create('/scope', 'GET', $input);
        $request->setUserResolver(fn () => $user);
        $request->setContainer(app());

        $method = new \ReflectionMethod($request, 'prepareForValidation');
        $method->invoke($request);

        $data = $request->all();

        // customer_id do usuario sem customer chega como null (chave presente), igual ao comportamento real.
        return $data;
    }
}
