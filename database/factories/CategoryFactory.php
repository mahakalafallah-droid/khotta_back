<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $faker = \Faker\Factory::create('ar_SA');
        $name = $faker->unique()->word() . ' ' . $faker->word();

        return [
            'name'  => $name,
            'slug'  => $this->faker->unique()->slug(2),
            'icon'  => $this->faker->randomElement(['📖', '🧠', '⏳', '🔬', '🧭', '💼', '🎈']),
            'color' => $this->faker->hexColor(),
        ];
    }
}