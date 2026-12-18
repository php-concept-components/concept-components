<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Capsule\Manager as CapsuleManager;

/**
 * Runs after the app `users` table migration (V2026_11_13_100000_…).
 * Rollback order: drop api_tokens before users / posts — no FK clash.
 */
return new class extends Migration
{
    private const string ERR_USERS_MISSING = 'CreateApiTokensTable requires the users table to exist first.';

    public function up(): void
    {
        $schema = CapsuleManager::schema();

        if (!$schema->hasTable('users')) {
            throw new \RuntimeException(self::ERR_USERS_MISSING);
        }

        if ($schema->hasTable('api_tokens')) {
            return;
        }

        $schema->create('api_tokens', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('name', 120)->nullable();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        CapsuleManager::schema()->dropIfExists('api_tokens');
    }
};
