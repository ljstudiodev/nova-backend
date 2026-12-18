<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use App\Repositories\Implementation\PaymentRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentRepositoryTest extends TestCase
{
    private PaymentRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(PaymentRepository::class);
    }

    // --------------------------------------------------------------
    // create()
    // --------------------------------------------------------------

    #[Test]
    public function it_creates_payment()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $dto = PaymentRepositoryDTO::fromArray([
            'transaction_id' => 'tx_create_1',
            'status' => PaymentStatus::PENDING->value,
            'payment_method' => PaymentMethod::INSTANT_TRANSFER->value,
            'value_paid' => 15000,
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);

        $payment = $this->repository->create($dto);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals('tx_create_1', $payment->transaction_id);
        $this->assertEquals(PaymentStatus::PENDING, $payment->status);
        $this->assertEquals(PaymentMethod::INSTANT_TRANSFER, $payment->payment_method);
        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'tx_create_1',
            'value_paid' => 15000,
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);
    }

    // --------------------------------------------------------------
    // getPaymentByIdempotencyKey()
    // --------------------------------------------------------------

    #[Test]
    public function it_finds_a_payment_by_the_create_or_the_cancel_key(): void
    {
        Payment::factory()->create();
        $payment = Payment::factory()->create(['key_create_authorization' => 'create-1', 'key_cancel' => 'cancel-1']);

        $this->assertSame($payment->id, $this->repository->getPaymentByIdempotencyKey('create-1')->id);
        $this->assertSame($payment->id, $this->repository->getPaymentByIdempotencyKey('cancel-1')->id);
    }

    #[Test]
    public function it_fails_when_no_payment_has_the_idempotency_key(): void
    {
        Payment::factory()->create();

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->getPaymentByIdempotencyKey('unknown');
    }

    // --------------------------------------------------------------
    // getPaymentById()
    // --------------------------------------------------------------

    #[Test]
    public function it_gets_payment_by_id()
    {
        $payment = Payment::factory()->create(['transaction_id' => 'tx_lookup']);
        Payment::factory()->create(['transaction_id' => 'tx_other']);

        $result = $this->repository->getPaymentById($payment->id);

        $this->assertInstanceOf(Payment::class, $result);
        $this->assertEquals($payment->id, $result->id);
        $this->assertEquals('tx_lookup', $result->transaction_id);
    }

    #[Test]
    public function it_fails_when_the_payment_id_does_not_exist()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->repository->getPaymentById(99999);
    }

    // --------------------------------------------------------------
    // getPendingPaymentByUserAndCourse()
    // --------------------------------------------------------------

    #[Test]
    public function it_gets_pending_payment_for_user_and_course()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $pending = Payment::factory()->pending()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);

        $result = $this->repository->getPendingPaymentByUserAndCourse($user->id, $course->id);

        $this->assertInstanceOf(Payment::class, $result);
        $this->assertEquals($pending->id, $result->id);
        $this->assertEquals(PaymentStatus::PENDING, $result->status);
    }

    #[Test]
    public function it_returns_null_when_no_pending_payment_exists_for_user_and_course()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        // Existe um pagamento, mas APPROVED (nao pending)
        Payment::factory()->approved()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);

        $result = $this->repository->getPendingPaymentByUserAndCourse($user->id, $course->id);

        $this->assertNull($result);
    }

    #[Test]
    public function it_does_not_match_pending_payment_of_other_user()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course = Course::factory()->create();
        Payment::factory()->pending()->create([
            'user_id' => $user2->id,
            'course_id' => $course->id,
        ]);

        $result = $this->repository->getPendingPaymentByUserAndCourse($user1->id, $course->id);

        $this->assertNull($result);
    }

    #[Test]
    public function it_does_not_match_pending_payment_of_other_course()
    {
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        Payment::factory()->pending()->create([
            'user_id' => $user->id,
            'course_id' => $course2->id,
        ]);

        $result = $this->repository->getPendingPaymentByUserAndCourse($user->id, $course1->id);

        $this->assertNull($result);
    }

    // --------------------------------------------------------------
    // update()
    // --------------------------------------------------------------

    #[Test]
    public function it_updates_payment_status()
    {
        $payment = Payment::factory()->pending()->create();

        $dto = PaymentRepositoryDTO::fromArray([
            'status' => PaymentStatus::APPROVED->value,
        ]);

        $updated = $this->repository->update($payment, $dto);

        $this->assertEquals(PaymentStatus::APPROVED, $updated->status);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::APPROVED->value,
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $payment = Payment::factory()->pending()->pix()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'transaction_id' => 'tx_partial',
        ]);

        // DTO so com status -> demais campos null nao sobrescrevem
        $dto = PaymentRepositoryDTO::fromArray([
            'status' => PaymentStatus::APPROVED->value,
        ]);

        $updated = $this->repository->update($payment, $dto);

        $this->assertEquals(PaymentStatus::APPROVED, $updated->status);
        // Campos preservados
        $this->assertEquals('tx_partial', $updated->transaction_id);
        $this->assertEquals(PaymentMethod::INSTANT_TRANSFER, $updated->payment_method);
        $this->assertEquals($user->id, $updated->user_id);
        $this->assertEquals($course->id, $updated->course_id);
    }

    // --------------------------------------------------------------
    // getPayments() - sem filtros / paginacao
    // --------------------------------------------------------------

    #[Test]
    public function it_gets_payments_with_default_pagination()
    {
        Payment::factory()->count(15)->create();

        $dto = PaymentRepositoryDTO::fromArray([]);
        $result = $this->repository->getPayments($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(10, $result->items());
        $this->assertEquals(15, $result->total());
    }

    #[Test]
    public function it_respects_custom_per_page()
    {
        Payment::factory()->count(10)->create();

        $dto = PaymentRepositoryDTO::fromArray(['perPage' => 5]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(5, $result->items());
    }

    #[Test]
    public function it_gets_all_payments_when_perpage_is_all()
    {
        Payment::factory()->count(12)->create();

        $dto = PaymentRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getPayments($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    // --------------------------------------------------------------
    // getPayments() - filtro transaction_id
    // --------------------------------------------------------------

    #[Test]
    public function it_filters_payments_by_transaction_id()
    {
        $payment = Payment::factory()->create(['transaction_id' => 'tx_filter']);
        Payment::factory()->create(['transaction_id' => 'tx_nope']);

        $dto = PaymentRepositoryDTO::fromArray(['transaction_id' => 'tx_filter']);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($payment->id, $result->items()[0]->id);
    }

    #[Test]
    public function it_filters_payments_by_exact_value_paid()
    {
        $payment = Payment::factory()->create(['value_paid' => 5000]);
        Payment::factory()->create(['value_paid' => 9000]);

        $result = $this->repository->getPayments(PaymentRepositoryDTO::fromArray(['value_paid' => 5000]));

        $this->assertCount(1, $result->items());
        $this->assertEquals($payment->id, $result->items()[0]->id);
    }

    #[Test]
    public function it_filters_payments_by_value_paid_range()
    {
        Payment::factory()->create(['value_paid' => 1000]);
        Payment::factory()->create(['value_paid' => 5000]);
        Payment::factory()->create(['value_paid' => 9000]);

        $result = $this->repository->getPayments(PaymentRepositoryDTO::fromArray(['value_paid' => [2000, 9500]]));

        $this->assertCount(2, $result->items());
    }

    // --------------------------------------------------------------
    // getPayments() - filtro status (single + array)
    // --------------------------------------------------------------

    #[Test]
    public function it_filters_payments_by_single_status()
    {
        Payment::factory()->approved()->create();
        Payment::factory()->pending()->create();
        Payment::factory()->denied()->create();

        $dto = PaymentRepositoryDTO::fromArray(['status' => PaymentStatus::APPROVED->value]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals(PaymentStatus::APPROVED, $result->items()[0]->status);
    }

    #[Test]
    public function it_filters_payments_by_multiple_statuses()
    {
        Payment::factory()->approved()->create();
        Payment::factory()->pending()->create();
        Payment::factory()->denied()->create();

        $dto = PaymentRepositoryDTO::fromArray([
            'status' => [PaymentStatus::APPROVED, PaymentStatus::PENDING],
        ]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(2, $result->items());
    }

    // --------------------------------------------------------------
    // getPayments() - filtro payment_method (single + array)
    // --------------------------------------------------------------

    #[Test]
    public function it_filters_payments_by_single_payment_method()
    {
        Payment::factory()->pix()->create();
        Payment::factory()->debit()->create();
        Payment::factory()->card()->create();

        $dto = PaymentRepositoryDTO::fromArray(['payment_method' => PaymentMethod::INSTANT_TRANSFER->value]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals(PaymentMethod::INSTANT_TRANSFER, $result->items()[0]->payment_method);
    }

    #[Test]
    public function it_filters_payments_by_multiple_payment_methods()
    {
        Payment::factory()->pix()->create();
        Payment::factory()->debit()->create();
        Payment::factory()->card()->create();

        $dto = PaymentRepositoryDTO::fromArray([
            'payment_method' => [PaymentMethod::INSTANT_TRANSFER->value, PaymentMethod::DEBIT->value],
        ]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(2, $result->items());
    }

    // --------------------------------------------------------------
    // getPayments() - filtro user_id (single + array)
    // --------------------------------------------------------------

    #[Test]
    public function it_filters_payments_by_single_user_id()
    {
        $user = User::factory()->create();
        Payment::factory()->create(['user_id' => $user->id]);
        Payment::factory()->create();

        $dto = PaymentRepositoryDTO::fromArray(['user_id' => $user->id]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($user->id, $result->items()[0]->user_id);
    }

    #[Test]
    public function it_filters_payments_by_multiple_user_ids()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        Payment::factory()->create(['user_id' => $user1->id]);
        Payment::factory()->create(['user_id' => $user2->id]);
        Payment::factory()->create();

        $dto = PaymentRepositoryDTO::fromArray(['user_id' => [$user1->id, $user2->id]]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(2, $result->items());
    }

    // --------------------------------------------------------------
    // getPayments() - filtro course_id (single + array)
    // --------------------------------------------------------------

    #[Test]
    public function it_filters_payments_by_single_course_id()
    {
        $course = Course::factory()->create();
        Payment::factory()->create(['course_id' => $course->id]);
        Payment::factory()->create();

        $dto = PaymentRepositoryDTO::fromArray(['course_id' => $course->id]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($course->id, $result->items()[0]->course_id);
    }

    #[Test]
    public function it_filters_payments_by_multiple_course_ids()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        Payment::factory()->create(['course_id' => $course1->id]);
        Payment::factory()->create(['course_id' => $course2->id]);
        Payment::factory()->create();

        $dto = PaymentRepositoryDTO::fromArray(['course_id' => [$course1->id, $course2->id]]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(2, $result->items());
    }

    // --------------------------------------------------------------
    // getPayments() - filtro created_at / updated_at (between)
    // --------------------------------------------------------------

    #[Test]
    public function it_filters_payments_by_created_at_range()
    {
        $inRange = Payment::factory()->create();
        $inRange->created_at = '2026-06-15 10:00:00';
        $inRange->save();

        $outOfRange = Payment::factory()->create();
        $outOfRange->created_at = '2027-01-01 10:00:00';
        $outOfRange->save();

        $dto = PaymentRepositoryDTO::fromArray([
            'created_at' => ['2026-06-01 00:00:00', '2026-06-30 23:59:59'],
        ]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($inRange->id, $result->items()[0]->id);
    }

    #[Test]
    public function it_filters_payments_by_updated_at_range()
    {
        $inRange = Payment::factory()->create();
        $inRange->updated_at = '2026-06-15 10:00:00';
        $inRange->save();

        $outOfRange = Payment::factory()->create();
        $outOfRange->updated_at = '2027-01-01 10:00:00';
        $outOfRange->save();

        $dto = PaymentRepositoryDTO::fromArray([
            'updated_at' => ['2026-06-01 00:00:00', '2026-06-30 23:59:59'],
        ]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($inRange->id, $result->items()[0]->id);
    }

    // --------------------------------------------------------------
    // getPayments() - ordenacao
    // --------------------------------------------------------------

    #[Test]
    public function it_orders_payments_by_column_descending()
    {
        $first = Payment::factory()->create(['transaction_id' => 'tx_aaa']);
        $second = Payment::factory()->create(['transaction_id' => 'tx_bbb']);
        $third = Payment::factory()->create(['transaction_id' => 'tx_ccc']);

        $dto = PaymentRepositoryDTO::fromArray([
            'orderColumn' => 'transaction_id',
            'orderDirection' => OrderDirection::DESC,
        ]);
        $result = $this->repository->getPayments($dto);

        $items = $result->items();
        $this->assertEquals('tx_ccc', $items[0]->transaction_id);
        $this->assertEquals('tx_bbb', $items[1]->transaction_id);
        $this->assertEquals('tx_aaa', $items[2]->transaction_id);
    }

    #[Test]
    public function it_orders_payments_by_id_ascending_by_default()
    {
        $first = Payment::factory()->create();
        $second = Payment::factory()->create();

        $dto = PaymentRepositoryDTO::fromArray([]);
        $result = $this->repository->getPayments($dto);

        $items = $result->items();
        $this->assertEquals($first->id, $items[0]->id);
        $this->assertEquals($second->id, $items[1]->id);
    }

    // --------------------------------------------------------------
    // getPayments() - filtros combinados
    // --------------------------------------------------------------

    #[Test]
    public function it_filters_payments_by_combined_filters()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $match = Payment::factory()->pix()->approved()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);
        // Mesmo user mas status diferente
        Payment::factory()->pix()->pending()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);
        // Outro user
        Payment::factory()->pix()->approved()->create();

        $dto = PaymentRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_method' => PaymentMethod::INSTANT_TRANSFER->value,
            'status' => PaymentStatus::APPROVED->value,
        ]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($match->id, $result->items()[0]->id);
    }

    #[Test]
    public function it_returns_empty_when_no_payments_match_filters()
    {
        Payment::factory()->approved()->create();

        $dto = PaymentRepositoryDTO::fromArray(['status' => PaymentStatus::CANCELED->value]);
        $result = $this->repository->getPayments($dto);

        $this->assertCount(0, $result->items());
        $this->assertEquals(0, $result->total());
    }
}
