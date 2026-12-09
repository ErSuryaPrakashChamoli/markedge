<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables whose records host blocks and render built-in sections editors can reorder.
     *
     * @var array<int, string>
     */
    private array $tables = ['pages', 'landing_pages', 'products', 'services', 'service_categories', 'solutions', 'industries', 'case_studies'];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->json('section_order')->nullable()->after('blocks');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('section_order');
            });
        }
    }
};
