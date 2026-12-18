<?php

namespace Tests\Unit\Model;

use App\Enums\NfseStatus;
use App\Models\Nfse;
use App\Models\Payment;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseTest extends TestCase
{
    #[Test]
    public function it_casts_status_to_the_nfse_status_enum()
    {
        $nfse = Nfse::factory()->issued()->create();

        $this->assertInstanceOf(NfseStatus::class, $nfse->status);
        $this->assertSame(NfseStatus::ISSUED, $nfse->status);
    }

    #[Test]
    public function it_belongs_to_a_payment()
    {
        $payment = Payment::factory()->create();
        $nfse = Nfse::factory()->create(['payment_id' => $payment->id]);

        $this->assertTrue($nfse->payment->is($payment));
    }

    #[Test]
    public function it_soft_deletes()
    {
        $nfse = Nfse::factory()->create();

        $nfse->delete();

        $this->assertSoftDeleted('nfes', ['id' => $nfse->id]);
    }

    #[Test]
    public function invoice_id_must_be_unique()
    {
        Nfse::factory()->create(['invoice_id' => 'inv_duplicate']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Nfse::factory()->create(['invoice_id' => 'inv_duplicate']);
    }
}
