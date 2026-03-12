<?php

use App\Models\Agence;
use App\Models\Client;
use App\Models\ModeReglement;
use Livewire\Volt\Component;

new class extends Component {
    public ?Client $client = null;

    public string $code = '';
    public string $type = 'entreprise';
    public string $nom = '';
    public string $prenom = '';
    public string $raison_sociale = '';
    public string $siret = '';
    public string $tva_intra = '';
    public string $adresse = '';
    public string $code_postal = '';
    public string $ville = '';
    public string $pays = 'FR';
    public string $telephone = '';
    public string $portable = '';
    public string $email = '';
    public ?int $agence_id = null;
    public ?int $mode_reglement_id = null;
    public float $encours_max = 0;
    public float $remise_pct = 0;
    public int $delai_reglement = 30;
    public bool $actif = true;
    public string $notes = '';

    public bool $isEdit = false;

    public function mount(?Client $client = null): void
    {
        if ($client && $client->exists) {
            $this->client = $client;
            $this->isEdit = true;
            $this->fill($client->toArray());
        } else {
            $this->code = $this->generateCode();
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'code'              => 'required|string|max:20|unique:clients,code' . ($this->isEdit ? ",{$this->client->id}" : ''),
            'type'              => 'required|in:particulier,entreprise',
            'nom'               => 'required|string|max:255',
            'prenom'            => 'nullable|string|max:255',
            'raison_sociale'    => 'nullable|string|max:255',
            'siret'             => 'nullable|string|max:20',
            'tva_intra'         => 'nullable|string|max:20',
            'adresse'           => 'nullable|string|max:500',
            'code_postal'       => 'nullable|string|max:10',
            'ville'             => 'nullable|string|max:100',
            'pays'              => 'required|string|size:2',
            'telephone'         => 'nullable|string|max:20',
            'portable'          => 'nullable|string|max:20',
            'email'             => 'nullable|email|max:255',
            'agence_id'         => 'nullable|exists:agences,id',
            'mode_reglement_id' => 'nullable|exists:modes_reglement,id',
            'encours_max'       => 'numeric|min:0',
            'remise_pct'        => 'numeric|min:0|max:100',
            'delai_reglement'   => 'integer|min:0',
            'actif'             => 'boolean',
            'notes'             => 'nullable|string|max:2000',
        ]);

        if ($this->isEdit) {
            $this->client->update($data);
            session()->flash('success', 'Client mis à jour avec succès.');
        } else {
            Client::create($data);
            session()->flash('success', 'Client créé avec succès.');
        }

        $this->redirect(route('referentiels.clients.index'), navigate: true);
    }

    private function generateCode(): string
    {
        $last = Client::max('id') ?? 0;
        return 'CLI' . str_pad($last + 1, 5, '0', STR_PAD_LEFT);
    }

    public function with(): array
    {
        return [
            'agences'           => Agence::where('actif', true)->orderBy('nom')->get(),
            'modesReglement'    => ModeReglement::where('actif', true)->orderBy('nom')->get(),
        ];
    }
}; ?>

<x-layouts::app :title="$isEdit ? 'Modifier client' : 'Nouveau client'">
    <div class="mx-auto max-w-4xl space-y-4">

        {{-- Header --}}
        <div class="flex items-center gap-4">
            <flux:button icon="arrow-left" variant="ghost" :href="route('referentiels.clients.index')" wire:navigate />
            <flux:heading size="xl">{{ $isEdit ? 'Modifier le client' : 'Nouveau client' }}</flux:heading>
        </div>

        <form wire:submit="save" class="space-y-4">

            {{-- Identification --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Identification</flux:heading>

                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="code" label="Code" required />
                    <flux:select wire:model="type" label="Type">
                        <option value="entreprise">Entreprise</option>
                        <option value="particulier">Particulier</option>
                    </flux:select>
                    <flux:input wire:model="nom" label="Nom" required />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="prenom" label="Prénom" />
                    <flux:input wire:model="raison_sociale" label="Raison sociale" />
                    <flux:input wire:model="siret" label="SIRET" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="tva_intra" label="N° TVA intracommunautaire" />
                    <flux:select wire:model="agence_id" label="Agence">
                        <option value="">-- Aucune --</option>
                        @foreach($agences as $agence)
                            <option value="{{ $agence->id }}">{{ $agence->nom }}</option>
                        @endforeach
                    </flux:select>
                </div>
            </flux:card>

            {{-- Adresse --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Adresse</flux:heading>
                <flux:input wire:model="adresse" label="Adresse" />
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="code_postal" label="Code postal" />
                    <flux:input wire:model="ville" label="Ville" class="sm:col-span-2" />
                </div>
                <flux:input wire:model="pays" label="Pays (code)" />
            </flux:card>

            {{-- Contact --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Contact</flux:heading>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="telephone" label="Téléphone" />
                    <flux:input wire:model="portable" label="Portable" />
                    <flux:input wire:model="email" label="Email" type="email" />
                </div>
            </flux:card>

            {{-- Conditions commerciales --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Conditions commerciales</flux:heading>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:select wire:model="mode_reglement_id" label="Mode de règlement">
                        <option value="">-- Défaut --</option>
                        @foreach($modesReglement as $mr)
                            <option value="{{ $mr->id }}">{{ $mr->nom }}</option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="delai_reglement" label="Délai règlement (jours)" type="number" />
                    <flux:input wire:model="remise_pct" label="Remise (%)" type="number" step="0.01" />
                </div>
                <flux:input wire:model="encours_max" label="Encours max (0 = illimité)" type="number" step="0.01" />
            </flux:card>

            {{-- Notes --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Notes</flux:heading>
                <flux:textarea wire:model="notes" rows="3" />
                <flux:switch wire:model="actif" label="Client actif" />
            </flux:card>

            {{-- Actions --}}
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" :href="route('referentiels.clients.index')" wire:navigate>
                    Annuler
                </flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $isEdit ? 'Enregistrer les modifications' : 'Créer le client' }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
