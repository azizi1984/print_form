<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('profiles')) {
            Schema::table('profiles', function (Blueprint $table) {
                if (! Schema::hasIndex('profiles', 'profiles_profile_id_deleted_at_index')) {
                    $table->index(['profile_id', 'deleted_at'], 'profiles_profile_id_deleted_at_index');
                }
                if (! Schema::hasIndex('profiles', 'profiles_profile_tax_deleted_at_index')) {
                    $table->index(['profile_tax', 'deleted_at'], 'profiles_profile_tax_deleted_at_index');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('profiles')) {
            Schema::table('profiles', function (Blueprint $table) {
                if (Schema::hasIndex('profiles', 'profiles_profile_id_deleted_at_index')) {
                    $table->dropIndex('profiles_profile_id_deleted_at_index');
                }
                if (Schema::hasIndex('profiles', 'profiles_profile_tax_deleted_at_index')) {
                    $table->dropIndex('profiles_profile_tax_deleted_at_index');
                }
            });
        }
    }
};
