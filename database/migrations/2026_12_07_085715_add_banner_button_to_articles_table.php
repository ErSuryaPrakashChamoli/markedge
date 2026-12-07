<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('banner_button_label', 80)->nullable()->after('body');
            $table->string('banner_button_url', 500)->nullable()->after('banner_button_label');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['banner_button_label', 'banner_button_url']);
        });
    }
};
