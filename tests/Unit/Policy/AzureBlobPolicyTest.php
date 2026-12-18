<?php

namespace Policy;

use App\Enums\AzureBlobOriginRequest;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Newsletter;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\AzureBlobPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobPolicyTest extends TestCase
{
    private AzureBlobPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new AzureBlobPolicy();
    }

    private function makeLessonInstructedBy(?User $instructor = null): Lesson
    {
        $course = Course::factory()->create([
            'instructor_id' => $instructor?->id ?? User::factory(),
        ]);
        $node = Node::factory()->create(['course_id' => $course->id]);

        return Lesson::factory()->create(['node_id' => $node->id]);
    }

    // -------------------------------------------------------------------------
    // Student
    // -------------------------------------------------------------------------

    #[Test]
    public function it_denies_student_all_origins(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson = $this->makeLessonInstructedBy();

        $records = [
            AzureBlobOriginRequest::NEWSLETTER->value         => Newsletter::factory()->create()->id,
            AzureBlobOriginRequest::ENTITY->value             => Entity::factory()->create()->id,
            AzureBlobOriginRequest::TENANT->value             => Tenant::factory()->create()->id,
            AzureBlobOriginRequest::LESSON->value             => $lesson->id,
            AzureBlobOriginRequest::LESSON_ATTACHMENTS->value => LessonAttachment::factory()->create(['lesson_id' => $lesson->id])->id,
            AzureBlobOriginRequest::COURSE->value             => $lesson->node->course_id,
        ];

        foreach (AzureBlobOriginRequest::cases() as $origin) {
            $this->assertFalse(
                $this->policy->uploadToAzure($user, $records[$origin->value], $origin),
                "Student should be denied for {$origin->value}"
            );
        }
    }

    // -------------------------------------------------------------------------
    // Director — newsletter, scoped by own authorship or tenant
    // -------------------------------------------------------------------------

    #[Test]
    public function it_allows_director_for_own_newsletter(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $newsletter = Newsletter::factory()->create(['user_id' => $director->id]);

        $this->assertTrue($this->policy->uploadToAzure($director, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_director_for_newsletter_authored_by_another_user_within_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->update(['tenant_id' => $tenant->id]);

        $author = User::factory()->create(['tenant_id' => $tenant->id]);
        $newsletter = Newsletter::factory()->create(['user_id' => $author->id]);

        // upload segue NewsletterPolicy::update: só o autor (ou Admin/Developer) altera
        $this->assertFalse($this->policy->uploadToAzure($director, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_director_for_newsletter_from_a_different_tenant(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->update(['tenant_id' => Tenant::factory()->create()->id]);

        $otherAuthor = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
        $newsletter = Newsletter::factory()->create(['user_id' => $otherAuthor->id]);

        $this->assertFalse($this->policy->uploadToAzure($director, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_director_for_non_newsletter_origin(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $lesson = $this->makeLessonInstructedBy($director);

        $this->assertFalse($this->policy->uploadToAzure($director, $lesson->id, AzureBlobOriginRequest::LESSON));
    }

    // -------------------------------------------------------------------------
    // Manager — newsletter, scoped by own authorship or customer
    // -------------------------------------------------------------------------

    #[Test]
    public function it_allows_manager_for_own_newsletter(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $newsletter = Newsletter::factory()->create(['user_id' => $manager->id]);

        $this->assertTrue($this->policy->uploadToAzure($manager, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_manager_for_newsletter_authored_by_another_user_within_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->update(['customer_id' => $customer->id]);

        $author = User::factory()->create(['customer_id' => $customer->id]);
        $newsletter = Newsletter::factory()->create(['user_id' => $author->id]);

        // upload segue NewsletterPolicy::update: só o autor (ou Admin/Developer) altera
        $this->assertFalse($this->policy->uploadToAzure($manager, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_manager_for_newsletter_from_a_different_customer(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->update(['customer_id' => Customer::factory()->create()->id]);

        $otherAuthor = User::factory()->create(['customer_id' => Customer::factory()->create()->id]);
        $newsletter = Newsletter::factory()->create(['user_id' => $otherAuthor->id]);

        $this->assertFalse($this->policy->uploadToAzure($manager, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_manager_for_non_newsletter_origin(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $lesson = $this->makeLessonInstructedBy($manager);

        $this->assertFalse($this->policy->uploadToAzure($manager, $lesson->id, AzureBlobOriginRequest::LESSON));
    }

    // -------------------------------------------------------------------------
    // Trainer — newsletter (own), lesson and attachment (instructor_id)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_allows_trainer_for_own_newsletter(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $newsletter = Newsletter::factory()->create(['user_id' => $trainer->id]);

        $this->assertTrue($this->policy->uploadToAzure($trainer, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_trainer_for_newsletter_they_do_not_own(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $newsletter = Newsletter::factory()->create();

        $this->assertFalse($this->policy->uploadToAzure($trainer, $newsletter->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_allows_trainer_for_lesson_they_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = $this->makeLessonInstructedBy($trainer);

        $this->assertTrue($this->policy->uploadToAzure($trainer, $lesson->id, AzureBlobOriginRequest::LESSON));
    }

    #[Test]
    public function it_denies_trainer_for_lesson_they_do_not_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = $this->makeLessonInstructedBy(null);

        $this->assertFalse($this->policy->uploadToAzure($trainer, $lesson->id, AzureBlobOriginRequest::LESSON));
    }

    #[Test]
    public function it_allows_trainer_for_attachment_on_lesson_they_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = $this->makeLessonInstructedBy($trainer);
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);

        $this->assertTrue($this->policy->uploadToAzure(
            $trainer,
            $attachment->id,
            AzureBlobOriginRequest::LESSON_ATTACHMENTS
        ));
    }

    #[Test]
    public function it_denies_trainer_for_attachment_on_lesson_they_do_not_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = $this->makeLessonInstructedBy(null);
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);

        $this->assertFalse($this->policy->uploadToAzure(
            $trainer,
            $attachment->id,
            AzureBlobOriginRequest::LESSON_ATTACHMENTS
        ));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_denies_upload_for_attachment_whose_lesson_was_soft_deleted(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);
        $lesson->delete();

        $this->assertFalse($this->policy->uploadToAzure($user, $attachment->id, AzureBlobOriginRequest::LESSON_ATTACHMENTS));
    }

    #[Test]
    public function it_denies_trainer_for_entity_origin(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $entity = Entity::factory()->create();

        $this->assertFalse($this->policy->uploadToAzure($trainer, $entity->id, AzureBlobOriginRequest::ENTITY));
    }

    #[Test]
    public function it_denies_trainer_for_tenant_origin(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $tenant = Tenant::factory()->create();

        $this->assertFalse($this->policy->uploadToAzure($trainer, $tenant->id, AzureBlobOriginRequest::TENANT));
    }

    #[Test]
    public function it_defers_to_the_validator_when_origin_id_does_not_exist(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);

        // registro inexistente (ou soft-deleted) não é decidido pela policy; o 422 vem da rule exists do request
        foreach (AzureBlobOriginRequest::cases() as $origin) {
            $this->assertTrue(
                $this->policy->uploadToAzure($trainer, 999999, $origin),
                "Policy should defer to the validator for missing {$origin->value}"
            );
        }
    }

    // -------------------------------------------------------------------------
    // read()
    // -------------------------------------------------------------------------

    #[Test]
    public function it_defers_read_to_the_validator_when_origin_id_does_not_exist(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        foreach ([AzureBlobOriginRequest::LESSON, AzureBlobOriginRequest::LESSON_ATTACHMENTS] as $origin) {
            $this->assertTrue($this->policy->read($student, 999999, $origin));
        }
    }

    #[Test]
    public function it_allows_read_of_public_origins_for_any_role(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $this->assertTrue($this->policy->read($student, Entity::factory()->create()->id, AzureBlobOriginRequest::ENTITY));
        $this->assertTrue($this->policy->read($student, Tenant::factory()->create()->id, AzureBlobOriginRequest::TENANT));
        $this->assertTrue($this->policy->read($student, Newsletter::factory()->create()->id, AzureBlobOriginRequest::NEWSLETTER));
    }

    #[Test]
    public function it_denies_read_of_lesson_and_attachment_for_not_enrolled_student(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);

        $this->assertFalse($this->policy->read($student, $lesson->id, AzureBlobOriginRequest::LESSON));
        $this->assertFalse($this->policy->read($student, $attachment->id, AzureBlobOriginRequest::LESSON_ATTACHMENTS));
    }

    #[Test]
    public function it_allows_read_of_lesson_and_attachment_for_enrolled_student(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);
        $lesson->node->course->users()->attach($student->id);

        $this->assertTrue($this->policy->read($student, $lesson->id, AzureBlobOriginRequest::LESSON));
        $this->assertTrue($this->policy->read($student, $attachment->id, AzureBlobOriginRequest::LESSON_ATTACHMENTS));
    }

    #[Test]
    public function it_denies_read_of_attachment_whose_lesson_was_soft_deleted(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $lesson = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);
        $lesson->delete();

        $this->assertFalse($this->policy->read($admin, $attachment->id, AzureBlobOriginRequest::LESSON_ATTACHMENTS));
    }

    // -------------------------------------------------------------------------
    // Admin / Developer — unrestricted
    // -------------------------------------------------------------------------

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_admin_and_developer_newsletter_origins(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create();
        $origin = AzureBlobOriginRequest::tryFrom($newsletter->getTable());

        $this->assertTrue(
            $this->policy->uploadToAzure($user, $newsletter->id, $origin),
            "{$role} should be allowed for {$origin->value}"
        );
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_admin_and_developer_entity_origins(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $entity = Entity::factory()->create();
        $origin = AzureBlobOriginRequest::tryFrom($entity->getTable());

        $this->assertTrue(
            $this->policy->uploadToAzure($user, $entity->id, $origin),
            "{$role} should be allowed for {$origin->value}"
        );
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_admin_and_developer_lesson_origins(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();
        $origin = AzureBlobOriginRequest::tryFrom($lesson->getTable());

        $this->assertTrue(
            $this->policy->uploadToAzure($user, $lesson->id, $origin),
            "{$role} should be allowed for {$origin->value}"
        );
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_admin_and_developer_tenant_origins(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $tenant = Tenant::factory()->create();
        $origin = AzureBlobOriginRequest::tryFrom($tenant->getTable());

        $this->assertTrue(
            $this->policy->uploadToAzure($user, $tenant->id, $origin),
            "{$role} should be allowed for {$origin->value}"
        );
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_admin_and_developer_lesson_attachment_origins(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $this->makeLessonInstructedBy()->id]);
        $origin = AzureBlobOriginRequest::tryFrom($attachment->getTable());

        $this->assertTrue(
            $this->policy->uploadToAzure($user, $attachment->id, $origin),
            "{$role} should be allowed for {$origin->value}"
        );
    }

    // -------------------------------------------------------------------------
    // Course — thumbnail e vinheta (CoursePolicy::update: instructor_id)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_allows_trainer_for_course_they_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);

        $this->assertTrue($this->policy->uploadToAzure($trainer, $course->id, AzureBlobOriginRequest::COURSE));
    }

    #[Test]
    public function it_denies_trainer_for_course_they_do_not_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create();

        $this->assertFalse($this->policy->uploadToAzure($trainer, $course->id, AzureBlobOriginRequest::COURSE));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_admin_and_developer_for_any_course(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create();

        $this->assertTrue($this->policy->uploadToAzure($user, $course->id, AzureBlobOriginRequest::COURSE));
    }

    #[Test]
    #[DataProvider('courseConsumerRoles')]
    public function it_denies_student_director_and_manager_for_course(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create();

        $this->assertFalse($this->policy->uploadToAzure($user, $course->id, AzureBlobOriginRequest::COURSE));
    }

    public static function courseConsumerRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }
}
