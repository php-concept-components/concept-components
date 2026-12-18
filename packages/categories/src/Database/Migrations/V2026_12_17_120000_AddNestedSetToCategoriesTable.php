<?php declare(strict_types=1);

use Concept\Components\Categories\Models\Category;
use Concept\Components\NestedSet\Schema\NestedSetSchema;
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

        if (!$schema->hasColumn(Category::TABLE_NAME, NestedSetSchema::FIELD_LFT)) {
            $schema->table(Category::TABLE_NAME, static function (Blueprint $table): void {
                NestedSetSchema::columns($table);
            });
        }

        Category::fixTree();
    }

    public function down(): void
    {
        $schema = CapsuleManager::schema();

        if (!$schema->hasTable(Category::TABLE_NAME)) {
            return;
        }

        if ($schema->hasColumn(Category::TABLE_NAME, NestedSetSchema::FIELD_LFT)) {
            $schema->table(Category::TABLE_NAME, static function (Blueprint $table): void {
                NestedSetSchema::dropColumns($table);
            });
        }
    }
};
