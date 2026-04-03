<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{

    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_reference' => 'PAY-' . strtoupper(Str::random(12)),
            'order_id'          => Order::factory(),
            'amount'            => fake()->randomFloat(2, 10, 500),
            'status'            => 'paid',
            'payment_method'    => 'simulated',
            'paid_at'           => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'paid', 'paid_at' => null]);
    }
}
