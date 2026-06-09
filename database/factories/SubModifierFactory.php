<?php

namespace Database\Factories;

use App\Models\SubModifierGroup;
use App\Models\SubModifier;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubModifierFactory extends Factory
{
    protected $model = SubModifier::class;

    public function definition(): array
    {
        return [
            'submodifier_group_id' => SubModifierGroup::inRandomOrder()->first()->id,
            'name' => $this->faker->randomElement([
                'Almond Milk', 'Vanilla Flavor', 'Honey Sweetener', 'Chocolate Topping'
            ]),
            'price_adjustment' => $this->faker->randomFloat(2, 0, 5),
            'status' => $this->faker->randomElement(['A', 'U']),
            'min_selection' => $this->faker->numberBetween(0, 1),
            'max_selection' => $this->faker->numberBetween(1, 3),
            'thumbnail' => $this->faker->imageUrl(100, 100, 'food', true, 'SubModifier'),
            'sequence_number' => $this->faker->unique()->numberBetween(1, 100),
        ];
    }
}
