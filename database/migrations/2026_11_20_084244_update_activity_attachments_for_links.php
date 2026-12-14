
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_attachments', function (Blueprint $table) {
            $table->string('type', 20)->default('FILE')->after('uploaded_by');
            $table->string('title', 255)->nullable()->after('type');
            $table->text('url')->nullable()->after('storage_path');

            $table->string('original_filename', 255)->nullable()->change();
            $table->string('storage_path', 500)->nullable()->change();
        });

        // Conserver les anciennes pièces jointes :
        // leur titre reprend leur nom de fichier.
        $connection = Schema::getConnection();
        $statement = $connection->getPdo()->prepare(
            'UPDATE activity_attachments SET title = original_filename WHERE title IS NULL'
        );
        $statement->execute();

        // Le titre devient obligatoire après la reprise des anciennes données.
        Schema::table('activity_attachments', function (Blueprint $table) {
            $table->string('title', 255)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        // Ne pas supprimer silencieusement les liens déjà enregistrés.
        if (DB::table('activity_attachments')->where('type', 'LINK')->exists()) {
            throw new RuntimeException(
                'Impossible de revenir en arrière : des liens externes sont enregistrés.'
            );
        }

        Schema::table('activity_attachments', function (Blueprint $table) {
            $table->string('original_filename', 255)->nullable(false)->change();
            $table->string('storage_path', 500)->nullable(false)->change();

            $table->dropColumn(['type', 'title', 'url']);
        });
    }
};
