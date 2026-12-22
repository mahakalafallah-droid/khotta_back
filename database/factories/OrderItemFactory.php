<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::inRandomOrder()->first()?->id ?? Order::factory(),
            'book_id'  => Book::inRandomOrder()->first()?->id ?? Book::factory(),
            'price'    => $this->faker->randomFloat(2, 25, 80),
            'quantity' => $this->faker->numberBetween(1, 2),
        ];
    }
}