<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Manual Challan: one common Note for the whole challan, printed under the item table when filled. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inv_manual_challans', function (Blueprint $table) {
            $table->text('note')->nullable()->after('receiver_contact');
        });
    }

    public function down(): void
    {
        Schema::table('inv_manual_challans', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};
