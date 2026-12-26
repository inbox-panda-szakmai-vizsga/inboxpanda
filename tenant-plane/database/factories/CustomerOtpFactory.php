<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerOtp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerOtp>
 */
class CustomerOtpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'workspace_id' => fn (array $attributes) => Customer::findOrFail($attributes['customer_id'])->workspace_id,
            'code_hash' => CustomerOtp::hashCode('123456'),
            'expires_at' => now()->addMinutes(CustomerOtp::EXPIRES_IN_MINUTES),
        ];
    }

    public function withCode(string $code): static
    {
        return $this->state(['code_hash' => CustomerOtp::hashCode($code)]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subSecond()]);
    }
}
