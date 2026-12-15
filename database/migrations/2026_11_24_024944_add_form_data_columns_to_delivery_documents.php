
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NOTICE OF DELIVERY
        if (Schema::hasTable('delivery_notices')) {
            Schema::table('delivery_notices', function (Blueprint $table) {
                if (!Schema::hasColumn('delivery_notices', 'shared_data')) {
                    $table->json('shared_data')->nullable();
                }

                if (!Schema::hasColumn('delivery_notices', 'form_data')) {
                    $table->json('form_data')->nullable();
                }
            });
        }

        // REQUEST FOR INSPECTION
        if (Schema::hasTable('inspection_requests')) {
            Schema::table('inspection_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('inspection_requests', 'shared_data')) {
                    $table->json('shared_data')->nullable();
                }

                if (!Schema::hasColumn('inspection_requests', 'form_data')) {
                    $table->json('form_data')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Intentionally left empty to protect existing document data.
    }
};
