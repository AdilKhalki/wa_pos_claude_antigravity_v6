<?php

namespace App\Http\Controllers;

use App\Models\AvoirClient;
use App\Models\BonLivraison;
use App\Models\CommandeClient;
use App\Models\Devis;
use App\Models\FactureClient;
use App\Models\Societe;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfController extends Controller
{
    private function societe(): ?Societe
    {
        return Societe::first();
    }

    public function facture(FactureClient $facture): Response
    {
        $facture->loadMissing(['client', 'lignes.article', 'modeReglement', 'agence']);
        $pdf = Pdf::loadView('pdf.facture', ['facture' => $facture, 'societe' => $this->societe()])
            ->setPaper('a4', 'portrait');
        return $pdf->download("facture-{$facture->numero}.pdf");
    }

    public function devis(Devis $devis): Response
    {
        $devis->loadMissing(['client', 'lignes.article', 'modeReglement', 'agence']);
        $pdf = Pdf::loadView('pdf.devis', ['devis' => $devis, 'societe' => $this->societe()])
            ->setPaper('a4', 'portrait');
        return $pdf->download("devis-{$devis->numero}.pdf");
    }

    public function bonLivraison(BonLivraison $bl): Response
    {
        $bl->loadMissing(['client', 'lignes.article', 'depot', 'agence']);
        $pdf = Pdf::loadView('pdf.bon-livraison', ['bl' => $bl, 'societe' => $this->societe()])
            ->setPaper('a4', 'portrait');
        return $pdf->download("bl-{$bl->numero}.pdf");
    }

    public function commande(CommandeClient $commande): Response
    {
        $commande->loadMissing(['client', 'lignes.article', 'modeReglement', 'agence']);
        $pdf = Pdf::loadView('pdf.commande', ['commande' => $commande, 'societe' => $this->societe()])
            ->setPaper('a4', 'portrait');
        return $pdf->download("commande-{$commande->numero}.pdf");
    }

    public function avoir(AvoirClient $avoir): Response
    {
        $avoir->loadMissing(['client', 'lignes.article', 'agence']);
        $pdf = Pdf::loadView('pdf.avoir', ['avoir' => $avoir, 'societe' => $this->societe()])
            ->setPaper('a4', 'portrait');
        return $pdf->download("avoir-{$avoir->numero}.pdf");
    }
}
