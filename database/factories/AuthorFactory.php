<?php

namespace Database\Factories;

use App\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuthorFactory extends Factory
{
    protected $model = Author::class;

    public function definition(): array
    {
        $faker = \Faker\Factory::create('ar_SA');
        $name = $faker->name();

        return [
            'name'   => $name,
            'bio'    => $faker->realText(140),
            'avatar' => 'https://api.dicebear.com/7.x/bottts/svg?seed=' . urlencode($name),
        ];
    }
}