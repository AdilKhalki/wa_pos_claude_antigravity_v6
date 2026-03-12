<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglements_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('caisse_id')->nullable()->constrained('caisses')->nullOnDelete();
            $table->foreignId('banque_id')->nullable()->constrained('banques')->nullOnDelete();
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_reglement');
            $table->decimal('montant', 15, 2);
            $table->decimal('montant_affecte', 15, 2)->default(0);
            $table->decimal('montant_disponible', 15, 2)->default(0);
            $table->string('reference')->nullable()->comment('Numéro chèque, virement, etc.');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'date_reglement']);
        });

        Schema::create('reglements_clients_affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reglement_client_id')->constrained('reglements_clients')->onDelete('cascade');
            $table->foreignId('facture_client_id')->nullable()->constrained('factures_clients')->nullOnDelete();
            $table->foreignId('avoir_client_id')->nullable()->constrained('avoirs_clients')->nullOnDelete();
            $table->decimal('montant_affecte', 15, 2);
            $table->timestamp('affecte_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglements_clients_affectations');
        Schema::dropIfExists('reglements_clients');
    }
};
