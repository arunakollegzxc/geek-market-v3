<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone', 11)->unique();
            $t->string('role', 20)->default('user')->index();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $t->string('name', 150);
            $t->string('slug')->unique();
            // NULL parents are mapped to zero for real root-level uniqueness in MySQL.
            $t->unsignedBigInteger('parent_key')->storedAs('COALESCE(parent_id, 0)');
            $t->unique(['parent_key', 'name']);
            $t->timestamps();
        });
        Schema::create('adverts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->text('description');
            $t->decimal('price', 10, 2)->unsigned();
            $t->unsignedInteger('views')->default(0);
            $t->string('status', 20)->default('moderation');
            $t->dateTime('published_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'category_id', 'created_at', 'id']);
            $t->index(['created_at', 'id']);
            $t->index(['price', 'id']);
            $t->index(['views', 'id']);
            $t->index(['user_id', 'status']);
        });
        Schema::create('advert_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->unsignedInteger('sort_order')->default(0);
            $t->index(['advert_id', 'sort_order', 'id']);
        });
        Schema::create('advert_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20);
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->decimal('price', 10, 2);
            $t->foreignId('connected_by')->constrained('users')->restrictOnDelete();
            $t->dateTime('disabled_at')->nullable();
            $t->foreignId('disabled_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->index(['advert_id', 'type', 'disabled_at', 'ends_at']);
            $t->index(['disabled_at', 'starts_at', 'ends_at']);
            $t->index('created_at');
        });
        Schema::create('advert_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $t->foreignId('moderator_id')->constrained('users')->restrictOnDelete();
            $t->string('from_status', 20);
            $t->string('to_status', 20);
            $t->text('reason')->nullable();
            $t->dateTime('created_at')->index();
        });
        Schema::create('export_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('moderator_id')->constrained('users')->restrictOnDelete();
            $t->json('filters');
            $t->unsignedInteger('row_count');
            $t->dateTime('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['export_logs', 'advert_status_history', 'advert_services', 'advert_photos', 'adverts', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'role']));
    }
};
