<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\DTO\Service\CertificateServiceDTO;
use App\DTO\Service\Course\CourseServiceDTO;
use App\DTO\Service\CustomerServiceDTO;
use App\DTO\Service\EntityServiceDTO;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\DTO\Service\Exam\ExamServiceDTO;
use App\DTO\Service\LessonServiceDTO;
use App\DTO\Service\NewsletterServiceDTO;
use App\DTO\Service\NodeServiceDTO;
use App\DTO\Service\Preference\PreferenceServiceDTO;
use App\DTO\Service\SubscriptionServiceDTO;
use App\DTO\Service\TenantServiceDTO;
use App\DTO\Service\TrailServiceDTO;
use App\DTO\Service\TrainingServiceDTO;
use App\DTO\Service\User\UserProgressServiceDTO;
use App\DTO\Service\User\UserServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\AchievementCriteria;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Trail;
use App\Validators\Achievement\AchievementCriteriaValidator;
use App\Validators\Achievement\AchievementValidator;
use App\Validators\CertificateValidator;
use App\Validators\Course\CourseValidator;
use App\Validators\CustomerValidator;
use App\Validators\EntityValidator;
use App\Validators\Exam\ExamAttemptValidator;
use App\Validators\Exam\ExamQuestionValidator;
use App\Validators\Exam\ExamValidator;
use App\Validators\LessonValidator;
use App\Validators\NewsletterValidator;
use App\Validators\NodeValidator;
use App\Validators\PreferenceValidator;
use App\Validators\SubscriptionValidator;
use App\Validators\TenantValidator;
use App\Validators\TrailValidator;
use App\Validators\TrainingValidator;
use App\Validators\User\UserProgressValidator;
use App\Validators\User\UserValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Validators de update no PATCH: validam so as chaves enviadas.
 * - campo ausente nao e validado (sometimes);
 * - null em coluna NOT NULL -> 422;
 * - null em coluna nullable -> passa;
 * - campo "missing" enviado (mesmo null) -> 422.
 */
class PartialUpdateValidatorsTest extends TestCase
{
    /** [validator, ServiceDTO, payload, chaves com erro (vazio = valido)] */
    public static function payloads(): array
    {
        return [
            'Achievement {is_active:false}' => [AchievementValidator::class, AchievementServiceDTO::class, ['is_active' => false], []],
            'Achievement {description:null}' => [AchievementValidator::class, AchievementServiceDTO::class, ['description' => null], []],
            'Achievement {family_key:null}' => [AchievementValidator::class, AchievementServiceDTO::class, ['family_key' => null], []],
            'Achievement {level:null}' => [AchievementValidator::class, AchievementServiceDTO::class, ['level' => null], ['level']],

            'Node {}' => [NodeValidator::class, NodeServiceDTO::class, [], []],
            'Node {name}' => [NodeValidator::class, NodeServiceDTO::class, ['name' => 'x'], []],
            'Node {name:null}' => [NodeValidator::class, NodeServiceDTO::class, ['name' => null], ['name']],
            'Node {order:null}' => [NodeValidator::class, NodeServiceDTO::class, ['order' => null], ['order']],
            'Node {course_id:null}' => [NodeValidator::class, NodeServiceDTO::class, ['course_id' => null], ['course_id']],

            'Course {price}' => [CourseValidator::class, CourseServiceDTO::class, ['price' => 5], []],
            'Course {is_active:false}' => [CourseValidator::class, CourseServiceDTO::class, ['is_active' => false], []],
            'Course {course_dependency_id:null}' => [CourseValidator::class, CourseServiceDTO::class, ['course_dependency_id' => null], []],
            'Course {certificate_validity_months:null}' => [CourseValidator::class, CourseServiceDTO::class, ['certificate_validity_months' => null], []],
            'Course {price:null}' => [CourseValidator::class, CourseServiceDTO::class, ['price' => null], ['price']],
            'Course {name:null}' => [CourseValidator::class, CourseServiceDTO::class, ['name' => null], ['name']],
            'Course {instructor_id:null}' => [CourseValidator::class, CourseServiceDTO::class, ['instructor_id' => null], ['instructor_id']],

            'Customer {city}' => [CustomerValidator::class, CustomerServiceDTO::class, ['city' => 'SP'], []],
            'Customer {phone:null}' => [CustomerValidator::class, CustomerServiceDTO::class, ['phone' => null], []],
            'Customer {company_name:null}' => [CustomerValidator::class, CustomerServiceDTO::class, ['company_name' => null], ['company_name']],
            'Customer {tenant_id:1} (missing)' => [CustomerValidator::class, CustomerServiceDTO::class, ['tenant_id' => 1], ['tenant_id']],
            'Customer {tenant_id:null} (missing)' => [CustomerValidator::class, CustomerServiceDTO::class, ['tenant_id' => null], ['tenant_id']],

            'Entity {name}' => [EntityValidator::class, EntityServiceDTO::class, ['name' => 'x'], []],

            'Exam {is_active:false}' => [ExamValidator::class, ExamServiceDTO::class, ['is_active' => false], []],
            'Exam {description:null}' => [ExamValidator::class, ExamServiceDTO::class, ['description' => null], ['description']],
            'Exam {course_id:1} (missing)' => [ExamValidator::class, ExamServiceDTO::class, ['course_id' => 1], ['course_id']],
            'Exam {node_id:null} (missing)' => [ExamValidator::class, ExamServiceDTO::class, ['node_id' => null], ['node_id']],

            'Lesson {name}' => [LessonValidator::class, LessonServiceDTO::class, ['name' => 'x'], []],
            'Lesson {name:null}' => [LessonValidator::class, LessonServiceDTO::class, ['name' => null], ['name']],
            'Lesson {order:null}' => [LessonValidator::class, LessonServiceDTO::class, ['order' => null], ['order']],
            'Lesson {node_id:null}' => [LessonValidator::class, LessonServiceDTO::class, ['node_id' => null], ['node_id']],

            'Newsletter {title}' => [NewsletterValidator::class, NewsletterServiceDTO::class, ['title' => 't'], []],
            'Newsletter {user_id:1} (missing)' => [NewsletterValidator::class, NewsletterServiceDTO::class, ['user_id' => 1], ['user_id']],

            'Preference {extras:null}' => [PreferenceValidator::class, PreferenceServiceDTO::class, ['extras' => null], []],
            'Preference {extras}' => [PreferenceValidator::class, PreferenceServiceDTO::class, ['extras' => 'x'], []],

            'Subscription {reason}' => [SubscriptionValidator::class, SubscriptionServiceDTO::class, ['reason' => 'admin_global'], []],
            'Tenant {name}' => [TenantValidator::class, TenantServiceDTO::class, ['name' => 'x'], []],
            'Trail {is_public:false}' => [TrailValidator::class, TrailServiceDTO::class, ['is_public' => false], []],
            'Training {name}' => [TrainingValidator::class, TrainingServiceDTO::class, ['name' => 'x'], []],

            'UserProgress {progress_time:null}' => [UserProgressValidator::class, UserProgressServiceDTO::class, ['progress_time' => null], []],
            'UserProgress {is_completed:false}' => [UserProgressValidator::class, UserProgressServiceDTO::class, ['is_completed' => false], []],
            'UserProgress {user_id:1} (missing)' => [UserProgressValidator::class, UserProgressServiceDTO::class, ['user_id' => 1], ['user_id']],
            'UserProgress {completed_at} (missing)' => [UserProgressValidator::class, UserProgressServiceDTO::class, ['completed_at' => '2026-01-01 00:00:00'], ['completed_at']],

            'User {phone:null}' => [UserValidator::class, UserServiceDTO::class, ['phone' => null], []],
            'User {customer_id:null}' => [UserValidator::class, UserServiceDTO::class, ['customer_id' => null], []],
            'User {name:null}' => [UserValidator::class, UserServiceDTO::class, ['name' => null], ['name']],
            'User {tenant_id:1} (missing)' => [UserValidator::class, UserServiceDTO::class, ['tenant_id' => 1], ['tenant_id']],
        ];
    }

    /** @return string[] chaves com erro de validacao */
    private function errorKeys(callable $validate): array
    {
        try {
            $validate();
            return [];
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }
    }

    #[Test]
    #[DataProvider('payloads')]
    public function it_validates_only_the_sent_keys_on_update(string $validator, string $dto, array $payload, array $expectedErrors)
    {
        $errors = $this->errorKeys(
            fn () => (new $validator())->validate(CrudRules::UPDATE, $dto::fromArray($payload), 999999)
        );

        $this->assertEqualsCanonicalizing($expectedErrors, $errors);
    }

    // ---- recursos que precisam de registro real ----

    #[Test]
    public function certificate_update_accepts_a_partial_payload_and_clears_due_date()
    {
        $certificate = Certificate::factory()->create(['due_date' => '2027-01-01 00:00:00']);

        $errors = $this->errorKeys(fn () => (new CertificateValidator())->validate(
            CertificateServiceDTO::fromArray(['due_date' => null]), CrudRules::UPDATE, $certificate->id
        ));

        $this->assertSame([], $errors);
    }

    #[Test]
    public function certificate_update_rejects_user_id_even_as_null()
    {
        $certificate = Certificate::factory()->create();

        $errors = $this->errorKeys(fn () => (new CertificateValidator())->validate(
            CertificateServiceDTO::fromArray(['user_id' => null]), CrudRules::UPDATE, $certificate->id
        ));

        $this->assertSame(['user_id'], $errors);
    }

    #[Test]
    public function exam_attempt_update_accepts_clearing_completed_at()
    {
        $attempt = ExamAttempt::factory()->create();

        $errors = $this->errorKeys(fn () => (new ExamAttemptValidator())->validate(
            CrudRules::UPDATE, ExamAttemptServiceDTO::fromArray(['completed_at' => null]), $attempt->id
        ));

        $this->assertSame([], $errors);
    }

    #[Test]
    #[DataProvider('examAttemptMissingFields')]
    public function exam_attempt_update_rejects_fields_that_must_be_missing(string $field, mixed $value)
    {
        $attempt = ExamAttempt::factory()->create();

        $errors = $this->errorKeys(fn () => (new ExamAttemptValidator())->validate(
            CrudRules::UPDATE, ExamAttemptServiceDTO::fromArray([$field => $value]), $attempt->id
        ));

        $this->assertSame([$field], $errors);
    }

    public static function examAttemptMissingFields(): array
    {
        return [
            'exam_id' => ['exam_id', 1],
            'exam_id null' => ['exam_id', null],
            'attempt_number' => ['attempt_number', 1],
            'score' => ['score', 3],
            'passed' => ['passed', true],
        ];
    }

    #[Test]
    public function exam_question_update_requires_the_unchanged_exam_id()
    {
        $question = ExamQuestion::factory()->create();

        $valid = $this->errorKeys(fn () => (new ExamQuestionValidator())->validate(
            CrudRules::UPDATE, ExamQuestionServiceDTO::fromArray(['exam_id' => $question->exam_id, 'question' => 'Nova?']), $question->id
        ));
        $missingExam = $this->errorKeys(fn () => (new ExamQuestionValidator())->validate(
            CrudRules::UPDATE, ExamQuestionServiceDTO::fromArray(['question' => 'Nova?']), $question->id
        ));
        $changedExam = $this->errorKeys(fn () => (new ExamQuestionValidator())->validate(
            CrudRules::UPDATE, ExamQuestionServiceDTO::fromArray(['exam_id' => $question->exam_id + 1000]), $question->id
        ));

        $this->assertSame([], $valid);
        $this->assertSame(['exam_id'], $missingExam);
        $this->assertSame(['exam_id'], $changedExam);
    }

    // ---- AchievementCriteria: trocar o alvo depende de "enviado" vs "ausente" ----

    private function criteriaErrors(AchievementCriteria $criteria, array $payload): array
    {
        return $this->errorKeys(fn () => (new AchievementCriteriaValidator())->validate(
            CrudRules::UPDATE, AchievementCriteriaServiceDTO::fromArray($payload), $criteria->id, $criteria
        ));
    }

    #[Test]
    public function criteria_can_switch_the_target_when_the_old_one_is_sent_as_null()
    {
        $criteria = AchievementCriteria::factory()->create(['course_id' => Course::factory()->create()->id, 'target_value' => 1]);
        $trail = Trail::factory()->create();

        $errors = $this->criteriaErrors($criteria, ['metric' => 'trails_completed', 'course_id' => null, 'trail_id' => $trail->id]);

        $this->assertSame([], $errors);
    }

    #[Test]
    public function criteria_cannot_add_a_second_target_without_clearing_the_stored_one()
    {
        $criteria = AchievementCriteria::factory()->create(['course_id' => Course::factory()->create()->id, 'target_value' => 1]);
        $trail = Trail::factory()->create();

        $errors = $this->criteriaErrors($criteria, ['trail_id' => $trail->id]);

        $this->assertSame(['trail_id'], $errors);
    }

    #[Test]
    public function criteria_can_change_the_target_to_another_of_the_same_type()
    {
        $criteria = AchievementCriteria::factory()->create(['course_id' => Course::factory()->create()->id, 'target_value' => 1]);
        $other = Course::factory()->create();

        $this->assertSame([], $this->criteriaErrors($criteria, ['course_id' => $other->id]));
    }

    #[Test]
    public function criteria_update_accepts_an_empty_payload()
    {
        $criteria = AchievementCriteria::factory()->create(['course_id' => Course::factory()->create()->id, 'target_value' => 1]);

        $this->assertSame([], $this->criteriaErrors($criteria, []));
    }
}
