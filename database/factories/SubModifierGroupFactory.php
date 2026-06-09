<?php

namespace Database\Factories;

use App\Models\ModifierGroup;
use App\Models\SubModifierGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubModifierGroupFactory extends Factory
{
    protected $model = SubModifierGroup::class;

    public function definition(): array
    {
        return [
            'modifier_group_id' => ModifierGroup::inRandomOrder()->first()->id,
            'name' => $this->faker->randomElement([
                'Milk Options', 'Flavor Shots', 'Sweeteners', 'Toppings'
            ]),
            'status' => $this->faker->randomElement(['A', 'U']),
            'min_selection' => $this->faker->numberBetween(0, 1),
            'max_selection' => $this->faker->numberBetween(1, 3),
            'sequence_number' => $this->faker->unique()->numberBetween(1, 100),
        ];
    }
}
