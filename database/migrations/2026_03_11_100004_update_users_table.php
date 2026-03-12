<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('agence_id')->nullable()->after('id')->constrained('agences')->nullOnDelete();
            $table->foreignId('depot_id')->nullable()->after('agence_id')->constrained('depots')->nullOnDelete();
            $table->boolean('actif')->default(true)->after('email_verified_at');
            $table->string('telephone', 20)->nullable()->after('actif');
            $table->string('avatar')->nullable()->after('telephone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['agence_id']);
            $table->dropForeign(['depot_id']);
            $table->dropColumn(['agence_id', 'depot_id', 'actif', 'telephone', 'avatar']);
        });
    }
};
