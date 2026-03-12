<?php

use App\Models\Client;
use Livewire\Volt\Component;

new class extends Component {

    public Client $client;

    public function mount(int $id): void
    {
        $this->client = Client::findOrFail($id);
    }

    public function with(): array
    {
        $c = $this->client;
        return [
            'client'       => $c,
            'caChiffre'    => $c->facturesClients()->whereIn('statut', ['validee', 'partiellement_payee', 'payee'])->sum('total_ttc'),
            'totalDu'      => $c->facturesClients()->whereIn('statut', ['validee', 'partiellement_payee'])->sum('montant_restant'),
            'nbDevis'      => $c->devis()->count(),
            'nbCommandes'  => $c->commandesClients()->count(),
            'dernieresFact' => $c->facturesClients()->with('user')->latest('date_facture')->limit(5)->get(),
            'derniersDevis' => $c->devis()->latest('date_devis')->limit(5)->get(),
        ];
    }
}; ?>

<x-layouts::app title="Fiche client">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('referentiels.clients.index')" wire:navigate variant="ghost" />
                <div>
                    <flux:heading size="xl">{{ $client->nom_complet }}</flux:heading>
                    <div class="font-mono text-sm text-zinc-400">{{ $client->code }}</div>
                </div>
                <flux:badge :color="$client->actif ? 'green' : 'zinc'">{{ $client->actif ? 'Actif' : 'Inactif' }}</flux:badge>
            </div>
            <flux:button icon="pencil" :href="route('referentiels.clients.form', $client->id)" wire:navigate variant="primary">Modifier</flux:button>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <flux:card class="p-4 text-center">
                <div class="text-2xl font-bold text-blue-700">{{ number_format($caChiffre, 2, ',', ' ') }} €</div>
                <div class="text-sm text-zinc-500 mt-1">CA total (TTC)</div>
            </flux:card>
            <flux:card class="p-4 text-center">
                <div class="text-2xl font-bold {{ $totalDu > 0 ? 'text-red-600' : 'text-green-600' }}">
                    {{ number_format($totalDu, 2, ',', ' ') }} €
                </div>
                <div class="text-sm text-zinc-500 mt-1">Encours dû</div>
            </flux:card>
            <flux:card class="p-4 text-center">
                <div class="text-2xl font-bold text-zinc-700">{{ $nbDevis }}</div>
                <div class="text-sm text-zinc-500 mt-1">Devis</div>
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
                        <dd>{{ $client->type === 'entreprise' ? 'Entreprise' : 'Particulier' }}</dd>
                    </div>
                    @if($client->siret)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">SIRET</dt>
                        <dd class="font-mono">{{ $client->siret }}</dd>
                    </div>
                    @endif
                    @if($client->tva_intra)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">N° TVA</dt>
                        <dd class="font-mono">{{ $client->tva_intra }}</dd>
                    </div>
                    @endif
                    @if($client->adresse)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Adresse</dt>
                        <dd class="text-right">
                            {{ $client->adresse }}<br>
                            {{ $client->code_postal }} {{ $client->ville }}
                        </dd>
                    </div>
                    @endif
                    @if($client->telephone)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Téléphone</dt>
                        <dd>{{ $client->telephone }}</dd>
                    </div>
                    @endif
                    @if($client->email)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Email</dt>
                        <dd><a href="mailto:{{ $client->email }}" class="text-blue-600 hover:underline">{{ $client->email }}</a></dd>
                    </div>
                    @endif
                    <div class="flex justify-between border-t border-zinc-100 dark:border-zinc-800 pt-2 mt-2">
                        <dt class="text-zinc-500">Délai paiement</dt>
                        <dd>{{ $client->delai_reglement ?? 30 }} jours</dd>
                    </div>
                    @if($client->encours_max)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">Encours max</dt>
                        <dd>{{ number_format($client->encours_max, 2, ',', ' ') }} €</dd>
                    </div>
                    @endif
                </dl>
            </flux:card>

            <div class="space-y-4">
                {{-- Dernières factures --}}
                <flux:card class="p-4">
                    <div class="flex items-center justify-between mb-3">
                        <flux:heading size="sm">Dernières factures</flux:heading>
                        <flux:button size="sm" :href="route('ventes.factures.index')" wire:navigate variant="ghost">Voir toutes</flux:button>
                    </div>
                    @if($dernieresFact->isNotEmpty())
                        <div class="space-y-2">
                            @foreach($dernieresFact as $f)
                                <div class="flex items-center justify-between text-sm">
                                    <div>
                                        <a href="{{ route('ventes.factures.form', $f->id) }}" wire:navigate class="font-mono text-blue-600 hover:underline">{{ $f->numero }}</a>
                                        <span class="text-zinc-400 ml-2">{{ $f->date_facture->format('d/m/Y') }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono">{{ number_format($f->total_ttc, 2, ',', ' ') }} €</span>
                                        <flux:badge :color="match($f->statut) {
                                            'validee'=>'blue','partiellement_payee'=>'orange','payee'=>'green','annulee'=>'red',default=>'zinc'
                                        }" size="sm">{{ ucfirst(str_replace('_',' ',$f->statut)) }}</flux:badge>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-zinc-400 text-center py-2">Aucune facture.</p>
                    @endif
                </flux:card>

                {{-- Derniers devis --}}
                <flux:card class="p-4">
                    <div class="flex items-center justify-between mb-3">
                        <flux:heading size="sm">Derniers devis</flux:heading>
                        <flux:button size="sm" icon="plus" :href="route('ventes.devis.create')" wire:navigate variant="ghost">Nouveau devis</flux:button>
                    </div>
                    @if($derniersDevis->isNotEmpty())
                        <div class="space-y-2">
                            @foreach($derniersDevis as $d)
                                <div class="flex items-center justify-between text-sm">
                                    <div>
                                        <a href="{{ route('ventes.devis.form', $d->id) }}" wire:navigate class="font-mono text-blue-600 hover:underline">{{ $d->numero }}</a>
                                        <span class="text-zinc-400 ml-2">{{ $d->date_devis->format('d/m/Y') }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono">{{ number_format($d->total_ttc, 2, ',', ' ') }} €</span>
                                        <flux:badge :color="match($d->statut) {
                                            'accepte'=>'green','refuse'=>'red','envoye'=>'blue','expire'=>'orange',default=>'zinc'
                                        }" size="sm">{{ ucfirst($d->statut) }}</flux:badge>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-zinc-400 text-center py-2">Aucun devis.</p>
                    @endif
                </flux:card>
            </div>
        </div>
    </div>
</x-layouts::app>
