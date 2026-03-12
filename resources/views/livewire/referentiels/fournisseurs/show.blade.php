<?php

use App\Models\Fournisseur;
use Livewire\Volt\Component;

new class extends Component {

    public Fournisseur $fournisseur;

    public function mount(int $id): void
    {
        $this->fournisseur = Fournisseur::with(['commandesFournisseurs', 'facturesFournisseurs'])->findOrFail($id);
    }

    public function with(): array
    {
        $f = $this->fournisseur;
        return [
            'fournisseur' => $f,
            'totalAchats' => $f->facturesFournisseurs()->whereIn('statut', ['validee', 'partiellement_payee', 'payee'])->sum('total_ttc'),
            'totalDu'     => $f->facturesFournisseurs()->whereIn('statut', ['validee', 'partiellement_payee'])->sum('montant_restant'),
            'nbCommandes' => $f->commandesFournisseurs()->count(),
        ];
    }
}; ?>

<x-layouts::app title="Fiche fournisseur">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('referentiels.fournisseurs.index')" wire:navigate variant="ghost" />
                <div>
                    <flux:heading size="xl">{{ $fournisseur->nom }}</flux:heading>
                    <div class="font-mono text-sm text-zinc-400">{{ $fournisseur->code }}</div>
                </div>
                <flux:badge :color="$fournisseur->actif ? 'green' : 'zinc'">{{ $fournisseur->actif ? 'Actif' : 'Inactif' }}</flux:badge>
            </div>
            <flux:button icon="pencil" :href="route('referentiels.fournisseurs.form', $fournisseur->id)" wire:navigate variant="primary">
                Modifier
            </flux:button>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <flux:card class="p-4 text-center">
                <div class="text-2xl font-bold text-blue-700">{{ number_format($totalAchats, 2, ',', ' ') }} €</div>
                <div class="text-sm text-zinc-500 mt-1">Total achats (TTC)</div>
            </flux:card>
            <flux:card class="p-4 text-center">
                <div class="text-2xl font-bold {{ $totalDu > 0 ? 'text-red-600' : 'text-green-600' }}">
                    {{ number_format($totalDu, 2, ',', ' ') }} €
                </div>
                <div class="text-sm text-zinc-500 mt-1">Montant dû</div>
            </flux:card>
            <flux:card class="p-4 text-center">
                <div class="text-2xl font-bold text-zinc-700">{{ $nbCommandes }}</div>
                <div class="text-sm text-zinc-500 mt-1">Commandes</div>
            </flux:card>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Informations</flux:heading>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Type</dt>
                        <dd>Fournisseur</dd>
                    </div>
                    @if($fournisseur->siret)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">SIRET</dt>
                        <dd class="font-mono">{{ $fournisseur->siret }}</dd>
                    </div>
                    @endif
                    @if($fournisseur->tva_intra)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">N° TVA</dt>
                        <dd class="font-mono">{{ $fournisseur->tva_intra }}</dd>
                    </div>
                    @endif
                    @if($fournisseur->adresse)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Adresse</dt>
                        <dd class="text-right">
                            {{ $fournisseur->adresse }}<br>

                            {{ $fournisseur->code_postal }} {{ $fournisseur->ville }}<br>
                            {{ $fournisseur->pays }}
                        </dd>
                    </div>
                    @endif
                </dl>
            </flux:card>

            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Contact & Conditions</flux:heading>
                <dl class="space-y-2 text-sm">
                    @if($fournisseur->contact_nom)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Contact</dt>
                        <dd>{{ $fournisseur->contact_nom }}</dd>
                    </div>
                    @endif
                    @if($fournisseur->telephone)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Téléphone</dt>
                        <dd>{{ $fournisseur->telephone }}</dd>
                    </div>
                    @endif
                    @if($fournisseur->email)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Email</dt>
                        <dd><a href="mailto:{{ $fournisseur->email }}" class="text-blue-600 hover:underline">{{ $fournisseur->email }}</a></dd>
                    </div>
                    @endif
                    <div class="flex justify-between border-t border-zinc-100 dark:border-zinc-800 pt-2 mt-2">
                        <dt class="text-zinc-500">Délai paiement</dt>
                        <dd>{{ $fournisseur->delai_livraison ?? 0 }} jours</dd>
                    </div>
                    @if($fournisseur->remise_pct)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Remise habituelle</dt>
                        <dd>{{ $fournisseur->remise_pct }} %</dd>
                    </div>
                    @endif
                </dl>
            </flux:card>
        </div>

        @if($fournisseur->notes)
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-2">Notes</flux:heading>
                <p class="text-sm text-zinc-600 dark:text-zinc-400 whitespace-pre-line">{{ $fournisseur->notes }}</p>
            </flux:card>
        @endif

        {{-- Dernières commandes --}}
        <flux:card class="p-4">
            <div class="flex items-center justify-between mb-3">
                <flux:heading size="sm">Dernières commandes fournisseur</flux:heading>
                <flux:button size="sm" :href="route('achats.commandes.index')" wire:navigate variant="ghost">Voir toutes</flux:button>
            </div>
            @php $commandes = $fournisseur->commandesFournisseurs()->latest('date_commande')->limit(5)->get(); @endphp
            @if($commandes->isNotEmpty())
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Numéro</flux:table.column>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column class="text-right">Total TTC</flux:table.column>
                        <flux:table.column>Statut</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach($commandes as $cmd)
                            <flux:table.row>
                                <flux:table.cell><span class="font-mono text-sm text-blue-600">{{ $cmd->numero }}</span></flux:table.cell>
                                <flux:table.cell>{{ $cmd->date_commande->format('d/m/Y') }}</flux:table.cell>
                                <flux:table.cell class="text-right font-mono">{{ number_format($cmd->total_ttc, 2, ',', ' ') }} €</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge :color="match($cmd->statut) {
                                        'brouillon' => 'zinc', 'envoyee' => 'blue',
                                        'partiellement_recue' => 'orange', 'recue' => 'green',
                                        'facturee' => 'purple', 'annulee' => 'red', default => 'zinc'
                                    }">{{ ucfirst(str_replace('_', ' ', $cmd->statut)) }}</flux:badge>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @else
                <p class="text-sm text-zinc-400 text-center py-4">Aucune commande.</p>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
