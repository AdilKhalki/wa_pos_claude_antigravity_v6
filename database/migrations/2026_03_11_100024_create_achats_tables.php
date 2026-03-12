<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Commandes fournisseurs
        Schema::create('commandes_fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('fournisseur_id')->constrained('fournisseurs');
            $table->foreignId('depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_commande');
            $table->date('date_livraison_prevue')->nullable();
            $table->enum('statut', ['brouillon', 'envoyee', 'partiellement_recue', 'recue', 'facturee', 'annulee'])->default('brouillon');
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_tva', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('commandes_fournisseurs_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_fournisseur_id')->constrained('commandes_fournisseurs')->onDelete('cascade');
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->integer('ordre')->default(0);
            $table->string('designation');
            $table->decimal('quantite', 15, 4)->default(1);
            $table->decimal('quantite_recue', 15, 4)->default(0);
            $table->decimal('prix_unitaire_ht', 15, 4)->default(0);
            $table->decimal('remise_pct', 5, 2)->default(0);
            $table->decimal('prix_net_ht', 15, 4)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('montant_tva', 15, 4)->default(0);
            $table->decimal('montant_ttc', 15, 4)->default(0);
            $table->timestamps();
        });

        // Bons de réception
        Schema::create('bons_reception', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('fournisseur_id')->constrained('fournisseurs');
            $table->foreignId('commande_fournisseur_id')->nullable()->constrained('commandes_fournisseurs')->nullOnDelete();
            $table->foreignId('depot_id')->constrained('depots');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_br');
            $table->enum('statut', ['brouillon', 'valide', 'facture', 'annule'])->default('brouillon');
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_tva', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('valide_at')->nullable();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bons_reception_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bon_reception_id')->constrained('bons_reception')->onDelete('cascade');
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->foreignId('commande_ligne_id')->nullable()->constrained('commandes_fournisseurs_lignes')->nullOnDelete();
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

        // Factures fournisseurs
        Schema::create('factures_fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('fournisseur_id')->constrained('fournisseurs');
            $table->foreignId('bon_reception_id')->nullable()->constrained('bons_reception')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->string('numero_fournisseur', 50)->nullable()->comment('Numéro facture du fournisseur');
            $table->date('date_facture');
            $table->date('date_echeance')->nullable();
            $table->enum('statut', ['brouillon', 'validee', 'partiellement_payee', 'payee', 'annulee'])->default('brouillon');
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_tva', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->decimal('montant_paye', 15, 2)->default(0);
            $table->decimal('montant_restant', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('factures_fournisseurs_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_fournisseur_id')->constrained('factures_fournisseurs')->onDelete('cascade');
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

        // Règlements fournisseurs
        Schema::create('reglements_fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('fournisseur_id')->constrained('fournisseurs');
            $table->foreignId('caisse_id')->nullable()->constrained('caisses')->nullOnDelete();
            $table->foreignId('banque_id')->nullable()->constrained('banques')->nullOnDelete();
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_reglement');
            $table->decimal('montant', 15, 2);
            $table->decimal('montant_affecte', 15, 2)->default(0);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reglements_fournisseurs_affectations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reglement_fournisseur_id');
            $table->unsignedBigInteger('facture_fournisseur_id')->nullable();
            $table->decimal('montant_affecte', 15, 2);
            $table->timestamp('affecte_at');
            $table->timestamps();
            $table->foreign('reglement_fournisseur_id', 'rfa_reglement_fk')
                ->references('id')->on('reglements_fournisseurs')->onDelete('cascade');
            $table->foreign('facture_fournisseur_id', 'rfa_facture_fk')
                ->references('id')->on('factures_fournisseurs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglements_fournisseurs_affectations');
        Schema::dropIfExists('reglements_fournisseurs');
        Schema::dropIfExists('factures_fournisseurs_lignes');
        Schema::dropIfExists('factures_fournisseurs');
        Schema::dropIfExists('bons_reception_lignes');
        Schema::dropIfExists('bons_reception');
        Schema::dropIfExists('commandes_fournisseurs_lignes');
        Schema::dropIfExists('commandes_fournisseurs');
    }
};
