<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Capsule\Manager as CapsuleManager;

return new class extends Migration
{
    public function up(): void
    {
        $schema = CapsuleManager::schema();

        if (!$schema->hasTable('tags')) {
            $schema->create('tags', function(Blueprint $table): void {
                $table->increments('id');
                $table->string('name', 80);
                $table->string('slug', 100)->unique();
                $table->string('icon', 80)->nullable();
                $table->string('color', 40)->nullable();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('taggables')) {
            $schema->create('taggables', function(Blueprint $table): void {
                $table->unsignedInteger('tag_id');
                $table->unsignedInteger('taggable_id');
                $table->string('taggable_type', 80);
                $table->primary(['tag_id', 'taggable_id', 'taggable_type']);
                $table->index(['taggable_type', 'taggable_id']);

                $table->foreign('tag_id')->references('id')->on('tags')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        $schema = CapsuleManager::schema();
        $schema->dropIfExists('taggables');
        $schema->dropIfExists('tags');
    }
};
