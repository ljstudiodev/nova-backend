<?php

namespace Controller;

use App\DTO\Response\AuthResponseDTO;
use App\Enums\RoleNames;
use App\Models\User;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\Tenant::factory()->create(['is_default' => true]);
    }

    public static function registerScopes(): array
    {
        // [envia tenant_id?, tenant do customer (null = sem customer), mensagem esperada (null = cadastra)]
        return [
            'so tenant' => [true, null, null],
            'tenant e customer do tenant' => [true, 'same', null],
            'tenant e customer de outro tenant' => [true, 'other', 'does not belong'],
            'so customer' => [false, 'same', 'tenant id field is required'],
            'sem tenant e sem customer' => [false, null, 'tenant id field is required'],
        ];
    }

    #[Test]
    #[DataProvider('registerScopes')]
    public function it_validates_tenant_and_customer_on_register(bool $sendTenant, ?string $customerOf, ?string $error): void
    {
        $tenant = \App\Models\Tenant::factory()->create();
        $customer = $customerOf
            ? \App\Models\Customer::factory()->create([
                'tenant_id' => $customerOf === 'same' ? $tenant->id : \App\Models\Tenant::getDefaultTenant()->id,
            ])
            : null;

        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('register')
            ->times($error ? 0 : 1)
            ->andReturn(User::factory()->create());
        $this->app->instance(AuthServiceInterface::class, $authService);

        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'scope@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'user_doc' => '123.456.789-00',
            'role' => RoleNames::STUDENT->value,
        ]
            + ($sendTenant ? ['tenant_id' => $tenant->id] : [])
            + ($customer ? ['customer_id' => $customer->id] : []));

        $response->assertStatus($error ? 422 : 201);

        if ($error) {
            $this->assertStringContainsString($error, $response->json('data.message'));
        }
    }

    #[Test]
    public function it_can_register_a_new_user()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('register')
            ->once()
            ->andReturn(User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com'
            ]));

        $this->app->instance(AuthServiceInterface::class, $authService);

        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'user_doc' => '123.456.789-00',
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT,
            'tenant_id' => \App\Models\Tenant::getDefaultTenant()->id,
        ];

        $headers = [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ];

        $this->withoutExceptionHandling();
        $response = $this->postJson('/api/register', $userData, $headers);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'user_doc',
                'phone',
                'roles',
                'groups',
                'courses'
            ]
        ]);
        $response->assertJsonFragment([
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);
    }

    public static function nonStudentRoles(): array
    {
        return [
            'admin'     => [RoleNames::ADMIN->value],
            'developer' => [RoleNames::DEVELOPER->value],
            'trainer'   => [RoleNames::TRAINER->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    #[DataProvider('nonStudentRoles')]
    public function it_rejects_self_registration_with_a_non_student_role(string $role)
    {
        // Auto-registro é público (RegisterRequest::authorize() retorna true),
        // então quem cria a conta é quem define o próprio role — só "Student"
        // pode passar aqui, senão qualquer um se auto-cadastraria como Admin.
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldNotReceive('register');
        $this->app->instance(AuthServiceInterface::class, $authService);

        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'user_doc' => '123.456.789-00',
            'phone' => '11999999999',
            'role' => $role,
            'tenant_id' => \App\Models\Tenant::getDefaultTenant()->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'message' => 'Role name must be student.'
        ]);
    }

    #[Test]
    public function it_validates_required_fields_on_register()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('register')
            ->andThrow(new HttpResponseException( new JsonResponse([])));

        $this->app->instance(AuthServiceInterface::class, $authService);

        $response = $this->postJson(
            '/api/register',
            [
                'phone' => '11999999999'
            ],
            [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'ip',
                'type',
                'message',
                'method',
                'request' => [
                    'phone'
                ]
            ]
        ]);
    }

    #[Test]
    public function it_validates_email_format()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('register')
            ->andThrow(new HttpResponseException( new JsonResponse([])));

        $this->app->instance(AuthServiceInterface::class, $authService);

        $response = $this->postJson('/api/register', [
            'name' => 'Test',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'user_doc' => '123.456.789-00',
            'role' => 'Student',
            'tenant_id' => \App\Models\Tenant::getDefaultTenant()->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'message' => 'The email field must be a valid email address.'
        ]);
    }

    #[Test]
    public function it_validates_password_minimum_length()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('register')
            ->andThrow(new HttpResponseException( new JsonResponse([])));

        $this->app->instance(AuthServiceInterface::class, $authService);

        $response = $this->postJson('/api/register', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => '123',
            'password_confirmation' => '123',
            'user_doc' => '123.456.789-00',
            'role' => 'Student',
            'tenant_id' => \App\Models\Tenant::getDefaultTenant()->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'password' => ['The password field must be at least 8 characters.']
        ]);
    }

    #[Test]
    public function it_can_login_with_valid_credentials()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('login')
            ->once()
            ->andReturn(AuthResponseDTO::fromString('fake_jwt_token'));

        $this->app->instance(AuthServiceInterface::class, $authService);

        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'api']);

        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);
        $user->roles()->attach($role);

        $this->withoutExceptionHandling();
        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password123'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'access_token',
                'token_type',
                'expires_in'
            ]
        ]);

        $json = $response->json();
        $this->assertIsString($json['data']['access_token']);
        $this->assertEquals('bearer', $json['data']['token_type']);
        $this->assertIsInt($json['data']['expires_in']);
    }

    #[Test]
    public function it_cannot_login_with_invalid_email_or_password()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('login')
            ->once()
            ->andThrow(UnauthorizedHttpException::class);

        $this->app->instance(AuthServiceInterface::class, $authService);

        $response = $this->postJson('/api/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'wrong-password'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ]);

        $response->assertStatus(401);
    }

    #[Test]
    public function it_requires_authentication_to_logout()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);
        $authService->shouldReceive('logout')->never();

        $this->app->instance(AuthServiceInterface::class, $authService);

        $response = $this->postJson('/api/logout', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ]);

        $response->assertStatus(401);
    }

    #[Test]
    public function it_can_logout_authenticated_user()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);

        $user = User::factory()->create([
            'name' => 'Fake User',
            'email' => 'fake@example.com',
        ]);
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'api']);

        $user->roles()->attach($role);

        $authService->shouldReceive('logout')
            ->once()
            ->andReturn($user);

        $this->app->instance(AuthServiceInterface::class, $authService);
        $token = auth('api')->login($user);

        $response = $this->postJson('/api/logout', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $token
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment([
            'name' => 'Fake User',
            'email' => 'fake@example.com',
        ]);
    }

    #[Test]
    public function it_returns_the_personal_data_of_the_user_who_logged_out()
    {
        $user = User::factory()->create(['voucher' => 'VOUCHER-LOGOUT']);
        $user->roles()->attach(Role::firstOrCreate(['name' => RoleNames::STUDENT->value, 'guard_name' => 'api']));
        $token = auth('api')->login($user);

        $response = $this->postJson('/api/logout', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $token
        ]);

        $response->assertSuccessful();
        $response->assertJsonPath('data.id', $user->id);
        $response->assertJsonPath('data.email', $user->email);
        $response->assertJsonPath('data.user_doc', $user->user_doc);
        $response->assertJsonPath('data.phone', $user->phone);
        $response->assertJsonPath('data.voucher', 'VOUCHER-LOGOUT');
    }

    #[Test]
    public function it_can_refresh_token()
    {
        $authService = Mockery::mock(AuthServiceInterface::class);

        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'api']);
        $user->roles()->attach($role);

        $authService->shouldReceive('refresh')
            ->once()
            ->andReturn(AuthResponseDTO::fromString('new_refreshed_token'));

        $this->app->instance(AuthServiceInterface::class, $authService);
        $token = auth('api')->login($user);

        $this->withoutExceptionHandling();
        $response = $this->postJson('/api/refresh', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $token
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'access_token',
                'token_type',
                'expires_in'
            ]
        ]);
    }

}
