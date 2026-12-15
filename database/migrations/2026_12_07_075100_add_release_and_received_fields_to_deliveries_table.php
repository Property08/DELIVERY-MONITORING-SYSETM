<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('deliveries', function (Blueprint $table) {
        $table->date('date_released')->nullable()->after('date_delivered');
        $table->string('received_by_division')->nullable()->after('date_released');
        $table->string('received_by_management')->nullable()->after('received_by_division');
    });
}

public function down(): void
{
    Schema::table('deliveries', function (Blueprint $table) {
        $table->dropColumn(['date_released', 'received_by_division', 'received_by_management']);
    });
}
};
