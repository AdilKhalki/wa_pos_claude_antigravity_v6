<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->comment('devis, commande_client, bon_livraison, facture_client, avoir_client, demande_achat, commande_fournisseur, bon_reception, facture_fournisseur, avoir_fournisseur');
            $table->integer('annee');
            $table->string('prefix', 10)->default('');
            $table->integer('dernier_numero')->default(0);
            $table->integer('nb_chiffres')->default(5);
            $table->unique(['type', 'annee']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
