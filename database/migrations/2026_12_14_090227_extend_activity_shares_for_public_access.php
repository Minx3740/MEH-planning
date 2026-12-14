<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_shares', function (Blueprint $table) {
            $table->string('title', 200)->nullable()->after('created_by');
            $table->foreignId('direction_id')
                ->nullable()
                ->after('created_by')
                ->constrained('directions')
                ->restrictOnDelete();
            $table->string('public_token_hash', 64)->nullable()->unique()->after('scope_type');
            $table->text('public_token_encrypted')->nullable()->after('public_token_hash');
            $table->unsignedSmallInteger('duration_hours')->default(24)->after('end_at');
            $table->softDeletes();
        });

        Schema::create('share_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('share_id')
                ->constrained('activity_shares')
                ->restrictOnDelete();
            $table->string('name', 150);
            $table->string('pending_name', 150)->nullable();
            $table->string('email', 191);
            $table->string('verification_token_hash', 64)->nullable()->unique();
            $table->timestamp('verification_expires_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['share_id', 'email']);
        });

        Schema::create('share_visitor_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('share_visitor_id')
                ->constrained('share_visitors')
                ->restrictOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_visitor_accesses');
        Schema::dropIfExists('share_visitors');

        Schema::table('activity_shares', function (Blueprint $table) {
            $table->dropUnique(['public_token_hash']);
            $table->dropConstrainedForeignId('direction_id');
            $table->dropColumn([
                'title',
                'public_token_hash',
                'public_token_encrypted',
                'duration_hours',
                'deleted_at',
            ]);
        });
    }
};
