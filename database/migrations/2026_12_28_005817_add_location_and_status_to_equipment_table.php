<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('location_id')
                ->nullable()
                ->after('category_id')
                ->constrained()
                ->restrictOnDelete();
            $table->string('status', 20)->default('available')->after('location_id');
        });

        DB::table('equipment')
            ->where('is_active', false)
            ->update(['status' => 'inactive']);

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        DB::table('equipment')
            ->where('status', 'inactive')
            ->update(['is_active' => false]);

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn('status');
        });
    }
};
