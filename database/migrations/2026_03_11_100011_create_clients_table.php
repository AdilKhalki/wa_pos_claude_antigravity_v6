<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            $table->string('code', 20)->unique();
            $table->enum('type', ['particulier', 'entreprise'])->default('entreprise');
            $table->string('nom');
            $table->string('prenom')->nullable();
            $table->string('raison_sociale')->nullable();
            $table->string('siret', 20)->nullable();
            $table->string('tva_intra', 20)->nullable();
            $table->string('adresse')->nullable();
            $table->string('code_postal', 10)->nullable();
            $table->string('ville')->nullable();
            $table->string('pays', 2)->default('FR');
            $table->string('telephone', 20)->nullable();
            $table->string('portable', 20)->nullable();
            $table->string('email')->nullable();
            $table->decimal('encours_max', 15, 2)->default(0)->comment('0 = illimité');
            $table->decimal('remise_pct', 5, 2)->default(0);
            $table->integer('delai_reglement')->default(30);
            $table->boolean('actif')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
