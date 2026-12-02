<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coach app: a member can have one coach (a staff user), and coaches give
 * members simple meal plans (calories, macros and a list of meals).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('members', 'coach_user_id')) {
            Schema::table('members', function (Blueprint $table) {
                $table->foreignId('coach_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            });
        }

        Schema::create('member_meal_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('goal', 30)->nullable();
            $table->unsignedInteger('daily_calories')->nullable();
            $table->unsignedSmallInteger('protein_g')->nullable();
            $table->unsignedSmallInteger('carbs_g')->nullable();
            $table->unsignedSmallInteger('fat_g')->nullable();
            $table->date('start_date')->nullable();
            $table->date('review_date')->nullable();
            $table->json('meals')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'member_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_meal_plans');

        if (Schema::hasColumn('members', 'coach_user_id')) {
            Schema::table('members', function (Blueprint $table) {
                $table->dropConstrainedForeignId('coach_user_id');
            });
        }
    }
};
