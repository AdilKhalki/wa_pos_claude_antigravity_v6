<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avoirs_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('facture_client_id')->nullable()->constrained('factures_clients')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_avoir');
            $table->enum('statut', ['brouillon', 'valide', 'affecte', 'rembourse'])->default('brouillon');
            $table->enum('motif', ['retour_marchandise', 'erreur_facturation', 'remise_commerciale', 'autre'])->default('autre');
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_tva', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->decimal('montant_affecte', 15, 2)->default(0);
            $table->decimal('montant_restant', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('avoirs_clients_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('avoir_client_id')->constrained('avoirs_clients')->onDelete('cascade');
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->integer('ordre')->default(0);
            $table->string('designation');
            $table->decimal('quantite', 15, 4)->default(1);
            $table->decimal('prix_unitaire_ht', 15, 4)->default(0);
            $table->decimal('remise_pct', 5, 2)->default(0);
            $table->decimal('prix_net_ht', 15, 4)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('montant_tva', 15, 4)->default(0);
            $table->decimal('montant_ttc', 15, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avoirs_clients_lignes');
        Schema::dropIfExists('avoirs_clients');
    }
};
