<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Item code series per category: new items get prefix + next number (e.g. SFL-SW-200). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inv_item_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('inv_item_categories', 'item_code_prefix')) {
                $table->string('item_code_prefix', 30)->nullable()->after('code');
            }
            if (! Schema::hasColumn('inv_item_categories', 'item_code_start')) {
                $table->unsignedInteger('item_code_start')->nullable()->after('item_code_prefix');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inv_item_categories', function (Blueprint $table) {
            $table->dropColumn(['item_code_prefix', 'item_code_start']);
        });
    }
};
