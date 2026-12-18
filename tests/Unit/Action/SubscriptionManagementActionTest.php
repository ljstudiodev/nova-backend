<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Sincronizacao automatica de subscriptions (admin_global, instance_admin e course_enrollment).
 *
 * Roda a Action de verdade, com os repositories reais.
 * - Quem recebe de quem (publishersOf): Admin/Developer (admin_global) + Directors do proprio tenant e do tenant
 *   default + Managers do mesmo customer; o Trainer so entra se for instrutor de um curso do user.
 * - Quem segue quem (followersOf): o espelho disso.
 */
class SubscriptionManagementActionTest extends TestCase
{
    private SubscriptionManagementActionInterface $action;

    private Tenant $defaultTenant;
    private Tenant $tenantA;
    private Tenant $tenantB;
    private Customer $customerA1;
    private Customer $customerA2;
    private Customer $customerB1;

    private User $admin;
    private User $developer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(SubscriptionManagementActionInterface::class);

        $this->defaultTenant = Tenant::factory()->create(['is_default' => true]);
        $this->tenantA = Tenant::factory()->create();
        $this->tenantB = Tenant::factory()->create();
        $this->customerA1 = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->customerA2 = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->customerB1 = Customer::factory()->create(['tenant_id' => $this->tenantB->id]);

        $this->admin = $this->makeUser(RoleNames::ADMIN->value);
        $this->developer = $this->makeUser(RoleNames::DEVELOPER->value);
    }

    private function makeUser(string $role, ?Tenant $tenant = null, ?Customer $customer = null): User
    {
        $user = User::factory()->create([
            'tenant_id' => $tenant?->id,
            'customer_id' => $customer?->id,
        ]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role, 'guard_name' => 'api']));

        return $user->fresh();
    }

    private function enroll(User $student, User $instructor): Course
    {
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $student->courses()->attach($course->id);

        return $course;
    }

    private function assertSubscribed(User $subscriber, User $publisher, ?string $reason = null): void
    {
        $criteria = ['subscriber_id' => $subscriber->id, 'publisher_id' => $publisher->id];

        if ($reason !== null) {
            $criteria['reason'] = $reason;
        }

        $this->assertDatabaseHas('subscriptions', $criteria);
    }

    private function assertNotSubscribed(User $subscriber, User $publisher): void
    {
        $this->assertDatabaseMissing('subscriptions', [
            'subscriber_id' => $subscriber->id,
            'publisher_id' => $publisher->id,
        ]);
    }

    private function assertNeverFollowsHimself(User ...$users): void
    {
        foreach ($users as $user) {
            $this->assertDatabaseMissing('subscriptions', [
                'subscriber_id' => $user->id,
                'publisher_id' => $user->id,
            ]);
        }
    }

    // ------------------------------------------------------------------ Admin

    #[Test]
    public function a_new_admin_is_followed_by_students_trainers_managers_and_directors_with_admin_global(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $trainer = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB);
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantB);
        $newAdmin = $this->makeUser(RoleNames::ADMIN->value);

        $this->action->userCreate($newAdmin);

        foreach ([$student, $trainer, $manager, $director] as $follower) {
            $this->assertSubscribed($follower, $newAdmin, SubscriptionReasons::ADMIN_GLOBAL->value);
        }

        $this->assertNeverFollowsHimself($newAdmin);
    }

    #[Test]
    public function an_admin_follows_the_other_admins_and_developers_but_not_regular_users(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $newAdmin = $this->makeUser(RoleNames::ADMIN->value);

        $this->action->userCreate($newAdmin);

        $this->assertSubscribed($newAdmin, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertSubscribed($newAdmin, $this->developer, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertNotSubscribed($newAdmin, $student);
    }

    // -------------------------------------------------------------- Developer

    #[Test]
    public function a_new_developer_is_followed_only_by_admins_and_developers(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $trainer = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA);
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $newDeveloper = $this->makeUser(RoleNames::DEVELOPER->value);

        $this->action->userCreate($newDeveloper);

        $this->assertSubscribed($this->admin, $newDeveloper, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertSubscribed($this->developer, $newDeveloper, SubscriptionReasons::ADMIN_GLOBAL->value);

        foreach ([$student, $trainer, $manager, $director] as $user) {
            $this->assertNotSubscribed($user, $newDeveloper);
        }

        $this->assertNeverFollowsHimself($newDeveloper);
    }

    #[Test]
    public function a_developer_receives_only_from_developers_and_is_not_subscribed_to_admins(): void
    {
        $newDeveloper = $this->makeUser(RoleNames::DEVELOPER->value);

        $this->action->userCreate($newDeveloper);

        $this->assertSubscribed($newDeveloper, $this->developer, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertNotSubscribed($newDeveloper, $this->admin);
    }

    #[Test]
    public function a_new_admin_is_followed_by_no_developer_but_follows_them(): void
    {
        $newAdmin = $this->makeUser(RoleNames::ADMIN->value);

        $this->action->userCreate($newAdmin);

        $this->assertNotSubscribed($this->developer, $newAdmin);
        $this->assertSubscribed($newAdmin, $this->developer, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertSubscribed($this->admin, $newAdmin, SubscriptionReasons::ADMIN_GLOBAL->value);
    }

    // --------------------------------------------------------------- Director

    #[Test]
    public function a_new_director_is_followed_only_by_users_of_his_tenant(): void
    {
        $studentA = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $trainerA = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA);
        $managerA = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA2);
        $otherDirectorA = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $studentB = $this->makeUser(RoleNames::STUDENT->value, $this->tenantB, $this->customerB1);
        $studentDefault = $this->makeUser(RoleNames::STUDENT->value, $this->defaultTenant);
        $newDirector = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $this->action->userCreate($newDirector);

        foreach ([$studentA, $trainerA, $managerA, $otherDirectorA] as $follower) {
            $this->assertSubscribed($follower, $newDirector, SubscriptionReasons::INSTANCE_ADMIN->value);
        }

        $this->assertNotSubscribed($studentB, $newDirector);
        // quem e do default so enxerga os Directors do default
        $this->assertNotSubscribed($studentDefault, $newDirector);
        $this->assertNeverFollowsHimself($newDirector);
    }

    #[Test]
    public function a_new_director_of_the_default_tenant_is_followed_by_users_of_every_tenant(): void
    {
        $studentA = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $studentB = $this->makeUser(RoleNames::STUDENT->value, $this->tenantB, $this->customerB1);
        $studentDefault = $this->makeUser(RoleNames::STUDENT->value, $this->defaultTenant);
        $defaultDirector = $this->makeUser(RoleNames::DIRECTOR->value, $this->defaultTenant);

        $this->action->userCreate($defaultDirector);

        foreach ([$studentA, $studentB, $studentDefault] as $follower) {
            $this->assertSubscribed($follower, $defaultDirector, SubscriptionReasons::INSTANCE_ADMIN->value);
        }
    }

    #[Test]
    public function a_director_receives_admin_global_and_the_directors_of_his_tenant_and_of_the_default_tenant(): void
    {
        $directorA = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $directorB = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantB);
        $defaultDirector = $this->makeUser(RoleNames::DIRECTOR->value, $this->defaultTenant);
        $managerA = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $newDirector = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $this->action->userCreate($newDirector);

        $this->assertSubscribed($newDirector, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
        // so o Admin e publisher global para quem nao e Admin/Developer
        $this->assertNotSubscribed($newDirector, $this->developer);
        $this->assertSubscribed($newDirector, $directorA, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($newDirector, $defaultDirector, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertNotSubscribed($newDirector, $directorB);
        // Manager nao e publisher de Director
        $this->assertNotSubscribed($newDirector, $managerA);
    }

    // ---------------------------------------------------------------- Manager

    #[Test]
    public function a_new_manager_receives_admin_directors_and_the_managers_of_his_own_customer(): void
    {
        $directorA = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $directorB = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantB);
        $defaultDirector = $this->makeUser(RoleNames::DIRECTOR->value, $this->defaultTenant);
        $managerSameCustomer = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $managerOtherCustomer = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA2);
        $newManager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);

        $this->action->userCreate($newManager);

        $this->assertSubscribed($newManager, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertNotSubscribed($newManager, $this->developer);
        $this->assertSubscribed($newManager, $directorA, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($newManager, $defaultDirector, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($newManager, $managerSameCustomer, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertNotSubscribed($newManager, $directorB);
        $this->assertNotSubscribed($newManager, $managerOtherCustomer);
        $this->assertNeverFollowsHimself($newManager);
    }

    #[Test]
    public function a_new_manager_is_followed_by_students_trainers_and_managers_of_his_customer_only(): void
    {
        $studentSame = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $trainerSame = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA, $this->customerA1);
        $managerSame = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $studentOther = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA2);
        $directorA = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $newManager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);

        $this->action->userCreate($newManager);

        foreach ([$studentSame, $trainerSame, $managerSame] as $follower) {
            $this->assertSubscribed($follower, $newManager, SubscriptionReasons::INSTANCE_ADMIN->value);
        }

        $this->assertNotSubscribed($studentOther, $newManager);
        $this->assertNotSubscribed($directorA, $newManager);
    }

    // ---------------------------------------------------------------- Student

    #[Test]
    public function a_new_student_receives_admin_his_directors_his_customer_manager_and_nobody_else(): void
    {
        $directorA = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $directorB = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantB);
        $defaultDirector = $this->makeUser(RoleNames::DIRECTOR->value, $this->defaultTenant);
        $managerSame = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $managerOther = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA2);
        $managerB = $this->makeUser(RoleNames::MANAGER->value, $this->tenantB, $this->customerB1);
        $trainerNotInstructor = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA, $this->customerA1);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);

        $this->action->userCreate($student);

        $this->assertSubscribed($student, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertNotSubscribed($student, $this->developer);
        $this->assertSubscribed($student, $directorA, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($student, $defaultDirector, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($student, $managerSame, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertNotSubscribed($student, $directorB);
        $this->assertNotSubscribed($student, $managerOther);
        $this->assertNotSubscribed($student, $managerB);
        $this->assertNotSubscribed($student, $trainerNotInstructor);
    }

    #[Test]
    public function a_student_without_customer_does_not_receive_any_manager(): void
    {
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA);

        $this->action->userCreate($student);

        $this->assertNotSubscribed($student, $manager);
    }

    #[Test]
    public function a_student_is_never_a_publisher(): void
    {
        $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $this->makeUser(RoleNames::TRAINER->value, $this->tenantA, $this->customerA1);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);

        $this->action->userCreate($student);

        $this->assertDatabaseMissing('subscriptions', ['publisher_id' => $student->id]);
    }

    #[Test]
    public function a_student_receives_the_trainer_who_is_the_instructor_of_one_of_his_courses(): void
    {
        $instructor = $this->makeUser(RoleNames::TRAINER->value, $this->defaultTenant);
        $otherTrainer = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $this->enroll($student, $instructor);

        $this->action->userCreate($student);

        $this->assertSubscribed($student, $instructor, SubscriptionReasons::COURSE_ENROLLMENT->value);
        $this->assertNotSubscribed($student, $otherTrainer);
    }

    // ---------------------------------------------------------------- Trainer

    #[Test]
    public function a_new_trainer_receives_admin_director_and_manager_of_his_customer_and_has_no_followers(): void
    {
        $directorA = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $managerSame = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $managerOther = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA2);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $trainer = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA, $this->customerA1);

        $this->action->userCreate($trainer);

        $this->assertSubscribed($trainer, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertSubscribed($trainer, $directorA, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($trainer, $managerSame, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertNotSubscribed($trainer, $managerOther);

        // so vira publisher quando um aluno e matriculado num curso dele
        $this->assertDatabaseMissing('subscriptions', ['publisher_id' => $trainer->id]);
        $this->assertNotSubscribed($student, $trainer);
    }

    // ---------------------------------------------------------- Tenant default

    public static function defaultTenantRoles(): array
    {
        return [
            'manager' => [RoleNames::MANAGER->value],
            'trainer' => [RoleNames::TRAINER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    #[Test]
    #[DataProvider('defaultTenantRoles')]
    public function a_user_of_the_default_tenant_receives_only_the_directors_of_the_default_tenant(string $role): void
    {
        $defaultDirector = $this->makeUser(RoleNames::DIRECTOR->value, $this->defaultTenant);
        $directorA = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $defaultCustomer = Customer::factory()->create(['tenant_id' => $this->defaultTenant->id]);
        $user = $this->makeUser(
            $role,
            $this->defaultTenant,
            $role === RoleNames::MANAGER->value ? $defaultCustomer : null
        );

        $this->action->userCreate($user);

        $this->assertSubscribed($user, $defaultDirector, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($user, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
        $this->assertNotSubscribed($user, $directorA);
    }

    // ----------------------------------------------------------------- Update

    #[Test]
    public function an_update_rebuilds_the_subscriptions_for_the_new_customer(): void
    {
        $managerA1 = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $managerA2 = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA2);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $this->action->userCreate($student);
        $this->assertSubscribed($student, $managerA1);

        $student->update(['customer_id' => $this->customerA2->id]);
        $this->action->userUpdate($student->fresh());

        $this->assertNotSubscribed($student, $managerA1);
        $this->assertSubscribed($student, $managerA2, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($student, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
    }

    #[Test]
    public function an_update_drops_the_followers_a_manager_had_in_the_old_customer_and_gains_the_new_ones(): void
    {
        $studentA1 = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $studentA2 = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA2);
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $this->action->userCreate($manager);
        $this->assertSubscribed($studentA1, $manager);

        $manager->update(['customer_id' => $this->customerA2->id]);
        $this->action->userUpdate($manager->fresh());

        $this->assertNotSubscribed($studentA1, $manager);
        $this->assertSubscribed($studentA2, $manager, SubscriptionReasons::INSTANCE_ADMIN->value);
    }

    #[Test]
    public function an_update_removes_the_followers_when_a_manager_becomes_a_student(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $this->action->userCreate($manager);
        $this->assertSubscribed($student, $manager);

        $manager->roles()->sync([Role::firstOrCreate(['name' => RoleNames::STUDENT->value, 'guard_name' => 'api'])->id]);
        $this->action->userUpdate($manager->fresh());

        $this->assertDatabaseMissing('subscriptions', ['publisher_id' => $manager->id]);
    }

    #[Test]
    public function an_update_also_wipes_the_follows_chosen_by_the_user(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $someone = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB);
        Subscription::factory()->create([
            'subscriber_id' => $student->id,
            'publisher_id' => $someone->id,
            'reason' => SubscriptionReasons::USER_FOLLOW->value,
        ]);

        $this->action->userUpdate($student);

        $this->assertNotSubscribed($student, $someone);
    }

    // ----------------------------------------------------------------- Delete

    #[Test]
    public function a_delete_removes_the_subscriptions_on_both_sides(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $this->action->userCreate($student);
        $this->action->userCreate($manager);
        $this->assertDatabaseHas('subscriptions', ['subscriber_id' => $manager->id]);
        $this->assertDatabaseHas('subscriptions', ['publisher_id' => $manager->id]);

        $this->action->userDelete($manager);

        $this->assertDatabaseMissing('subscriptions', ['subscriber_id' => $manager->id]);
        $this->assertDatabaseMissing('subscriptions', ['publisher_id' => $manager->id]);
        $this->assertDatabaseHas('subscriptions', ['subscriber_id' => $student->id, 'publisher_id' => $this->admin->id]);
    }

    // ------------------------------------------------------------- Enrollment

    #[Test]
    public function an_enrollment_subscribes_the_student_to_the_instructor_with_course_enrollment(): void
    {
        $instructor = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $this->enroll($student, $instructor);

        $this->action->userEnrollment($student);

        $this->assertSubscribed($student, $instructor, SubscriptionReasons::COURSE_ENROLLMENT->value);
    }

    #[Test]
    public function an_enrollment_does_not_touch_the_other_subscriptions_of_the_student(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $instructor = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $this->action->userCreate($student);
        $this->enroll($student, $instructor);

        $this->action->userEnrollment($student);

        $this->assertSubscribed($student, $director, SubscriptionReasons::INSTANCE_ADMIN->value);
        $this->assertSubscribed($student, $this->admin, SubscriptionReasons::ADMIN_GLOBAL->value);
    }

    #[Test]
    public function an_enrollment_creates_one_subscription_even_with_two_courses_of_the_same_instructor(): void
    {
        $instructor = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $this->enroll($student, $instructor);
        $this->enroll($student, $instructor);

        $this->action->userEnrollment($student);

        $this->assertSame(1, Subscription::where('subscriber_id', $student->id)
            ->where('publisher_id', $instructor->id)->count());
    }

    #[Test]
    public function an_enrollment_drops_the_instructor_of_a_course_the_student_no_longer_has(): void
    {
        $instructor = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $course = $this->enroll($student, $instructor);
        $this->action->userEnrollment($student);
        $this->assertSubscribed($student, $instructor);

        $student->courses()->detach($course->id);
        $this->action->userEnrollment($student->fresh());

        $this->assertNotSubscribed($student, $instructor);
    }

    #[Test]
    public function an_enrollment_after_the_user_was_created_does_not_collide_with_the_existing_pair(): void
    {
        $instructor = $this->makeUser(RoleNames::TRAINER->value, $this->defaultTenant);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);
        $this->enroll($student, $instructor);

        $this->action->userCreate($student);
        $this->action->userEnrollment($student);

        $this->assertSame(1, Subscription::where('subscriber_id', $student->id)
            ->where('publisher_id', $instructor->id)->count());
        $this->assertSubscribed($student, $instructor, SubscriptionReasons::COURSE_ENROLLMENT->value);
    }

    #[Test]
    public function a_trainer_enrolled_in_his_own_course_does_not_follow_himself(): void
    {
        $trainer = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA, $this->customerA1);
        $this->enroll($trainer, $trainer);

        $this->action->userEnrollment($trainer);

        $this->assertNeverFollowsHimself($trainer);
    }

    // ------------------------------------------------------------- Idempotency

    #[Test]
    public function running_the_create_twice_leaves_the_same_subscriptions(): void
    {
        $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA1);
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA1);

        $this->action->userCreate($student);
        $this->action->userCreate($manager);
        $before = Subscription::count();

        $this->action->userCreate($student);
        $this->action->userCreate($manager);

        $this->assertSame($before, Subscription::count());
    }
}
