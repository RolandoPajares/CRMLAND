<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('navigation_items')) {
            return;
        }

        Schema::create('navigation_items', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 120)->unique();
            $table->string('area', 30)->default('main')->index();
            $table->string('type', 20)->index();
            $table->foreignId('parent_id')->nullable()->constrained('navigation_items')->cascadeOnDelete();
            $table->string('label', 140);
            $table->string('icon', 80)->nullable();
            $table->string('route_name', 140)->nullable();
            $table->string('active_pattern', 140)->nullable();
            $table->string('permission', 120)->nullable()->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};
