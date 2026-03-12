<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_devis');
            $table->date('date_validite')->nullable();
            $table->enum('statut', ['brouillon', 'envoye', 'accepte', 'refuse', 'expire', 'transforme'])->default('brouillon');
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_remise', 15, 2)->default(0);
            $table->decimal('total_tva', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->decimal('remise_globale_pct', 5, 2)->default(0);
            $table->text('conditions')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'statut']);
            $table->index('date_devis');
        });

        Schema::create('devis_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devis_id')->constrained('devis')->onDelete('cascade');
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->integer('ordre')->default(0);
            $table->string('designation');
            $table->text('description')->nullable();
            $table->decimal('quantite', 15, 4)->default(1);
            $table->decimal('prix_unitaire_ht', 15, 4)->default(0);
            $table->decimal('remise_pct', 5, 2)->default(0);
            $table->decimal('montant_remise', 15, 4)->default(0);
            $table->decimal('prix_net_ht', 15, 4)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('montant_tva', 15, 4)->default(0);
            $table->decimal('montant_ttc', 15, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devis_lignes');
        Schema::dropIfExists('devis');
    }
};
