<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A user (and so an employee) can work in several branches. users.branch_id
// stays as the home branch (the default one); the full list lives here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'branch_id']);
        });

        DB::statement("
            insert into branch_user (user_id, branch_id, created_at, updated_at)
            select id, branch_id, now(), now() from users where branch_id is not null
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_user');
    }
};
