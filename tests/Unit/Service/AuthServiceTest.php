<?php

namespace Tests\Unit\Service;

use App\DTO\Response\AuthResponseDTO;
use App\DTO\Service\User\UserServiceDTO;
use App\Enums\RoleNames;
use App\Events\SubscriptionUserCreateEvent;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Group;
use App\Models\User;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Implementation\AuthService;
use App\Validators\User\UserValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Mockery;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // O Listener roda a Action de verdade (fila sync nos testes) e esbarra nos mocks de repository.
        Event::fake([SubscriptionUserCreateEvent::class]);
    }

    /**
     * A basic unit test example.
     */
    public function test_register_created(): void
    {
        $customer = Customer::factory()->create();

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $user = User::factory()->create();
        $user->customer()->associate($customer);
        $user->courses()->sync([$course1, $course2]);
        $user->groups()->sync([$group1, $group2]);

        $dto = UserServiceDTO::fromArray([
            'name' => 'Acme User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'role' => RoleNames::STUDENT->value,
            'user_doc' => '99999999999',
            'phone' => '11999999999',
            'customer_id' => $customer->id,
            'courses' => [
                [
                    'user_id' => $user->id,
                    'course_id' => $course1->id,
                    'is_completed' => 0
                ],
                [
                    'user_id' => $user->id,
                    'course_id' => $course2->id,
                    'is_completed' => 1
                ]
            ],
            'groups' => [
                $group1->id,
                $group2->id,
            ],
        ]);

        $mockUserRepository = Mockery::mock(UserRepositoryInterface::class);
        $mockUserRepository->shouldReceive('create')
            ->once()
            ->andReturn($user);
        $mockUserRepository->shouldReceive('createUserRoles')->once();
        $mockUserRepository->shouldReceive('syncUserCourses')->once();
        $mockUserRepository->shouldReceive('syncUserGroups')->once();
        $this->app->instance(UserRepositoryInterface::class, $mockUserRepository);

        $mockPreferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);

        $authService = new AuthService($mockUserRepository, $mockPreferenceRepository, new UserValidator());

        $result = $authService->register($dto);

        $this->assertEquals($user->name, $result->name);
        $this->assertEquals($user->email, $result->email);
        $this->assertEquals($user->user_doc, $result->user_doc);
        $this->assertEquals($user->phone, $result->phone);
        $this->assertEquals($user->roles, $result->roles);
        $this->assertEquals($user->groups, $result->groups);
        $this->assertEquals($user->customer, $result->customer);
        $this->assertEquals($user->courses, $result->courses);
    }

    public function test_register_without_groups_and_courses_does_not_crash(): void
    {
        $user = User::factory()->create();

        $dto = UserServiceDTO::fromArray([
            'name' => 'Acme User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'role' => RoleNames::STUDENT->value,
            'user_doc' => '99999999999',
            'phone' => '11999999999',
        ]);

        $mockUserRepository = Mockery::mock(UserRepositoryInterface::class);
        $mockUserRepository->shouldReceive('create')
            ->once()
            ->andReturn($user);
        $mockUserRepository->shouldReceive('createUserRoles')->once();
        $mockUserRepository->shouldNotReceive('syncUserCourses');
        $mockUserRepository->shouldNotReceive('syncUserGroups');
        $this->app->instance(UserRepositoryInterface::class, $mockUserRepository);

        $mockPreferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);

        $authService = new AuthService($mockUserRepository, $mockPreferenceRepository, new UserValidator());

        $result = $authService->register($dto);

        $this->assertEquals($user->id, $result->id);
    }

    /**
     * @return void
     */
    public function testRegisterWithEmailAndUseForUserDocAlreadyInUse(): void
    {
        User::factory()->make([
            'email' => 'acme@example.com',
            'user_doc' => 'Doc'
        ]);

        $dtoDuplicatedDoc = UserServiceDTO::fromArray([
            'name' => 'Acme User',
            'email' => 'example@test.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'role' => 'Admin',
            'user_doc' => 'Doc',
            'phone' => '11999999999',
            'customer_id' => 1,
            'courses' => [],
            'groups' => [],
        ]);

        $dtoDuplicatedEmail = UserServiceDTO::fromArray([
            'name' => 'Acme User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'role' => 'Admin',
            'user_doc' => 'abc123',
            'phone' => '11999999999',
            'customer_id' => 1,
            'courses' => [],
            'groups' => [],
        ]);


        $mockUserRepository = Mockery::mock(UserRepositoryInterface::class);
        $mockUserRepository->shouldNotReceive('create');

        $mockPreferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);

        $service = new AuthService($mockUserRepository, $mockPreferenceRepository, new UserValidator());

        $this->expectException(ValidationException::class);
        $service->register($dtoDuplicatedDoc);

        $this->expectException(ValidationException::class);
        $service->register($dtoDuplicatedEmail);
    }

    public function testLogin(): void{
        $dto = UserServiceDTO::fromArray([
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'isToValidate' => false
        ]);

        $user = User::factory()->create();

        Auth::shouldReceive('attempt')->once()->with([
            'email' => $dto->email,
            'password' => $dto->password,
        ])->andReturn('fake_jwt_token');

        Auth::shouldReceive('user')->once()->andReturn($user);

        $mockUserRepository = Mockery::mock(UserRepositoryInterface::class);

        $mockPreferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $mockPreferenceRepository->shouldReceive('userHasPreferences')->once()->andReturn(true);

        $service = new AuthService($mockUserRepository, $mockPreferenceRepository, new UserValidator());
        $result = $service->login($dto);

        $this->assertEquals('fake_jwt_token', $result->token);
    }

    public function testLoginWithInvalidCredentials(): void{
        User::factory()->create([
            'email' => 'acme@example.com',
            'password' => 'secret_password',
        ]);

        $dto = UserServiceDTO::fromArray([
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'isToValidate' => false
        ]);

        Auth::shouldReceive('attempt')->once()->with([
            'email' => $dto->email,
            'password' => $dto->password,
        ])->andReturnFalse();

        $mockUserRepository = Mockery::mock(UserRepositoryInterface::class);

        $mockPreferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);

        $service = new AuthService($mockUserRepository, $mockPreferenceRepository, new UserValidator());

        $this->expectException(UnauthorizedHttpException::class);
        $service->login($dto);
    }

    public function testLogout(): void{
        $user = new User([
            'id' => 1,
            'name' => 'Acme User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'customer_id' => 1,
            'user_doc' => '99999999999',
            'phone' => '99999999999',
            'role' => 'Developer',
        ]);
        Auth::shouldReceive('user')->once()->andReturn($user);
        Auth::shouldReceive('logout')->once()->andReturnTrue();

        $service = new AuthService(
            app(UserRepositoryInterface::class),
            app(PreferenceRepositoryInterface::class),
            new UserValidator()
        );

        $result = $service->logout();
        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals($user->email, $result->email);
    }

    public function testLogoutUnauthorized(): void{
        Auth::shouldReceive('user')->once()->andReturnNull();
        Auth::shouldReceive('logout')->once()->andThrow(UnauthorizedHttpException::class);

        $service = new AuthService(
            app(UserRepositoryInterface::class),
            app(PreferenceRepositoryInterface::class),
            new UserValidator()
        );

        $this->expectException(UnauthorizedHttpException::class);

        $service->logout();
    }

    public function testRefresh(): void
    {
        Auth::shouldReceive('refresh')
            ->once()
            ->andReturn('new_fake_jwt_token');

        $mockUserRepository = Mockery::mock(UserRepositoryInterface::class);

        $mockPreferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);

        $service = new AuthService($mockUserRepository, $mockPreferenceRepository, new UserValidator());
        $result = $service->refresh();

        $this->assertInstanceOf(AuthResponseDTO::class, $result);
        $this->assertEquals('new_fake_jwt_token', $result->token);
    }

    public function testRefreshWithInvalidToken(): void
    {
        Auth::shouldReceive('refresh')
            ->once()
            ->andReturnFalse();

        $mockUserRepository = Mockery::mock(UserRepositoryInterface::class);

        $mockPreferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);

        $service = new AuthService($mockUserRepository, $mockPreferenceRepository, new UserValidator());

        $this->expectException(UnauthorizedHttpException::class);
        $service->refresh();
    }

    private function makeServiceReturning(?User $user, ?\Throwable $throw = null): AuthService
    {
        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $expectation = $userRepository->shouldReceive('getUserById')->once();
        $throw ? $expectation->andThrow($throw) : $expectation->andReturn($user);

        return new AuthService($userRepository, Mockery::mock(PreferenceRepositoryInterface::class), new UserValidator());
    }

    public function test_register_dispatches_registered_event(): void
    {
        Event::fake([Registered::class, SubscriptionUserCreateEvent::class]);

        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andReturn($user);
        $userRepository->shouldReceive('createUserRoles')->once();

        $service = new AuthService($userRepository, Mockery::mock(PreferenceRepositoryInterface::class), new UserValidator());

        $service->register(UserServiceDTO::fromArray([
            'name' => 'Acme User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'role' => RoleNames::STUDENT->value,
            'user_doc' => '99999999999',
            'phone' => '11999999999',
        ]));

        Event::assertDispatchedTimes(Registered::class, 1);
        Event::assertDispatched(Registered::class, fn (Registered $e) => $e->user->is($user));
    }

    public function test_register_does_not_dispatch_registered_event_when_creation_fails(): void
    {
        Event::fake([Registered::class, SubscriptionUserCreateEvent::class]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andThrow(new \RuntimeException('fail'));

        $service = new AuthService($userRepository, Mockery::mock(PreferenceRepositoryInterface::class), new UserValidator());

        try {
            $service->register(UserServiceDTO::fromArray([
                'name' => 'Acme User',
                'email' => 'acme@example.com',
                'password' => 'super_secret_password',
                'password_confirmation' => 'super_secret_password',
                'role' => RoleNames::STUDENT->value,
                'user_doc' => '99999999999',
                'phone' => '11999999999',
            ]));
            $this->fail('Expected exception was not thrown.');
        } catch (\RuntimeException) {
        }

        Event::assertNotDispatched(Registered::class);
    }

    public function test_verify_marks_email_as_verified_and_dispatches_verified_event(): void
    {
        Event::fake([Verified::class]);

        $user = User::factory()->create(['email_verified_at' => null]);

        $this->makeServiceReturning($user)->verify($user->id, sha1($user->email));

        $this->assertNotNull($user->fresh()->email_verified_at);
        Event::assertDispatchedTimes(Verified::class, 1);
        Event::assertDispatched(Verified::class, fn (Verified $e) => $e->user->is($user));
    }

    public function test_verify_with_wrong_hash_throws_authorization_exception_and_does_not_verify(): void
    {
        Event::fake([Verified::class]);

        $user = User::factory()->create(['email_verified_at' => null]);

        try {
            $this->makeServiceReturning($user)->verify($user->id, sha1('another@email.com'));
            $this->fail('Expected AuthorizationException was not thrown.');
        } catch (AuthorizationException) {
        }

        $this->assertNull($user->fresh()->email_verified_at);
        Event::assertNotDispatched(Verified::class);
    }

    public function test_verify_is_idempotent_for_already_verified_user(): void
    {
        Event::fake([Verified::class]);

        $verifiedAt = now()->subDay()->startOfSecond();
        $user = User::factory()->create(['email_verified_at' => $verifiedAt]);

        $this->makeServiceReturning($user)->verify($user->id, sha1($user->email));

        $this->assertTrue($user->fresh()->email_verified_at->equalTo($verifiedAt));
        Event::assertNotDispatched(Verified::class);
    }

    public function test_verify_with_wrong_hash_throws_even_when_user_is_already_verified(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->expectException(AuthorizationException::class);
        $this->makeServiceReturning($user)->verify($user->id, 'wrong-hash');
    }

    public function test_verify_with_unknown_user_throws_model_not_found(): void
    {
        $service = $this->makeServiceReturning(null, new ModelNotFoundException());

        $this->expectException(ModelNotFoundException::class);
        $service->verify(999999, sha1('x@x.com'));
    }

    public function test_resend_verification_sends_notification_to_unverified_user(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => null]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserByEmail')->once()->with($user->email)->andReturn($user);
        $service = new AuthService($userRepository, Mockery::mock(PreferenceRepositoryInterface::class), new UserValidator());

        $service->resendVerification(UserServiceDTO::fromArray(['email' => $user->email]));

        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_resend_verification_does_nothing_for_verified_user(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserByEmail')->once()->andReturn($user);
        $service = new AuthService($userRepository, Mockery::mock(PreferenceRepositoryInterface::class), new UserValidator());

        $service->resendVerification(UserServiceDTO::fromArray(['email' => $user->email]));

        Notification::assertNothingSent();
    }

    public function test_resend_verification_does_nothing_and_does_not_throw_for_unknown_email(): void
    {
        Notification::fake();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserByEmail')->once()->with('nobody@test.com')->andReturnNull();
        $service = new AuthService($userRepository, Mockery::mock(PreferenceRepositoryInterface::class), new UserValidator());

        $service->resendVerification(UserServiceDTO::fromArray(['email' => 'nobody@test.com']));

        Notification::assertNothingSent();
    }

    public function test_resend_verification_rejects_an_invalid_email(): void
    {
        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('getUserByEmail');
        $service = new AuthService($userRepository, Mockery::mock(PreferenceRepositoryInterface::class), new UserValidator());

        $this->expectException(ValidationException::class);
        $service->resendVerification(UserServiceDTO::fromArray(['email' => 'not-an-email']));
    }

    public function test_verify_hash_changes_when_email_changes(): void
    {
        $user = User::factory()->create(['email_verified_at' => null, 'email' => 'old@test.com']);
        $oldHash = sha1($user->email);
        $user->update(['email' => 'new@test.com']);

        $this->expectException(AuthorizationException::class);
        $this->makeServiceReturning($user->fresh())->verify($user->id, $oldHash);
    }
}
