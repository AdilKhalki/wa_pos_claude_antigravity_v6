<?php

use App\Models\Fournisseur;
use App\Models\ModeReglement;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $fournisseurId = null;

    // Identification
    public string $code = '';
    public string $nom = '';
    public string $raison_sociale = '';
    public string $siret = '';
    public string $tva_intra = '';

    // Adresse
    public string $adresse = '';
    public string $code_postal = '';
    public string $ville = '';
    public string $pays = 'FR';

    // Contact
    public string $contact_nom = '';
    public string $telephone = '';
    public string $portable = '';
    public string $email = '';

    // Conditions commerciales
    public string $mode_reglement_id = '';
    public int $delai_livraison = 0;
    public float $remise_pct = 0;

    // Autre
    public string $notes = '';
    public bool $actif = true;

    public function mount(?int $id = null): void
    {
        if ($id) {
            $f = Fournisseur::findOrFail($id);
            $this->fournisseurId   = $f->id;
            $this->code            = $f->code;
            $this->nom             = $f->nom;
            $this->raison_sociale  = $f->raison_sociale ?? '';
            $this->siret           = $f->siret ?? '';
            $this->tva_intra       = $f->tva_intra ?? '';
            $this->adresse         = $f->adresse ?? '';
            $this->code_postal     = $f->code_postal ?? '';
            $this->ville           = $f->ville ?? '';
            $this->pays            = $f->pays ?? 'FR';
            $this->contact_nom     = $f->contact_nom ?? '';
            $this->telephone       = $f->telephone ?? '';
            $this->portable        = $f->portable ?? '';
            $this->email           = $f->email ?? '';
            $this->mode_reglement_id = (string) ($f->mode_reglement_id ?? '');
            $this->delai_livraison = $f->delai_livraison ?? 0;
            $this->remise_pct      = (float) ($f->remise_pct ?? 0);
            $this->notes           = $f->notes ?? '';
            $this->actif           = $f->actif;
        } else {
            $this->code = $this->genererCode();
        }
    }

    private function genererCode(): string
    {
        $last = Fournisseur::max('id') ?? 0;
        return 'FOUR-' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }

    public function save(): void
    {
        $this->validate([
            'code'  => 'required|string|max:30|unique:fournisseurs,code,' . ($this->fournisseurId ?? 'NULL'),
            'nom'   => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'pays'  => 'required|string|size:2',
        ]);

        $data = [
            'code'               => strtoupper($this->code),
            'nom'                => $this->nom,
            'raison_sociale'     => $this->raison_sociale ?: null,
            'siret'              => $this->siret ?: null,
            'tva_intra'          => $this->tva_intra ?: null,
            'adresse'            => $this->adresse ?: null,
            'code_postal'        => $this->code_postal ?: null,
            'ville'              => $this->ville ?: null,
            'pays'               => strtoupper($this->pays) ?: 'FR',
            'contact_nom'        => $this->contact_nom ?: null,
            'telephone'          => $this->telephone ?: null,
            'portable'           => $this->portable ?: null,
            'email'              => $this->email ?: null,
            'mode_reglement_id'  => $this->mode_reglement_id ?: null,
            'delai_livraison'    => $this->delai_livraison,
            'remise_pct'         => $this->remise_pct,
            'notes'              => $this->notes ?: null,
            'actif'              => $this->actif,
        ];

        if ($this->fournisseurId) {
            Fournisseur::findOrFail($this->fournisseurId)->update($data);
            session()->flash('success', 'Fournisseur mis à jour.');
        } else {
            $f = Fournisseur::create($data);
            $this->fournisseurId = $f->id;
            session()->flash('success', 'Fournisseur créé.');
        }
    }

    public function with(): array
    {
        return [
            'modesReglement' => ModeReglement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'title' => $this->fournisseurId ? "Fournisseur : {$this->nom}" : 'Nouveau fournisseur',
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('referentiels.fournisseurs.index')" wire:navigate variant="ghost" />
                <flux:heading size="xl">{{ $title }}</flux:heading>
            </div>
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
                    <flux:input wire:model="code" label="Code *" placeholder="FOUR-0001" />
                    <flux:input wire:model="nom" label="Nom *" placeholder="Société Dupont" />
                    <flux:input wire:model="raison_sociale" label="Raison sociale" placeholder="Société Dupont SARL" />
                    <flux:input wire:model="siret" label="SIRET" placeholder="12345678901234" />
                    <flux:input wire:model="tva_intra" label="N° TVA intracommunautaire" placeholder="FR12345678901" />
                </div>
            </flux:card>

            {{-- Adresse --}}
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Adresse</flux:heading>
                <div class="space-y-3">
                    <flux:input wire:model="adresse" label="Adresse" placeholder="12 rue de la Paix" />
                    <div class="grid grid-cols-3 gap-3">
                        <flux:input wire:model="code_postal" label="Code postal" placeholder="75001" />
                        <div class="col-span-2">
                            <flux:input wire:model="ville" label="Ville" placeholder="Paris" />
                        </div>
                    </div>
                    <flux:input wire:model="pays" label="Pays (code ISO 2)" placeholder="FR" maxlength="2" />
                </div>
            </flux:card>

            {{-- Contact --}}
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Contact</flux:heading>
                <div class="space-y-3">
                    <flux:input wire:model="contact_nom" label="Nom du contact" placeholder="Jean Dupont" />
                    <div class="grid grid-cols-2 gap-3">
                        <flux:input wire:model="telephone" label="Téléphone" placeholder="01 23 45 67 89" />
                        <flux:input wire:model="portable" label="Mobile" placeholder="06 12 34 56 78" />
                    </div>
                    <flux:input wire:model="email" type="email" label="Email" placeholder="contact@fournisseur.fr" />
                </div>
            </flux:card>

            {{-- Conditions --}}
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Conditions commerciales</flux:heading>
                <div class="space-y-3">
                    <flux:select wire:model="mode_reglement_id" label="Mode de règlement">
                        <option value="">Aucun</option>
                        @foreach($modesReglement as $mr)
                            <option value="{{ $mr->id }}">{{ $mr->nom }}</option>
                        @endforeach
                    </flux:select>
                    <div class="grid grid-cols-2 gap-3">
                        <flux:input wire:model="delai_livraison" type="number" label="Délai livraison (jours)" min="0" />
                        <flux:input wire:model="remise_pct" type="number" label="Remise (%)" step="0.01" min="0" max="100" />
                    </div>
                </div>
            </flux:card>
        </div>

        <flux:card class="p-4">
            <div class="flex items-center gap-6">
                <div class="flex-1">
                    <flux:textarea wire:model="notes" label="Notes internes" rows="3" placeholder="Informations complémentaires..." />
                </div>
                <flux:checkbox wire:model="actif" label="Fournisseur actif" />
            </div>
        </flux:card>

        <div class="flex justify-end">
            <flux:button wire:click="save" variant="primary" icon="check">Enregistrer</flux:button>
        </div>
    </div>
</x-layouts::app>
