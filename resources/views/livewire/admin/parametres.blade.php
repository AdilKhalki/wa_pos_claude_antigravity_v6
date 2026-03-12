<?php

use App\Models\Societe;
use Livewire\Volt\Component;

new class extends Component {

    public string $nom = '';
    public string $raison_sociale = '';
    public string $siret = '';
    public string $tva_intra = '';
    public string $adresse = '';
    public string $code_postal = '';
    public string $ville = '';
    public string $pays = 'FR';
    public string $telephone = '';
    public string $fax = '';
    public string $email = '';
    public string $site_web = '';
    public string $pied_facture = '';
    public string $pied_devis = '';

    public function mount(): void
    {
        $societe = Societe::first();
        if ($societe) {
            $this->nom             = $societe->nom ?? '';
            $this->raison_sociale  = $societe->raison_sociale ?? '';
            $this->siret           = $societe->siret ?? '';
            $this->tva_intra       = $societe->tva_intra ?? '';
            $this->adresse         = $societe->adresse ?? '';
            $this->code_postal     = $societe->code_postal ?? '';
            $this->ville           = $societe->ville ?? '';
            $this->pays            = $societe->pays ?? 'FR';
            $this->telephone       = $societe->telephone ?? '';
            $this->fax             = $societe->fax ?? '';
            $this->email           = $societe->email ?? '';
            $this->site_web        = $societe->site_web ?? '';
            $this->pied_facture    = $societe->pied_facture ?? '';
            $this->pied_devis      = $societe->pied_devis ?? '';
        }
    }

    public function save(): void
    {
        $this->validate([
            'nom'   => 'required|string|max:200',
            'email' => 'nullable|email',
            'pays'  => 'required|string|size:2',
        ]);

        $data = [
            'nom'            => $this->nom,
            'raison_sociale' => $this->raison_sociale ?: null,
            'siret'          => $this->siret ?: null,
            'tva_intra'      => $this->tva_intra ?: null,
            'adresse'        => $this->adresse ?: null,
            'code_postal'    => $this->code_postal ?: null,
            'ville'          => $this->ville ?: null,
            'pays'           => strtoupper($this->pays) ?: 'FR',
            'telephone'      => $this->telephone ?: null,
            'fax'            => $this->fax ?: null,
            'email'          => $this->email ?: null,
            'site_web'       => $this->site_web ?: null,
            'pied_facture'   => $this->pied_facture ?: null,
            'pied_devis'     => $this->pied_devis ?: null,
        ];

        Societe::updateOrCreate(['id' => 1], $data);
        session()->flash('success', 'Paramètres enregistrés.');
    }
}; ?>

<x-layouts::app title="Paramètres société">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Paramètres société</flux:heading>
            <flux:button wire:click="save" variant="primary" icon="check">Enregistrer</flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            {{-- Identification --}}
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Identification</flux:heading>
                <div class="space-y-3">
                    <flux:input wire:model="nom" label="Nom commercial *" placeholder="Ma Société" />
                    <flux:input wire:model="raison_sociale" label="Raison sociale" placeholder="Ma Société SARL" />
                    <flux:input wire:model="siret" label="SIRET" placeholder="12345678901234" />
                    <flux:input wire:model="tva_intra" label="N° TVA intracommunautaire" placeholder="FR12345678901" />
                </div>
            </flux:card>

            {{-- Coordonnées --}}
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Coordonnées</flux:heading>
                <div class="space-y-3">
                    <flux:input wire:model="adresse" label="Adresse" placeholder="12 rue de la Paix" />
                    <div class="grid grid-cols-3 gap-3">
                        <flux:input wire:model="code_postal" label="CP" placeholder="75001" />
                        <div class="col-span-2"><flux:input wire:model="ville" label="Ville" placeholder="Paris" /></div>
                    </div>
                    <flux:input wire:model="pays" label="Pays (code ISO 2)" placeholder="FR" maxlength="2" />
                    <div class="grid grid-cols-2 gap-3">
                        <flux:input wire:model="telephone" label="Téléphone" />
                        <flux:input wire:model="fax" label="Fax" />
                    </div>
                    <flux:input wire:model="email" type="email" label="Email" />
                    <flux:input wire:model="site_web" label="Site web" />
                </div>
            </flux:card>

            {{-- Mentions documents --}}
            <flux:card class="p-4 lg:col-span-2">
                <flux:heading size="sm" class="mb-3">Pied de page des documents</flux:heading>
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                    <flux:textarea wire:model="pied_facture" label="Pied de page factures" rows="3"
                        placeholder="TVA non applicable, art. 293 B du CGI..." />
                    <flux:textarea wire:model="pied_devis" label="Pied de page devis" rows="3"
                        placeholder="Devis valable 30 jours..." />
                </div>
            </flux:card>
        </div>

        <div class="flex justify-end">
            <flux:button wire:click="save" variant="primary" icon="check">Enregistrer les paramètres</flux:button>
        </div>
    </div>
</x-layouts::app>
