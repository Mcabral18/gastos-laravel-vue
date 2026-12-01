<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replace the fixed list of categories (a text column on expenses) with
 * categories that belong to each user (expenses.category_id -> categories.id).
 *
 * Existing data is kept: every user gets the old categories as their own,
 * and each expense is linked to the matching one.
 *
 * The old list is copied here on purpose instead of reading it from the app
 * code: a migration must keep working even after that code changes.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const OLD_CATEGORIES = [
        'food' => 'Alimentação',
        'transport' => 'Transporte',
        'housing' => 'Habitação',
        'health' => 'Saúde',
        'education' => 'Educação',
        'leisure' => 'Lazer',
        'other' => 'Outros',
    ];

    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        DB::table('users')->orderBy('id')->each(function (object $user): void {
            foreach (self::OLD_CATEGORIES as $slug => $name) {
                $categoryId = DB::table('categories')->insertGetId([
                    'user_id' => $user->id,
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('expenses')
                    ->where('user_id', $user->id)
                    ->where('category', $slug)
                    ->update(['category_id' => $categoryId]);
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('category', 32)->default('other');
        });

        $slugsByName = array_flip(self::OLD_CATEGORIES);

        DB::table('categories')->orderBy('id')->each(function (object $category) use ($slugsByName): void {
            DB::table('expenses')
                ->where('category_id', $category->id)
                ->update(['category' => $slugsByName[$category->name] ?? 'other']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });

        DB::table('categories')->delete();
    }
};
