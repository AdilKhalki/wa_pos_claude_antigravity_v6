<?php

use App\Models\BonLivraison;
use App\Services\BonLivraisonService;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';
    public bool $showValiderModal = false;
    public bool $showAnnulerModal = false;
    public ?int $actionId = null;

    public function confirmValider(int $id): void
    {
        $this->actionId = $id;
        $this->showValiderModal = true;
    }

    public function confirmAnnuler(int $id): void
    {
        $this->actionId = $id;
        $this->showAnnulerModal = true;
    }

    public function valider(): void
    {
        $bl = BonLivraison::findOrFail($this->actionId);
        try {
            app(BonLivraisonService::class)->valider($bl);
            session()->flash('success', "BL {$bl->numero} validé. Stock mis à jour.");
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
        $this->showValiderModal = false;
        $this->actionId = null;
    }

    public function annuler(): void
    {
        $bl = BonLivraison::findOrFail($this->actionId);
        try {
            app(BonLivraisonService::class)->annuler($bl);
            session()->flash('success', "BL {$bl->numero} annulé.");
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
        $this->showAnnulerModal = false;
        $this->actionId = null;
    }

    public function with(): array
    {
        return [
            'bls' => BonLivraison::with(['client', 'depot'])
                ->when($this->search, fn ($q) => $q->where(function ($q) {
                    $q->where('numero', 'like', "%{$this->search}%")
                      ->orWhereHas('client', fn ($q) => $q->where('nom', 'like', "%{$this->search}%")
                          ->orWhere('raison_sociale', 'like', "%{$this->search}%"));
                }))
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->latest('date_bl')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Bons de livraison">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Bons de livraison</flux:heading>
            <flux:button icon="plus" :href="route('ventes.bons-livraison.create')" wire:navigate>
                Nouveau BL
            </flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
        @endif
        @if(session('error'))
            <flux:callout variant="danger" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
        @endif

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="N° BL, client..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-44">
                    <option value="">Tous statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="valide">Validé</option>
                    <option value="facture">Facturé</option>
                    <option value="annule">Annulé</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>N° BL</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column class="text-right">Total TTC</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($bls as $bl)
                        <flux:table.row>
                            <flux:table.cell>
                                <a href="{{ route('ventes.bons-livraison.show', $bl) }}" wire:navigate class="font-mono font-semibold text-blue-600 hover:underline">
                                    {{ $bl->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $bl->client->nom_complet }}</flux:table.cell>
                            <flux:table.cell>{{ $bl->date_bl->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $bl->depot->nom }}</flux:table.cell>
                            <flux:table.cell class="text-right font-medium">
                                {{ number_format($bl->total_ttc, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($bl->statut) {
                                    'brouillon' => 'zinc',
                                    'valide' => 'blue',
                                    'facture' => 'green',
                                    'annule' => 'red',
                                    default => 'zinc'
                                }">
                                    {{ ucfirst($bl->statut) }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        :href="route('ventes.bons-livraison.show', $bl)" wire:navigate />

                                    @if($bl->statut === 'brouillon')
                                        <flux:button size="sm" variant="ghost" icon="pencil"
                                            :href="route('ventes.bons-livraison.form', $bl)" wire:navigate />
                                        <flux:button size="sm" variant="ghost" icon="check-circle" class="text-green-600"
                                            wire:click="confirmValider({{ $bl->id }})"
                                            title="Valider et mettre à jour le stock" />
                                        <flux:button size="sm" variant="ghost" icon="x-circle" class="text-red-500"
                                            wire:click="confirmAnnuler({{ $bl->id }})" />
                                    @endif

                                    @if($bl->statut === 'valide')
                                        <flux:button size="sm" variant="ghost" icon="receipt-percent" class="text-blue-600"
                                            href="#" title="Facturer" />
                                    @endif

                                    <flux:button size="sm" variant="ghost" icon="arrow-down-tray"
                                        :href="route('ventes.bons-livraison.pdf', $bl)" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">
                                Aucun bon de livraison trouvé.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($bls->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $bls->links() }}
                </div>
            @endif
        </flux:card>

        <flux:modal wire:model="showValiderModal" name="valider-bl">
            <flux:heading>Valider le bon de livraison</flux:heading>
            <flux:text>La validation déclenchera la sortie de stock automatiquement. Cette action est irréversible.</flux:text>
            <div class="flex gap-2 justify-end mt-4">
                <flux:button variant="ghost" wire:click="$set('showValiderModal', false)">Annuler</flux:button>
                <flux:button variant="primary" wire:click="valider">Valider et déduire le stock</flux:button>
            </div>
        </flux:modal>

        <flux:modal wire:model="showAnnulerModal" name="annuler-bl">
            <flux:heading>Annuler le bon de livraison</flux:heading>
            <flux:text>Êtes-vous sûr de vouloir annuler ce BL ?</flux:text>
            <div class="flex gap-2 justify-end mt-4">
                <flux:button variant="ghost" wire:click="$set('showAnnulerModal', false)">Retour</flux:button>
                <flux:button variant="danger" wire:click="annuler">Annuler le BL</flux:button>
            </div>
        </flux:modal>
    </div>
</x-layouts::app>
