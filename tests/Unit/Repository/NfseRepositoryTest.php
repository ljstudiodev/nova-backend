<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\NfseRepositoryDTO;
use App\Models\Nfse;
use App\Models\Payment;
use App\Models\User;
use App\Repositories\Implementation\NfseRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseRepositoryTest extends TestCase
{
    private NfseRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new NfseRepository(new Nfse());
    }

    #[Test]
    public function it_creates_a_new_nfse_record()
    {
        $payment = Payment::factory()->create();

        $this->repository->create(NfseRepositoryDTO::fromArray([
            'invoice_id' => 'inv_abc123',
            'payment_id' => $payment->id,
            'status' => 'queued',
        ]));

        $this->assertDatabaseHas('nfes', [
            'invoice_id' => 'inv_abc123',
            'payment_id' => $payment->id,
            'status' => 'queued',
        ]);
    }

    #[Test]
    public function it_finds_nfse_by_invoice_id()
    {
        $nfse = Nfse::factory()->create(['invoice_id' => 'inv_xyz789']);

        $found = $this->repository->getNfeByInvoiceId(
            NfseRepositoryDTO::fromArray(['invoice_id' => 'inv_xyz789'])
        );

        $this->assertSame($nfse->id, $found->id);
    }

    #[Test]
    public function it_throws_model_not_found_when_invoice_id_is_not_found()
    {
        $this->expectException(ModelNotFoundException::class);
        $this->repository->getNfeByInvoiceId(
            NfseRepositoryDTO::fromArray(['invoice_id' => 'inv_does_not_exist'])
        );
    }

    #[Test]
    public function it_updates_an_existing_nfse_record()
    {
        $nfse = Nfse::factory()->queued()->create();

        $updated = $this->repository->update(
            NfseRepositoryDTO::fromArray(['status' => 'issued']),
            $nfse
        );

        $this->assertSame('issued', $updated->status->value);
        $this->assertDatabaseHas('nfes', ['id' => $nfse->id, 'status' => 'issued']);
    }

    #[Test]
    public function it_filters_by_invoice_id()
    {
        $matching = Nfse::factory()->create(['invoice_id' => 'inv_target']);
        Nfse::factory()->create(['invoice_id' => 'inv_other']);

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([
            'invoice_id' => 'inv_target',
            'perPage' => 'all',
        ]));

        $this->assertCount(1, $results);
        $this->assertSame($matching->id, $results->first()->id);
    }

    #[Test]
    public function it_filters_by_an_array_of_invoice_ids()
    {
        $matchingOne = Nfse::factory()->create(['invoice_id' => 'inv_one']);
        $matchingTwo = Nfse::factory()->create(['invoice_id' => 'inv_two']);
        Nfse::factory()->create(['invoice_id' => 'inv_other']);

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([
            'invoice_id' => ['inv_one', 'inv_two'],
            'perPage' => 'all',
        ]));

        $this->assertCount(2, $results);
        $this->assertEqualsCanonicalizing(
            [$matchingOne->id, $matchingTwo->id],
            $results->pluck('id')->all()
        );
    }

    #[Test]
    public function it_filters_by_payment_id()
    {
        $payment = Payment::factory()->create();
        $matching = Nfse::factory()->create(['payment_id' => $payment->id]);
        Nfse::factory()->create();

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([
            'payment_id' => $payment->id,
            'perPage' => 'all',
        ]));

        $this->assertCount(1, $results);
        $this->assertSame($matching->id, $results->first()->id);
    }

    #[Test]
    public function it_filters_by_an_array_of_payment_ids()
    {
        $paymentOne = Payment::factory()->create();
        $paymentTwo = Payment::factory()->create();
        $matchingOne = Nfse::factory()->create(['payment_id' => $paymentOne->id]);
        $matchingTwo = Nfse::factory()->create(['payment_id' => $paymentTwo->id]);
        Nfse::factory()->create();

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([
            'payment_id' => [$paymentOne->id, $paymentTwo->id],
            'perPage' => 'all',
        ]));

        $this->assertCount(2, $results);
        $this->assertEqualsCanonicalizing(
            [$matchingOne->id, $matchingTwo->id],
            $results->pluck('id')->all()
        );
    }

    #[Test]
    public function it_filters_by_status()
    {
        Nfse::factory()->issued()->create();
        $canceled = Nfse::factory()->canceled()->create();

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([
            'status' => 'canceled',
            'perPage' => 'all',
        ]));

        $this->assertCount(1, $results);
        $this->assertSame($canceled->id, $results->first()->id);
    }

    #[Test]
    public function it_filters_by_an_array_of_statuses()
    {
        $issued = Nfse::factory()->issued()->create();
        $canceled = Nfse::factory()->canceled()->create();
        Nfse::factory()->error()->create();

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([
            'status' => ['issued', 'canceled'],
            'perPage' => 'all',
        ]));

        $this->assertCount(2, $results);
        $this->assertEqualsCanonicalizing(
            [$issued->id, $canceled->id],
            $results->pluck('id')->all()
        );
    }

    #[Test]
    public function it_filters_by_user_id_through_the_payment_relationship()
    {
        $user = User::factory()->create();
        $payment = Payment::factory()->create(['user_id' => $user->id]);
        $matching = Nfse::factory()->create(['payment_id' => $payment->id]);
        Nfse::factory()->create();

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'perPage' => 'all',
        ]));

        $this->assertCount(1, $results);
        $this->assertSame($matching->id, $results->first()->id);
    }

    #[Test]
    public function it_paginates_results_by_default()
    {
        Nfse::factory()->count(15)->create();

        $results = $this->repository->getNfes(NfseRepositoryDTO::fromArray([]));

        $this->assertSame(10, $results->perPage());
        $this->assertSame(15, $results->total());
    }
}
