<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Manual Challan: Buyer (typed by hand, printed under Contact No). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inv_manual_challans', function (Blueprint $table) {
            $table->string('buyer_name')->nullable()->after('to_contact');
        });
    }

    public function down(): void
    {
        Schema::table('inv_manual_challans', function (Blueprint $table) {
            $table->dropColumn('buyer_name');
        });
    }
};
