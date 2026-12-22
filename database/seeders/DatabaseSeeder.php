<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;
use App\Models\User;
use App\Models\Category;
use App\Models\Author;
use App\Models\Book;
use App\Models\ChildProfile;
use App\Models\Borrowing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Wishlist;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('ar_SA');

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
            'https://images.unsplash.com/photo-1516979187457-637abb4f9353?auto=format&fit=crop&w=600&q=80',
        ];

        // 1. التصنيفات
        $categoriesData = [
            ['name' => 'روايات', 'slug' => 'novels', 'icon' => '📖', 'color' => '#C9A24B'],
            ['name' => 'فكر وفلسفة', 'slug' => 'thought', 'icon' => '🧠', 'color' => '#14213D'],
            ['name' => 'تاريخ', 'slug' => 'history', 'icon' => '⏳', 'color' => '#6D2E46'],
            ['name' => 'علوم وتكنولوجيا', 'slug' => 'science', 'icon' => '🔬', 'color' => '#1F5F5B'],
            ['name' => 'تطوير ذات', 'slug' => 'self-dev', 'icon' => '🧭', 'color' => '#2E7D5B'],
            ['name' => 'ريادة وأعمال', 'slug' => 'business', 'icon' => '💼', 'color' => '#D9902F'],
            ['name' => 'أطفال ونشء', 'slug' => 'kids', 'icon' => '🎈', 'color' => '#F2836B'],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[] = Category::create($c);
        }

        // 2. المستخدمين الأساسيين المتوافقين مع الفرونت إند
        $admin = User::create([
            'name'       => 'المدير العام',
            'email'      => 'admin@khotta.com',
            'password'   => Hash::make('password123'), // متطابقة مع زر الدخول السريع في الفرونت
            'role'       => 'admin',
            'role_title' => 'مدير النظام 👑',
            'balance'    => 1000.00,
            'avatar'     => 'https://api.dicebear.com/7.x/notionists/svg?seed=Admin'
        ]);

        $librarian = User::create([
            'name'       => 'أحمد أمين المكتبة',
            'email'      => 'librarian@khotta.com',
            'password'   => Hash::make('password'),
            'role'       => 'librarian',
            'role_title' => 'أمين المكتبة ✍️',
            'balance'    => 500.00,
            'avatar'     => 'https://api.dicebear.com/7.x/notionists/svg?seed=Librarian'
        ]);

        $testReader = User::create([
            'name'       => 'محمد القارئ',
            'email'      => 'user@khotta.com',
            'password'   => Hash::make('password'),
            'role'       => 'member',
            'role_title' => 'قارئ / عضو 📖',
            'balance'    => 250.00,
            'avatar'     => 'https://api.dicebear.com/7.x/notionists/svg?seed=Reader'
        ]);

        $users = [$admin, $librarian, $testReader];

        for ($i = 1; $i <= 10; $i++) {
            $name = $faker->name;
            $users[] = User::create([
                'name'       => $name,
                'email'      => "reader{$i}@khotta.com",
                'password'   => Hash::make('password'),
                'role'       => 'member',
                'role_title' => 'قارئ / عضو 📖',
                'balance'    => rand(100, 500),
                'avatar'     => 'https://api.dicebear.com/7.x/notionists/svg?seed=' . urlencode($name)
            ]);
        }

        // 3. المؤلفين
        $authors = [];
        $famous = ['نجيب محفوظ', 'رضوى عاشور', 'عبد الرحمن بن خلدون', 'علي الوردي', 'د. مصطفى محمود', 'إليف شافاق'];
        foreach ($famous as $fName) {
            $authors[] = Author::create([
                'name'   => $fName,
                'bio'    => 'أديب ومفكر له العديد من المؤلفات البارزة والمؤثرة في الفكر العربي المعاصر.',
                'avatar' => 'https://api.dicebear.com/7.x/bottts/svg?seed=' . urlencode($fName)
            ]);
        }
        for ($i = 0; $i < 6; $i++) {
            $aName = $faker->name;
            $authors[] = Author::create([
                'name'   => $aName,
                'bio'    => 'كاتب وباحث في الدراسات الإنسانية والعلوم الاجتماعية.',
                'avatar' => 'https://api.dicebear.com/7.x/bottts/svg?seed=' . urlencode($aName)
            ]);
        }

        // 4. الكتب
        $titlesPrefix = [
            'رحلة في أعماق المعرفة', 'أسرار العقل والكون', 'تاريخ الحضارات الكبرى', 
            'قواعد الفكر الإنساني', 'فلسفة الحياة والوجود', 'مقدمة في ريادة الأعمال', 
            'قوة التركيز والإنجاز', 'حكايات الصباح المشرق', 'طريق النجاح المستدام', 
            'مدارات النجوم والفلك', 'عالم الغابة السحري', 'أيام لا تنسى في الأندلس'
        ];

        $books = [];
        for ($i = 0; $i < 30; $i++) {
            $cat = $categories[array_rand($categories)];
            $author = $authors[array_rand($authors)];
            $isKids = ($cat->slug === 'kids');
            $title = $titlesPrefix[$i % count($titlesPrefix)] . ' (الجزء ' . (($i % 3) + 1) . ')';

            $books[] = Book::create([
                'title'       => $title,
                'author_id'   => $author->id,
                'author_name' => $author->name,
                'category_id' => $cat->id,
                'price'       => rand(25, 95),
                'rating'      => number_format(rand(42, 50) / 10, 1),
                'pages'       => $isKids ? rand(24, 48) : rand(160, 600),
                'stock'       => rand(5, 30),
                'age_group'   => $isKids ? 'الصغار (3-12)' : (rand(0, 1) ? 'الكبار' : 'الشباب'),
                'cover'       => $covers[array_rand($covers)],
                'summary'     => 'يقدم هذا الكتاب دراسة ممتعة ورؤى قيّمة تأخذ القارئ في رحلة معرفية فريدة تفتح آفاقاً جديدة للمطالعة.',
                'sample_text' => "مقدمة الكتاب:\nإن القراءة الواعية هي البوابة الأولى نحو بناء عقل مستقل وقادر على مواجهة تحديات العصر.",
                'bestseller'  => (rand(0, 10) > 6),
                'is_kids'     => $isKids,
                'hidden'      => false
            ]);
        }

        // 5. حسابات الأطفال
        $childNames = ['سارة', 'عمر', 'ليلى', 'كريم', 'ياسمين', 'زين'];
        foreach ($childNames as $cName) {
            ChildProfile::create([
                'user_id'    => $testReader->id,
                'name'       => $cName,
                'age'        => rand(4, 10),
                'avatar'     => 'https://api.dicebear.com/7.x/adventurer/svg?seed=' . urlencode($cName),
                'parent_pin' => '1234'
            ]);
        }

        // 6. الاستعارات
        for ($i = 0; $i < 12; $i++) {
            $u = $users[array_rand($users)];
            $b = $books[array_rand($books)];
            $borrowDate = now()->subDays(rand(1, 8));

            Borrowing::create([
                'user_id'     => $u->id,
                'book_id'     => $b->id,
                'borrowed_at' => $borrowDate,
                'due_date'    => (clone $borrowDate)->addDays(14),
                'returned_at' => ($i % 3 === 0) ? now() : null,
                'status'      => ($i % 3 === 0) ? 'returned' : 'active'
            ]);
        }

        // 7. الطلبات وعناصر السلة
        for ($i = 1; $i <= 10; $i++) {
            $u = $users[array_rand($users)];
            $chosenBook = $books[array_rand($books)];
            $qty = rand(1, 2);
            $total = $chosenBook->price * $qty;

            $order = Order::create([
                'order_number' => 'ORD-' . (100000 + $i),
                'user_id'      => $u->id,
                'total_amount' => $total,
                'status'       => 'completed'
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'book_id'  => $chosenBook->id,
                'price'    => $chosenBook->price,
                'quantity' => $qty
            ]);
        }

        // 8. المراجعات
        $comments = [
            'كتاب رائع جداً وأسلوب لغوي بديع يستحق القراءة والاقتناء!',
            'استفدت كثيراً من الأفكار المطروحة في هذا العمل المميز.',
            'طبعة فاخرة ومحتوى غني بالمعلومات القيمة.'
        ];
        for ($i = 0; $i < 15; $i++) {
            Review::create([
                'user_id' => $users[array_rand($users)]->id,
                'book_id' => $books[array_rand($books)]->id,
                'rating'  => rand(4, 5),
                'comment' => $comments[array_rand($comments)],
                'hidden'  => false
            ]);
        }

        // 9. المفضلة
        for ($i = 0; $i < 12; $i++) {
            Wishlist::firstOrCreate([
                'user_id' => $users[array_rand($users)]->id,
                'book_id' => $books[array_rand($books)]->id
            ]);
        }
    }
}