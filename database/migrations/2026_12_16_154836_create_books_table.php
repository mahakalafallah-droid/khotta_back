<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('author_id')->nullable()->constrained('authors')->nullOnDelete();
            $table->string('author_name')->nullable();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->decimal('price', 8, 2)->default(0.00);
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->integer('pages')->default(200);
            $table->integer('stock')->default(10);
            $table->string('age_group')->default('الكبار'); // 'الكبار', 'الشباب', 'الصغار (3-12)'
            $table->string('cover')->nullable();
            $table->text('summary')->nullable();
            $table->longText('sample_text')->nullable();
            $table->boolean('bestseller')->default(false);
            $table->boolean('is_kids')->default(false);
            $table->boolean('hidden')->default(false); // قاعدة BR-03
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};