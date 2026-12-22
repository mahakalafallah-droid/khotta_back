<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use App\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        // استخدام مكتبة Faker باللغة العربية
        $faker = \Faker\Factory::create('ar_SA');

        $covers = [
            'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1532012197267-da84d127e765?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1463320726281-696a485928c7?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1462331940025-496dfbfc7564?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1506880018603-83d5b814b5a6?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1589829085413-56de8ae18c73?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=600&q=80',
            'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=600&q=80',
        ];

        $isKids = $this->faker->boolean(20);

        return [
            'title'       => rtrim($faker->realText(30), '.'),
            'author_id'   => Author::inRandomOrder()->first()?->id ?? 1,
            'author_name' => $faker->name(),
            'category_id' => Category::inRandomOrder()->first()?->id ?? 1,
            'price'       => $this->faker->randomFloat(2, 25, 90),
            'rating'      => $this->faker->randomFloat(2, 4.0, 5.0),
            'pages'       => $isKids ? $this->faker->numberBetween(24, 48) : $this->faker->numberBetween(150, 600),
            'stock'       => $this->faker->numberBetween(5, 30),
            'age_group'   => $isKids ? 'الصغار (3-12)' : ($this->faker->boolean(70) ? 'الكبار' : 'الشباب'),
            'cover'       => $this->faker->randomElement($covers),
            'summary'     => $faker->realText(180),
            'sample_text' => "مقدمة الكتاب:\n" . $faker->realText(350),
            'bestseller'  => $this->faker->boolean(30),
            'is_kids'     => $isKids,
            'hidden'      => false,
        ];
    }
}