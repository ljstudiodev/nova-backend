<?php

namespace Database\Factories;

use App\Enums\NfseStatus;
use App\Models\Nfse;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class NfseFactory extends Factory
{
    protected $model = Nfse::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => 'inv_' . $this->faker->unique()->bothify('??########'),
            'payment_id' => Payment::factory(),
            'status' => $this->faker->randomElement(NfseStatus::toArray()),
        ];
    }

    public function queued(): self
    {
        return $this->state(['status' => NfseStatus::QUEUED->value]);
    }

    public function issued(): self
    {
        return $this->state(['status' => NfseStatus::ISSUED->value]);
    }

    public function canceled(): self
    {
        return $this->state(['status' => NfseStatus::CANCELED->value]);
    }

    public function error(): self
    {
        return $this->state(['status' => NfseStatus::ERROR->value]);
    }
}
