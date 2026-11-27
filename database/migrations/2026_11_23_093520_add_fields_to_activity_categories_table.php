
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_categories', function (Blueprint $table) {
            $table->foreignId('direction_id')
                ->nullable()
                ->after('id')
                ->constrained('directions')
                ->restrictOnDelete();

            $table->string('name', 100)->after('direction_id');
            $table->text('description')->nullable()->after('name');
            $table->string('color', 7)->default('#64748B')->after('description');
            $table->boolean('is_active')->default(true)->after('color');

            $table->unique(['direction_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('activity_categories', function (Blueprint $table) {
            $table->dropUnique(['direction_id', 'name']);
            $table->dropForeign(['direction_id']);
            $table->dropColumn([
                'direction_id',
                'name',
                'description',
                'color',
                'is_active',
            ]);
        });
    }
};
