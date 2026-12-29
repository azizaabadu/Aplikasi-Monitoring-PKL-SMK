<?php

namespace Database\Factories;

use App\Models\ParentConversation;
use App\Models\ParentMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParentMessage>
 */
class ParentMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_conversation_id' => ParentConversation::factory(),
            'pengirim_id' => User::factory(),
            'isi' => fake()->paragraph(),
            'dibaca_pada' => null,
        ];
    }
}
