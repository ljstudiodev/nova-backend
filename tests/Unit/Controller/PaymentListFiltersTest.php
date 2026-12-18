<?php

namespace Tests\Unit\Controller;

use App\Enums\Payment\PaymentStatus;
use App\Enums\RoleNames;
use App\Models\Payment;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Listagem com service e repository reais: filtros e ordenação usados pela tela de pagamentos. */
class PaymentListFiltersTest extends TestCase
{
    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

    #[Test]
    public function it_filters_by_one_or_more_statuses()
    {
        $approved = Payment::factory()->create(['status' => PaymentStatus::APPROVED]);
        $pending = Payment::factory()->create(['status' => PaymentStatus::PENDING]);
        Payment::factory()->create(['status' => PaymentStatus::DENIED]);

        $this->assertSame([$approved->id], $this->ids('status=APPROVED'));
        $this->assertSame([$approved->id, $pending->id], $this->ids('status[]=APPROVED&status[]=PENDING'));
    }

    #[Test]
    public function it_filters_and_orders_by_value()
    {
        $expensive = Payment::factory()->create(['value_paid' => 5000]);
        $cheap = Payment::factory()->create(['value_paid' => 1000]);

        $this->assertSame([$cheap->id], $this->ids('value_paid=1000'));
        $this->assertSame([$expensive->id, $cheap->id], $this->ids('orderColumn=value_paid&orderDirection=DESC'));
    }

    #[Test]
    public function it_rejects_an_unknown_status()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::ADMIN->value))
            ->getJson('/api/payments/list?status=FOO', self::HEADERS)
            ->assertStatus(422);
    }

    private function ids(string $query): array
    {
        return $this->actingAs($this->authenticatedUser(RoleNames::ADMIN->value))
            ->getJson('/api/payments/list?' . $query, self::HEADERS)
            ->assertOk()
            ->json('data.*.id');
    }
}
