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
        if (Schema::hasTable('application_partners')) {
            Schema::table('application_partners', function (Blueprint $table) {
                if (! Schema::hasColumn('application_partners', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('application_partners', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('application_partners')) {
            Schema::table('application_partners', function (Blueprint $table) {
                $columnsToDrop = [];
                if (Schema::hasColumn('application_partners', 'created_at')) {
                    $columnsToDrop[] = 'created_at';
                }
                if (Schema::hasColumn('application_partners', 'updated_at')) {
                    $columnsToDrop[] = 'updated_at';
                }

                if (! empty($columnsToDrop)) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }
    }
};
