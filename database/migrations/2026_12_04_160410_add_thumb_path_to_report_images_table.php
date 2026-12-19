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
        Schema::table('report_images', function (Blueprint $table) {
            $table->string('thumb_path')->nullable()->after('path');
            $table->dropColumn('gdrive_link');
            $table->index('synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('report_images', function (Blueprint $table) {
            $table->dropIndex(['synced_at']);
            $table->dropColumn('thumb_path');
            $table->string('gdrive_link')->nullable();
        });
    }
};
