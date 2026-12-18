<?php

namespace Database\Factories;

use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_id' => $this->faker->uuid(),
            'status' => $this->faker->randomElement(PaymentStatus::toArray()),
            // boleto tem regras próprias: só pelo state boleto()
            'payment_method' => $this->faker->randomElement(array_diff(PaymentMethod::toArray(), [PaymentMethod::BOLETO->value])),
            'value_paid' => $this->faker->numberBetween(100, 100000),
            'user_id' => User::factory()->withRole(RoleNames::STUDENT->value),
            'course_id' => Course::factory(),
        ];
    }

    public function pending(): self
    {
        return $this->state(['status' => PaymentStatus::PENDING->value]);
    }

    public function approved(): self
    {
        return $this->state(['status' => PaymentStatus::APPROVED->value]);
    }

    public function denied(): self
    {
        return $this->state(['status' => PaymentStatus::DENIED->value]);
    }

    public function canceled(): self
    {
        return $this->state(['status' => PaymentStatus::CANCELED->value]);
    }

    public function pix(): self
    {
        return $this->state(['payment_method' => PaymentMethod::INSTANT_TRANSFER->value]);
    }

    public function boleto(): self
    {
        return $this->state(['payment_method' => PaymentMethod::BOLETO->value]);
    }

    public function debit(): self
    {
        return $this->state(['payment_method' => PaymentMethod::DEBIT->value]);
    }

    public function card(): self
    {
        return $this->state(['payment_method' => PaymentMethod::CREDIT->value]);
    }

    public function free(): self
    {
        return $this->state(['payment_method' => PaymentMethod::FREE->value, 'value_paid' => 0]);
    }
}
