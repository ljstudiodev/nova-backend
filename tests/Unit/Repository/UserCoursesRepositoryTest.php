<?php

namespace Tests\Unit\Repository;

use App\Models\Node;
use App\Models\Exam;
use App\DTO\Repository\Payment\PaymentSyncUserCourseRepositoryDTO;
use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\DTO\Response\User\UserCoursesResponseDTO;
use App\DTO\Response\User\UserCoursesTrainingsResponseDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Models\UserCoursePivot;
use App\Repositories\Implementation\User\UserCoursesRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCoursesRepositoryTest extends TestCase
{
    private UserCoursesRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(UserCoursesRepository::class);
    }

    #[Test]
    public function it_gets_training_based_courses_acquired_by_user_id(){
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        $course3 = Course::factory()->create(['training_id' => $training2->id]);
        $user = User::factory()->create();
        $user->courses()->sync([$course1->id, $course2->id, $course3->id]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['perPage' => 5]);
        $response = $this->repository->getUserCoursesTrainings($dto, $user->id);

        $this->assertCount(3, $response->items());

        foreach ($response->items() as $k => $item){
            $this->assertInstanceOf(UserCoursesTrainingsResponseDTO::class, $item);
            $this->assertEquals($item->user_id, $response[$k]->user_id);
            $this->assertEquals($item->training_id, $response[$k]->training_id);
            $this->assertEquals($item->training_name, $response[$k]->training_name);
            $this->assertEquals($item->course_id, $response[$k]->course_id);
            $this->assertEquals($item->course_name, $response[$k]->course_name);
            $this->assertEquals($item->course_price, $response[$k]->course_price);
        }
    }

    #[Test]
    public function it_gets_training_based_courses_acquired_by_created_at()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user = User::factory()->create();

        $user->courses()->sync([
            $course1->id => ['created_at' => '2026-01-01'],
            $course2->id => ['created_at' => '2026-01-03'],
            $course3->id => ['created_at' => '2026-01-05'],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06']
        ]);

        $response = $this->repository->getUserCoursesTrainings($dto, $user->id);

        $this->assertCount(2, $response->items());
        $this->assertEquals($course2->id, $response->first()->course_id);
        $this->assertEquals($course3->id, $response->last()->course_id);
    }

    #[Test]
    public function it_gets_training_based_courses_acquired_by_updated_at()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user = User::factory()->create();

        $user->courses()->sync([
            $course1->id => ['updated_at' => '2026-01-01'],
            $course2->id => ['updated_at' => '2026-01-03'],
            $course3->id => ['updated_at' => '2026-01-05'],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06']
        ]);

        $response = $this->repository->getUserCoursesTrainings($dto, $user->id);

        $this->assertCount(2, $response->items());
        $this->assertEquals($course2->id, $response->first()->course_id);
        $this->assertEquals($course3->id, $response->last()->course_id);
    }

    #[Test]
    public function it_gets_training_based_courses_filtered_by_completed_at()
    {
        $training = Training::factory()->create();
        $course1  = Course::factory()->create(['training_id' => $training->id]);
        $course2  = Course::factory()->create(['training_id' => $training->id]);
        $course3  = Course::factory()->create(['training_id' => $training->id]);
        $user     = User::factory()->create();

        $user->courses()->sync([
            $course1->id => ['completed_at' => null],
            $course2->id => ['completed_at' => '2026-03-01 10:00:00'],
            $course3->id => ['completed_at' => '2026-03-15 10:00:00'],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'completed_at' => ['2026-02-28', '2026-03-10'],
        ]);
        $response = $this->repository->getUserCoursesTrainings($dto, $user->id);

        $this->assertCount(1, $response->items());
        $this->assertInstanceOf(UserCoursesTrainingsResponseDTO::class, $response->first());
        $this->assertEquals($course2->id, $response->first()->course_id);
    }

    #[Test]
    public function it_gets_user_courses_without_filters()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create(['name' => 'Course A', 'price' => 100.00]);
        $course2 = Course::factory()->create(['name' => 'Course B', 'price' => 200.00]);
        $course3 = Course::factory()->create(['name' => 'Course C', 'price' => 150.00]);

        $user->courses()->attach([
            $course1->id => ['completed_at' => null],
            $course2->id => ['completed_at' => now()],
            $course3->id => ['completed_at' => null],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(3, $result->total());
        $this->assertCount(3, $result->items());

        foreach ($result->items() as $item) {
            $this->assertInstanceOf(UserCoursesResponseDTO::class, $item);
        }

        $this->assertEquals($user->id, $result->items()[0]->user_id);
        $this->assertEquals($user->id, $result->items()[1]->user_id);
        $this->assertEquals($user->id, $result->items()[2]->user_id);
        $this->assertEquals($course1->id, $result->items()[0]->course_id);
        $this->assertEquals($course2->id, $result->items()[1]->course_id);
        $this->assertEquals($course3->id, $result->items()[2]->course_id);
        $this->assertFalse($result->items()[0]->is_completed);
        $this->assertTrue($result->items()[1]->is_completed);
        $this->assertFalse($result->items()[2]->is_completed);
        $this->assertEquals($course1->name, $result->items()[0]->course_name);
        $this->assertEquals($course2->name, $result->items()[1]->course_name);
        $this->assertEquals($course3->name, $result->items()[2]->course_name);
    }

    #[Test]
    public function it_gets_user_courses_filtered_by_course_id()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['completed_at' => null],
            $course2->id => ['completed_at' => now()],
            $course3->id => ['completed_at' => null],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['course_id' => $course2->id]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertInstanceOf(UserCoursesResponseDTO::class, $result->first());
        $this->assertEquals($course2->id, $result->first()->course_id);
    }

    #[Test]
    public function it_gets_user_courses_filtered_by_completed_at()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $completedAt = now()->format('Y-m-d H:i:s');

        $user->courses()->attach([
            $course1->id => ['completed_at' => null],
            $course2->id => ['completed_at' => $completedAt],
            $course3->id => ['completed_at' => $completedAt],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'completed_at' => [now()->subDay()->format('Y-m-d H:i:s'), now()->addDay()->format('Y-m-d H:i:s')]
        ]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());

        foreach ($result->items() as $item) {
            $this->assertInstanceOf(UserCoursesResponseDTO::class, $item);
            $this->assertTrue($item->is_completed);
        }
    }

    #[Test]
    public function it_gets_user_courses_filtered_by_created_at()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['created_at' => '2026-01-01'],
            $course2->id => ['created_at' => '2026-01-03'],
            $course3->id => ['created_at' => '2026-01-05'],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06']
        ]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertEquals($course2->id, $result->first()->course_id);
        $this->assertEquals($course3->id, $result->last()->course_id);
    }

    #[Test]
    public function it_gets_user_courses_filtered_by_updated_at()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['updated_at' => '2026-01-01'],
            $course2->id => ['updated_at' => '2026-01-03'],
            $course3->id => ['updated_at' => '2026-01-05'],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06']
        ]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());
        $this->assertEquals($course2->id, $result->first()->course_id);
        $this->assertEquals($course3->id, $result->last()->course_id);
    }

    #[Test]
    public function it_gets_user_courses_with_custom_pagination()
    {
        $user = User::factory()->create();
        $courses = Course::factory()->count(15)->create();

        foreach ($courses as $course) {
            $user->courses()->attach($course->id, [
                'completed_at' => null,
            ]);
        }

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['perPage' => 5]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(15, $result->total());
        $this->assertCount(5, $result->items());
        $this->assertEquals(5, $result->perPage());
    }

    #[Test]
    public function it_gets_user_courses_with_default_pagination()
    {
        $user = User::factory()->create();
        $courses = Course::factory()->count(15)->create();

        foreach ($courses as $course) {
            $user->courses()->attach($course->id, [
                'completed_at' => null,
            ]);
        }

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(15, $result->total());
        $this->assertCount(10, $result->items());
        $this->assertEquals(10, $result->perPage());
    }

    #[Test]
    public function it_gets_all_user_courses_when_perpage_is_all()
    {
        $user = User::factory()->create();
        $courses = Course::factory()->count(15)->create();

        foreach ($courses as $course) {
            $user->courses()->attach($course->id, [
                'completed_at' => null,
            ]);
        }

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['perPage' => 'all']);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result);
        $this->assertCount(15, $result);

        foreach ($result as $item) {
            $this->assertInstanceOf(UserCoursesResponseDTO::class, $item);
        }
    }

    #[Test]
    public function it_gets_user_courses_with_combined_filters()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['completed_at' => null],
            $course2->id => ['completed_at' => now()],
            $course3->id => ['completed_at' => now()],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'course_id' => $course2->id,
        ]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertInstanceOf(UserCoursesResponseDTO::class, $result->first());
        $this->assertEquals($course2->id, $result->first()->course_id);
        $this->assertTrue($result->first()->is_completed);
    }

    #[Test]
    public function it_returns_empty_result_when_user_has_no_courses()
    {
        $user = User::factory()->create();

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(0, $result->total());
        $this->assertCount(0, $result->items());
    }

    #[Test]
    public function it_excludes_soft_deleted_user_courses()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['completed_at' => null],
            $course2->id => ['completed_at' => now()],
        ]);

        DB::table('user_has_courses')
            ->where('user_id', $user->id)
            ->where('course_id', $course1->id)
            ->update(['deleted_at' => now()]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertInstanceOf(UserCoursesResponseDTO::class, $result->first());
        $this->assertEquals($course2->id, $result->first()->course_id);
    }

    #[Test]
    public function it_only_returns_courses_for_specified_user()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user1->courses()->attach($course1->id, ['completed_at' => null]);
        $user2->courses()->attach($course2->id, ['completed_at' => now()]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([]);
        $result = $this->repository->getUserCourses($dto, $user1->id);

        $this->assertEquals(1, $result->total());
        $this->assertCount(1, $result->items());
        $this->assertInstanceOf(UserCoursesResponseDTO::class, $result->first());
        $this->assertEquals($user1->id, $result->first()->user_id);
        $this->assertEquals($course1->id, $result->first()->course_id);
    }

    #[Test]
    public function it_gets_user_courses_filtered_by_vendor_id()
    {
        $vendor1 = User::factory()->create();
        $vendor2 = User::factory()->create();
        $user    = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['completed_at' => null,  'vendor_id' => $vendor1->id],
            $course2->id => ['completed_at' => now(), 'vendor_id' => $vendor2->id],
            $course3->id => ['completed_at' => null,  'vendor_id' => $vendor1->id],
        ]);

        $dto    = UserCoursesFiltersRepositoryDTO::fromArray(['vendor_id' => $vendor1->id]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertEquals(2, $result->total());
        $this->assertCount(2, $result->items());

        foreach ($result->items() as $item) {
            $this->assertInstanceOf(UserCoursesResponseDTO::class, $item);
            $this->assertEquals($vendor1->id, $item->vendor_id);
        }
    }

    #[Test]
    public function it_gets_user_courses_returns_vendor_id_in_response()
    {
        $vendor = User::factory()->create();
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        $user->courses()->attach($course->id, [
            'completed_at' => null,
            'vendor_id'    => $vendor->id,
        ]);

        $dto    = UserCoursesFiltersRepositoryDTO::fromArray([]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertCount(1, $result->items());
        $this->assertInstanceOf(UserCoursesResponseDTO::class, $result->first());
        $this->assertEquals($vendor->id, $result->first()->vendor_id);
    }

    #[Test]
    public function it_gets_user_courses_returns_null_vendor_id_when_not_set()
    {
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        $user->courses()->attach($course->id, [
            'completed_at' => null,
        ]);

        $dto    = UserCoursesFiltersRepositoryDTO::fromArray([]);
        $result = $this->repository->getUserCourses($dto, $user->id);

        $this->assertCount(1, $result->items());
        $this->assertNull($result->first()->vendor_id);
    }

    #[Test]
    public function it_gets_training_based_courses_acquired_by_user_id_with_order_column_and_order_direction_set(){
        $training1 = Training::factory()->create(['name' => 'TrainingZ']);
        $training2 = Training::factory()->create(['name' => 'TrainingB']);
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        $course3 = Course::factory()->create(['training_id' => $training2->id]);
        $user = User::factory()->create();
        $user->courses()->sync([$course1->id, $course2->id, $course3->id]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([
            'perPage' => 5,
            'orderColumn' => 'training_name',
            'orderDirection' => OrderDirection::DESC,
        ]);
        $response = $this->repository->getUserCoursesTrainings($dto, $user->id);

        $this->assertCount(3, $response->items());

        $this->assertEquals($training1->name, $response[0]->training_name);
        $this->assertEquals($training2->name, $response[1]->training_name);
        $this->assertEquals($training2->name, $response[2]->training_name);
    }

    #[Test]
    public function it_gets_all_training_based_courses_when_perpage_is_all()
    {
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        $course3 = Course::factory()->create(['training_id' => $training2->id]);
        $user = User::factory()->create();
        $user->courses()->sync([$course1->id, $course2->id, $course3->id]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['perPage' => 'all']);
        $response = $this->repository->getUserCoursesTrainings($dto, $user->id);

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $response);
        $this->assertCount(3, $response);

        foreach ($response as $item) {
            $this->assertInstanceOf(UserCoursesTrainingsResponseDTO::class, $item);
        }
    }

    // --------------------------------------------------------------
    // syncWithPayment()
    // --------------------------------------------------------------

    #[Test]
    public function it_creates_user_course_with_payment_id_when_record_does_not_exist()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $payment = Payment::factory()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);

        $dto = PaymentSyncUserCourseRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $payment->id,
        ]);

        $pivot = $this->repository->syncWithPayment($dto);

        $this->assertInstanceOf(UserCoursePivot::class, $pivot);
        $this->assertEquals($user->id, $pivot->user_id);
        $this->assertEquals($course->id, $pivot->course_id);
        $this->assertEquals($payment->id, $pivot->payment_id);

        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $payment->id,
        ]);
    }

    #[Test]
    public function it_updates_payment_id_when_user_course_already_exists()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $oldPayment = Payment::factory()->canceled()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);
        $newPayment = Payment::factory()->approved()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);

        // Vinculo previo (ex: tentativa anterior que expirou)
        UserCoursePivot::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $oldPayment->id,
        ]);

        $dto = PaymentSyncUserCourseRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $newPayment->id,
        ]);

        $pivot = $this->repository->syncWithPayment($dto);

        $this->assertEquals($newPayment->id, $pivot->payment_id);

        // Apenas 1 registro (updateOrCreate respeita unique(user_id, course_id))
        $this->assertEquals(1, UserCoursePivot::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->count());

        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $newPayment->id,
        ]);
    }

    #[Test]
    public function it_is_idempotent_when_called_with_same_payment()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $payment = Payment::factory()->approved()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);

        $dto = PaymentSyncUserCourseRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $payment->id,
        ]);

        $first = $this->repository->syncWithPayment($dto);
        $second = $this->repository->syncWithPayment($dto);

        // Pivot herda incrementing=false, entao id pode nao ser preenchido.
        // Verifica via where: deve existir 1 unico registro com mesmo payment_id
        $this->assertEquals($first->user_id, $second->user_id);
        $this->assertEquals($first->course_id, $second->course_id);
        $this->assertEquals($first->payment_id, $second->payment_id);
        $this->assertEquals(1, UserCoursePivot::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->count());
    }

    #[Test]
    public function it_keeps_separate_records_for_different_user_course_pairs()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course = Course::factory()->create();
        $payment1 = Payment::factory()->create(['user_id' => $user1->id, 'course_id' => $course->id]);
        $payment2 = Payment::factory()->create(['user_id' => $user2->id, 'course_id' => $course->id]);

        $this->repository->syncWithPayment(PaymentSyncUserCourseRepositoryDTO::fromArray([
            'user_id' => $user1->id,
            'course_id' => $course->id,
            'payment_id' => $payment1->id,
        ]));

        $this->repository->syncWithPayment(PaymentSyncUserCourseRepositoryDTO::fromArray([
            'user_id' => $user2->id,
            'course_id' => $course->id,
            'payment_id' => $payment2->id,
        ]));

        $this->assertEquals(2, UserCoursePivot::where('course_id', $course->id)->count());
        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $user1->id,
            'payment_id' => $payment1->id,
        ]);
        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $user2->id,
            'payment_id' => $payment2->id,
        ]);
    }

    #[Test]
    public function it_finds_a_soft_deleted_user_course_on_sync_with_payment_instead_of_inserting_a_duplicate()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $oldPayment = Payment::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
        $newPayment = Payment::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->repository->syncWithPayment(PaymentSyncUserCourseRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $oldPayment->id,
        ]));
        UserCoursePivot::where('user_id', $user->id)->where('course_id', $course->id)->delete();

        $pivot = $this->repository->syncWithPayment(PaymentSyncUserCourseRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_id' => $newPayment->id,
        ]));

        $this->assertTrue($pivot->trashed());
        $this->assertEquals($newPayment->id, $pivot->payment_id);
        $this->assertEquals(1, UserCoursePivot::withTrashed()->where('user_id', $user->id)->where('course_id', $course->id)->count());
    }

    // --------------------------------------------------------------
    // restoreUserCourse()
    // --------------------------------------------------------------

    #[Test]
    public function it_restores_a_soft_deleted_user_course_keeping_its_data()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $user->courses()->attach($course->id, ['completed_at' => '2026-01-10 10:00:00']);
        UserCoursePivot::where('user_id', $user->id)->where('course_id', $course->id)->delete();

        $pivot = UserCoursePivot::withTrashed()->where('user_id', $user->id)->where('course_id', $course->id)->first();
        $this->assertTrue($pivot->trashed());

        $this->repository->restoreUserCourse($pivot);

        $restored = UserCoursePivot::where('user_id', $user->id)->where('course_id', $course->id)->first();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertEquals('2026-01-10 10:00:00', $restored->completed_at);
    }

    #[Test]
    public function it_makes_the_restored_enrollment_visible_through_the_user_courses_relation_again()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $user->courses()->attach($course->id);
        UserCoursePivot::where('user_id', $user->id)->where('course_id', $course->id)->delete();
        $this->assertCount(0, $user->courses()->get());

        $pivot = UserCoursePivot::withTrashed()->where('user_id', $user->id)->where('course_id', $course->id)->first();
        $this->repository->restoreUserCourse($pivot);

        $this->assertCount(1, $user->courses()->get());
    }

    // -------------------------------------------------------------------------
    // getTrailFromUserCourses
    // -------------------------------------------------------------------------

    #[Test]
    public function it_gets_trail_candidate_containing_a_recently_completed_course()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $trail = Trail::factory()->create(['created_by' => $user->id]);
        $trail->courses()->attach([
            $course1->id => ['order' => 1],
            $course2->id => ['order' => 2],
        ]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['course_id' => [$course1->id]]);
        $result = $this->repository->getTrailFromUserCourses($dto, $user);

        $this->assertCount(1, $result);
        $this->assertTrue($result->first()->is($trail));
        $this->assertTrue($result->first()->relationLoaded('courses'));
    }

    #[Test]
    public function it_excludes_trails_already_marked_as_completed_from_candidates()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $trail = Trail::factory()->create([
            'created_by' => $user->id,
            'completed_at' => now(),
        ]);
        $trail->courses()->attach($course->id, ['order' => 1]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['course_id' => [$course->id]]);
        $result = $this->repository->getTrailFromUserCourses($dto, $user);

        $this->assertCount(0, $result);
    }

    #[Test]
    public function it_excludes_trails_that_do_not_contain_any_of_the_given_courses()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $trail = Trail::factory()->create(['created_by' => $user->id]);
        $trail->courses()->attach($course1->id, ['order' => 1]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['course_id' => [$course2->id]]);
        $result = $this->repository->getTrailFromUserCourses($dto, $user);

        $this->assertCount(0, $result);
    }

    #[Test]
    public function it_only_gets_trail_candidates_created_by_the_given_user()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course = Course::factory()->create();

        $trail1 = Trail::factory()->create(['created_by' => $user1->id]);
        $trail1->courses()->attach($course->id, ['order' => 1]);

        $trail2 = Trail::factory()->create(['created_by' => $user2->id]);
        $trail2->courses()->attach($course->id, ['order' => 1]);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['course_id' => [$course->id]]);
        $result = $this->repository->getTrailFromUserCourses($dto, $user1);

        $this->assertCount(1, $result);
        $this->assertTrue($result->first()->is($trail1));
    }

    // -------------------------------------------------------------------------
    // getCompletedCourseIdsByUser
    // -------------------------------------------------------------------------

    #[Test]
    public function it_gets_only_completed_course_ids_for_the_user()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();

        $user->courses()->attach([
            $course1->id => ['completed_at' => now()],
            $course2->id => ['completed_at' => null],
            $course3->id => ['completed_at' => now()],
        ]);

        $result = $this->repository->getCompletedCourseIdsByUser($user);

        $this->assertCount(2, $result);
        $this->assertTrue($result->contains($course1->id));
        $this->assertTrue($result->contains($course3->id));
        $this->assertFalse($result->contains($course2->id));
    }

    #[Test]
    public function it_returns_empty_collection_when_user_has_no_completed_courses()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $user->courses()->attach($course->id, ['completed_at' => null]);

        $result = $this->repository->getCompletedCourseIdsByUser($user);

        $this->assertCount(0, $result);
    }

    #[Test]
    public function it_does_not_mix_completed_course_ids_between_users()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course = Course::factory()->create();

        $user1->courses()->attach($course->id, ['completed_at' => null]);
        $user2->courses()->attach($course->id, ['completed_at' => now()]);

        $result = $this->repository->getCompletedCourseIdsByUser($user1);

        $this->assertCount(0, $result);
    }

    #[Test]
    public function it_returns_the_course_final_exam_on_user_courses_regardless_of_is_active()
    {
        $user = User::factory()->create();
        $withActive = Course::factory()->create();
        $withInactive = Course::factory()->create();
        $withoutExam = Course::factory()->create();
        $activeExam = Exam::factory()->create(['course_id' => $withActive->id, 'node_id' => null, 'is_active' => true]);
        $inactiveExam = Exam::factory()->create(['course_id' => $withInactive->id, 'node_id' => null, 'is_active' => false]);

        $user->courses()->attach([
            $withActive->id => [],
            $withInactive->id => [],
            $withoutExam->id => [],
        ]);

        $result = $this->repository->getUserCourses(UserCoursesFiltersRepositoryDTO::fromArray([]), $user->id)
            ->getCollection()
            ->keyBy('course_id');

        $this->assertEquals($activeExam->id, $result[$withActive->id]->exam_id);
        $this->assertEquals($activeExam->name, $result[$withActive->id]->exam_name);
        $this->assertTrue($result[$withActive->id]->exam_is_active);
        $this->assertEquals($inactiveExam->id, $result[$withInactive->id]->exam_id);
        $this->assertFalse($result[$withInactive->id]->exam_is_active);
        $this->assertNull($result[$withoutExam->id]->exam_id);
        $this->assertNull($result[$withoutExam->id]->exam_name);
        $this->assertNull($result[$withoutExam->id]->exam_is_active);
    }

    #[Test]
    public function it_ignores_node_exams_on_user_courses()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => $node->id, 'is_active' => true]);
        $user->courses()->attach($course->id, []);

        $result = $this->repository->getUserCourses(UserCoursesFiltersRepositoryDTO::fromArray([]), $user->id);

        $this->assertCount(1, $result->items());
        $this->assertNull($result->items()[0]->exam_id);
    }

    #[Test]
    public function it_ignores_soft_deleted_exams_on_user_courses()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => true]);
        $exam->delete();
        $user->courses()->attach($course->id, []);

        $result = $this->repository->getUserCourses(UserCoursesFiltersRepositoryDTO::fromArray([]), $user->id);

        $this->assertCount(1, $result->items());
        $this->assertNull($result->items()[0]->exam_id);
    }

    #[Test]
    public function it_keeps_the_pivot_dates_when_the_exam_is_joined()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => true]);
        $user->courses()->attach($course->id, [
            'created_at' => '2026-01-10 10:00:00',
            'updated_at' => '2026-01-11 11:00:00',
        ]);

        $item = $this->repository->getUserCourses(UserCoursesFiltersRepositoryDTO::fromArray([]), $user->id)->items()[0];

        $this->assertEquals('2026-01-10 10:00:00', $item->created_at);
        $this->assertEquals('2026-01-11 11:00:00', $item->updated_at);
    }

    #[Test]
    public function it_returns_the_course_thumbnail_path_in_user_courses_and_trainings()
    {
        $subject = '/blobServices/default/containers/c/blobs/courses/1/thumbnail.png';
        $course = Course::factory()->create(['thumbnail_path' => $subject]);
        $user = User::factory()->create();
        $user->courses()->attach($course->id);

        $dto = UserCoursesFiltersRepositoryDTO::fromArray([]);

        $this->assertSame($subject, $this->repository->getUserCourses($dto, $user->id)->first()->thumbnail_path);
        $this->assertSame($subject, $this->repository->getUserCoursesTrainings($dto, $user->id)->first()->thumbnail_path);
    }
}
