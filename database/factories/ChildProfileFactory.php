<?php

namespace Database\Factories;

use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChildProfileFactory extends Factory
{
    protected $model = ChildProfile::class;

    public function definition(): array
    {
        $faker = \Faker\Factory::create('ar_SA');
        $childName = $faker->firstName();

        return [
            'user_id'    => User::inRandomOrder()->first()?->id ?? User::factory(),
            'name'       => $childName,
            'age'        => $this->faker->numberBetween(3, 11),
            'avatar'     => 'https://api.dicebear.com/7.x/adventurer/svg?seed=' . urlencode($childName),
            'parent_pin' => '1234',
        ];
    }
}