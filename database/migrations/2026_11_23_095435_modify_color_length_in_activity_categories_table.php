
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_categories', function (Blueprint $table) {
            $table->string('color', 9)->default('#64748B')->change();
        });
    }

    public function down(): void
    {
        Schema::table('activity_categories', function (Blueprint $table) {
            $table->string('color', 7)->default('#64748B')->change();
        });
    }
};
