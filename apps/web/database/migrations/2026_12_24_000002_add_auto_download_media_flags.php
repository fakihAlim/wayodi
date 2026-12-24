<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('auto_download_media')->default(false)->after('is_wa_registered');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->boolean('auto_download_media')->default(false)->after('is_group');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('auto_download_media');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('auto_download_media');
        });
    }
};
