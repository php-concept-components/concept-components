<?php declare(strict_types=1);

use Concept\Components\Categories\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Capsule\Manager as CapsuleManager;

return new class extends Migration
{
    public function up(): void
    {
        $schema = CapsuleManager::schema();

        if (!$schema->hasTable(Category::TABLE_NAME)) {
            return;
        }

        if ($schema->hasColumn(Category::TABLE_NAME, 'sort_order')) {
            $schema->table(Category::TABLE_NAME, static function (Blueprint $table): void {
                $table->dropColumn('sort_order');
            });
        }
    }

    public function down(): void
    {
        $schema = CapsuleManager::schema();

        if (!$schema->hasTable(Category::TABLE_NAME)) {
            return;
        }

        if (!$schema->hasColumn(Category::TABLE_NAME, 'sort_order')) {
            $schema->table(Category::TABLE_NAME, static function (Blueprint $table): void {
                $table->unsignedSmallInteger('sort_order')->default(0);
            });
        }
    }
};
