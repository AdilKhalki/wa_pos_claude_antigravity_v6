<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categorie_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('unite_id')->nullable()->constrained('unites')->nullOnDelete();
            $table->foreignId('taxe_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->foreignId('marque_id')->nullable()->constrained('marques')->nullOnDelete();
            $table->string('reference', 50)->unique();
            $table->string('code_barre', 50)->nullable()->unique();
            $table->string('designation');
            $table->text('description')->nullable();
            $table->decimal('prix_achat_ht', 15, 4)->default(0);
            $table->decimal('prix_vente_ht', 15, 4)->default(0);
            $table->decimal('prix_vente_ttc', 15, 4)->default(0);
            $table->decimal('cout_moyen', 15, 4)->default(0);
            $table->decimal('stock_min', 10, 3)->default(0);
            $table->decimal('stock_max', 10, 3)->default(0);
            $table->decimal('stock_alerte', 10, 3)->default(0);
            $table->boolean('gestion_stock')->default(true);
            $table->boolean('est_service')->default(false);
            $table->string('image')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
