<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\PaymentAuthenticationRepositoryDTO;
use App\Enums\Payment\Payment3DSStatus;
use App\Models\Payment;
use App\Models\PaymentAuthentication;
use App\Repositories\Contracts\PaymentAuthenticationRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentAuthenticationRepositoryTest extends TestCase
{
    #[Test]
    public function it_creates_and_shows_an_authentication()
    {
        $created = $this->authentication();

        $found = $this->repository()->show($created->id);

        $this->assertSame(Payment3DSStatus::PENDING, $found->status);
        $this->assertTrue($found->relationLoaded('payment'));
    }

    #[Test]
    public function it_updates_without_erasing_the_previous_data()
    {
        $authentication = $this->authentication(['xid' => 'xid-1']);

        $updated = $this->repository()->update(PaymentAuthenticationRepositoryDTO::fromArray([
            'status' => Payment3DSStatus::AUTHENTICATED->value,
            'eci' => '05',
        ]), $authentication);

        $this->assertSame(Payment3DSStatus::AUTHENTICATED, $updated->status);
        $this->assertSame('05', $updated->eci);
        $this->assertSame('xid-1', $updated->xid);
    }

    #[Test]
    public function it_filters_the_list()
    {
        $wanted = $this->authentication();
        $this->authentication();

        $result = $this->repository()->list(PaymentAuthenticationRepositoryDTO::fromArray([
            'payment_id' => [$wanted->payment_id],
            'md' => $wanted->md,
            'status' => Payment3DSStatus::PENDING->value,
            'perPage' => 'all',
        ]));

        $this->assertSame([$wanted->id], $result->pluck('id')->all());
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_filters_by_each_column(string $filter, mixed $value, array $attributes)
    {
        $wanted = $this->authentication($attributes);
        $this->authentication();

        $value = $value === ':column' ? $wanted->{$filter} : $value;
        $value = $value === ':array' ? [$wanted->getRawOriginal($filter)] : $value;

        $result = $this->repository()->list(PaymentAuthenticationRepositoryDTO::fromArray([
            $filter => $value,
            'perPage' => 'all',
        ]));

        $this->assertSame([$wanted->id], $result->pluck('id')->all());
    }

    public static function filters(): array
    {
        return [
            'payment_id' => ['payment_id', ':column', []],
            'transaction_id' => ['transaction_id', ':column', []],
            'tx_id' => ['tx_id', 9349151, ['tx_id' => 9349151]],
            'xid' => ['xid', 'xid-1', ['xid' => 'xid-1']],
            'protocol' => ['protocol', '3DS2.2.0', ['protocol' => '3DS2.2.0']],
            'status em lista' => ['status', ':array', ['status' => 'Authenticated']],
            'eci' => ['eci', '05', ['eci' => '05']],
            'ds_trans_id' => ['ds_trans_id', 'ds-1', ['ds_trans_id' => 'ds-1']],
        ];
    }

    #[Test]
    #[DataProvider('dateColumns')]
    public function it_filters_by_date_range(string $column)
    {
        $old = $this->authentication();
        $old->timestamps = false;
        $old->forceFill([$column => '2020-01-15 10:00:00'])->save();
        $this->authentication();

        $result = $this->repository()->list(PaymentAuthenticationRepositoryDTO::fromArray([
            $column => ['2020-01-01 00:00:00', '2020-01-31 23:59:59'],
            'perPage' => 'all',
        ]));

        $this->assertSame([$old->id], $result->pluck('id')->all());
    }

    public static function dateColumns(): array
    {
        return [['created_at'], ['updated_at']];
    }

    #[Test]
    public function it_deletes_an_authentication()
    {
        $authentication = $this->authentication();

        $this->repository()->delete($authentication);

        $this->expectException(ModelNotFoundException::class);
        $this->repository()->show($authentication->id);
    }

    private function authentication(array $override = []): PaymentAuthentication
    {
        return $this->repository()->create(PaymentAuthenticationRepositoryDTO::fromArray($override + [
            'payment_id' => Payment::factory()->create()->id,
            'md' => (string) Str::uuid(),
            'transaction_id' => (string) Str::uuid(),
            'status' => Payment3DSStatus::PENDING->value,
        ]));
    }

    private function repository(): PaymentAuthenticationRepositoryInterface
    {
        return app(PaymentAuthenticationRepositoryInterface::class);
    }
}
