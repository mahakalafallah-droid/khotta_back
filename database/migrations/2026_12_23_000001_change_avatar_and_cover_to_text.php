<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN avatar TYPE TEXT;');
        DB::statement('ALTER TABLE books ALTER COLUMN cover TYPE TEXT;');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN avatar TYPE VARCHAR(255);');
        DB::statement('ALTER TABLE books ALTER COLUMN cover TYPE VARCHAR(255);');
    }
};