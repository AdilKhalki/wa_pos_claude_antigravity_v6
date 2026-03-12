<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('societes', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('raison_sociale')->nullable();
            $table->string('siret', 20)->nullable();
            $table->string('tva_intra', 20)->nullable();
            $table->string('adresse')->nullable();
            $table->string('code_postal', 10)->nullable();
            $table->string('ville')->nullable();
            $table->string('pays', 2)->default('FR');
            $table->string('telephone', 20)->nullable();
            $table->string('fax', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('site_web')->nullable();
            $table->string('logo')->nullable();
            $table->string('devise', 3)->default('EUR');
            $table->string('symbole_devise', 5)->default('€');
            $table->string('format_date', 20)->default('d/m/Y');
            $table->integer('nb_decimales')->default(2);
            $table->string('pied_facture')->nullable();
            $table->string('pied_devis')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('societes');
    }
};
