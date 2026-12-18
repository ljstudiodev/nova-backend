<?php

namespace Tests\Unit\DTO;

use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Repository\CertificateRepositoryDTO;
use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Repository\CustomerRepositoryDTO;
use App\DTO\Repository\EntityRepositoryDTO;
use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\DTO\Repository\Exam\ExamQuestionRepositoryDTO;
use App\DTO\Repository\Exam\ExamRepositoryDTO;
use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\DTO\Repository\NewsletterRepositoryDTO;
use App\DTO\Repository\NodeRepositoryDTO;
use App\DTO\Repository\Preference\PreferenceRepositoryDTO;
use App\DTO\Repository\SubscriptionRepositoryDTO;
use App\DTO\Repository\TenantRepositoryDTO;
use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\DTO\Repository\TrainingRepositoryDTO;
use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Contrato dos DTOs usados no update parcial (PATCH): "sent" guarda as chaves que vieram na request
 * e toUpdateArray() devolve so as colunas enviadas, sem distinguir de "null explicito".
 */
class SentFieldsDtoTest extends TestCase
{
    public static function dtos(): array
    {
        $classes = [
            // service
            AchievementServiceDTO::class, AchievementCriteriaServiceDTO::class, CertificateServiceDTO::class,
            CourseServiceDTO::class, CustomerServiceDTO::class, EntityServiceDTO::class, ExamServiceDTO::class,
            ExamAttemptServiceDTO::class, ExamQuestionServiceDTO::class, LessonServiceDTO::class,
            NewsletterServiceDTO::class, NodeServiceDTO::class, PreferenceServiceDTO::class,
            SubscriptionServiceDTO::class, TenantServiceDTO::class, TrailServiceDTO::class, TrainingServiceDTO::class,
            UserServiceDTO::class, UserProgressServiceDTO::class,
            // repository
            AchievementRepositoryDTO::class, AchievementCriteriaRepositoryDTO::class, CertificateRepositoryDTO::class,
            CourseRepositoryDTO::class, CustomerRepositoryDTO::class, EntityRepositoryDTO::class,
            ExamRepositoryDTO::class, ExamAttemptRepositoryDTO::class, ExamQuestionRepositoryDTO::class,
            LessonRepositoryDTO::class, NewsletterRepositoryDTO::class, NodeRepositoryDTO::class,
            PreferenceRepositoryDTO::class, SubscriptionRepositoryDTO::class, TenantRepositoryDTO::class,
            TrailRepositoryDTO::class, TrainingRepositoryDTO::class, UserRepositoryDTO::class,
            UserProgressRepositoryDTO::class,
        ];

        $cases = [];
        foreach ($classes as $class) {
            $cases[class_basename($class)] = [$class];
        }
        return $cases;
    }

    /** Primeiras colunas do toArray() do DTO (todas aceitam null no fromArray). */
    private function columns(string $dtoClass, int $limit): array
    {
        return array_slice(array_keys($dtoClass::fromArray([])->toArray()), 0, $limit);
    }

    #[Test]
    #[DataProvider('dtos')]
    public function it_has_no_sent_fields_when_the_payload_is_empty(string $dtoClass)
    {
        $dto = $dtoClass::fromArray([]);

        $this->assertSame([], $dto->sent);
        $this->assertSame([], $dto->toUpdateArray());
    }

    #[Test]
    #[DataProvider('dtos')]
    public function it_records_exactly_the_keys_that_were_sent(string $dtoClass)
    {
        $columns = $this->columns($dtoClass, 2);
        $dto = $dtoClass::fromArray(array_fill_keys($columns, null));

        $this->assertSame($columns, $dto->sent);
        foreach ($columns as $column) {
            $this->assertTrue($dto->has($column));
        }
    }

    #[Test]
    #[DataProvider('dtos')]
    public function it_keeps_an_explicit_null_in_the_update_array(string $dtoClass)
    {
        $column = $this->columns($dtoClass, 1)[0];

        $dto = $dtoClass::fromArray([$column => null]);

        $this->assertArrayHasKey($column, $dto->toUpdateArray());
        $this->assertNull($dto->toUpdateArray()[$column]);
    }

    #[Test]
    #[DataProvider('dtos')]
    public function it_leaves_out_of_the_update_array_the_columns_that_were_not_sent(string $dtoClass)
    {
        [$sent, $notSent] = $this->columns($dtoClass, 2);

        $dto = $dtoClass::fromArray([$sent => null]);

        $this->assertSame([$sent], array_keys($dto->toUpdateArray()));
        $this->assertFalse($dto->has($notSent));
        $this->assertArrayNotHasKey($notSent, $dto->toUpdateArray());
    }

    #[Test]
    #[DataProvider('dtos')]
    public function it_does_not_expose_sent_keys_that_are_not_columns_of_the_dto(string $dtoClass)
    {
        $column = $this->columns($dtoClass, 1)[0];

        $dto = $dtoClass::fromArray([$column => null, '__not_a_column__' => 1]);

        $this->assertTrue($dto->has('__not_a_column__'));
        $this->assertSame([$column], array_keys($dto->toUpdateArray()));
    }

    #[Test]
    #[DataProvider('dtos')]
    public function it_keeps_to_array_complete_for_create_and_list(string $dtoClass)
    {
        $column = $this->columns($dtoClass, 1)[0];

        $full = $dtoClass::fromArray([$column => null])->toArray();

        $this->assertSame(array_keys($dtoClass::fromArray([])->toArray()), array_keys($full));
    }

    #[Test]
    public function it_distinguishes_an_explicit_null_from_an_absent_field()
    {
        $absent = AchievementServiceDTO::fromArray(['name' => 'Nome']);
        $explicitNull = AchievementServiceDTO::fromArray(['name' => 'Nome', 'description' => null]);

        $this->assertNull($absent->description);
        $this->assertNull($explicitNull->description);
        $this->assertFalse($absent->has('description'));
        $this->assertTrue($explicitNull->has('description'));
        $this->assertSame(['name' => 'Nome'], $absent->toUpdateArray());
        $this->assertSame(['name' => 'Nome', 'description' => null], $explicitNull->toUpdateArray());
    }

    #[Test]
    public function it_keeps_false_as_a_sent_value()
    {
        $dto = AchievementServiceDTO::fromArray(['is_active' => false]);

        $this->assertSame(['is_active' => false], $dto->toUpdateArray());
    }

    #[Test]
    public function repository_dto_built_from_the_service_update_array_carries_only_what_was_sent()
    {
        $service = NodeServiceDTO::fromArray(['order' => 4]);

        $repository = NodeRepositoryDTO::fromArray($service->toUpdateArray());

        $this->assertSame(['order'], $repository->sent);
        $this->assertSame(['order' => 4], $repository->toUpdateArray());
    }

    #[Test]
    public function achievement_criteria_repository_dto_keeps_null_and_zero_in_to_array()
    {
        $array = AchievementCriteriaRepositoryDTO::fromArray([
            'course_id' => null,
            'trail_id' => 9,
            'target_value' => 0,
        ])->toArray();

        $this->assertArrayHasKey('course_id', $array);
        $this->assertNull($array['course_id']);
        $this->assertSame(9, $array['trail_id']);
        $this->assertSame(0, $array['target_value']);
    }
}
