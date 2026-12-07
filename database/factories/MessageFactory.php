<?php

namespace Database\Factories;

use App\Models\{Conversation, Message};
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'user_id'         => fn (array $attributes) => Conversation::query()->findOrFail($attributes['conversation_id'])->user_one_id,
            'body'            => fake()->sentence(),
        ];
    }
}
