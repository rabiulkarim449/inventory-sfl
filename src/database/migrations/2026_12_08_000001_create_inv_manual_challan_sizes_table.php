<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Manual Challan > Size: the size-wise columns of the Shipment & Sizeset challan,
 * kept as a list instead of being fixed in code. Starts with the sizes used so far.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inv_manual_challan_sizes')) {
            Schema::create('inv_manual_challan_sizes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 30)->unique();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        $now = now();
        foreach (['XS', 'S', 'M', 'XM', 'L', 'XL', '2XL', '3XL'] as $i => $name) {
            DB::table('inv_manual_challan_sizes')->insertOrIgnore([
                'name' => $name, 'sort_order' => ($i + 1) * 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inv_manual_challan_sizes');
    }
};
