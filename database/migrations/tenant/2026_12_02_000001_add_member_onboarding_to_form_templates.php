<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_templates', function (Blueprint $table) {
            // Listed under "Forms to sign" on the welcome step after a member is added.
            $table->boolean('show_after_member_create')->default(false)->after('is_active');
            // Position in that list; null sorts last.
            $table->unsignedSmallInteger('onboarding_order')->nullable()->after('show_after_member_create');
        });
    }

    public function down(): void
    {
        Schema::table('form_templates', function (Blueprint $table) {
            $table->dropColumn(['show_after_member_create', 'onboarding_order']);
        });
    }
};
