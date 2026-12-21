<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Settings area: app config, API/model activity logs, languages and
// translations, export settings and API integrations.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('key');
            $table->json('value')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('method');
            $table->string('url');
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->string('ip')->nullable();
            $table->string('user_agent')->nullable();
            $table->integer('response_status')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('model_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->string('event');
            $table->boolean('is_different')->default(false);
            $table->json('changes');
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->timestamps();
            $table->index(['model_type', 'model_id']);
            $table->index('created_at');
        });

        Schema::create('language', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('code');
            $table->string('title', 100);
            $table->string('flag')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('meta_data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->unique(['code', 'deleted_at']);
        });

        Schema::create('translation', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->foreignId('language_id')->constrained('language')->cascadeOnDelete();
            $table->string('key', 255);
            $table->text('value');
            $table->boolean('is_active')->default(true);
            $table->json('meta_data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->unique(['language_id', 'key']);
            $table->index('key');
        });

        Schema::create('export_config_setting', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('name');
            $table->string('table_name')->unique();
            $table->json('table_fields')->nullable(); // column names to export
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('integration', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->string('name');                                   // e.g. "Payment Service"
            $table->string('api_key', 64)->unique();
            $table->string('secret', 64)->nullable();                 // optional signing secret
            $table->json('permissions')->nullable();                  // ["read:users", ...]
            $table->json('allowed_ips')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedBigInteger('rate_limit')->default(1000);  // requests/hour
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration');
        Schema::dropIfExists('export_config_setting');
        Schema::dropIfExists('translation');
        Schema::dropIfExists('language');
        Schema::dropIfExists('model_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('config');
    }
};
