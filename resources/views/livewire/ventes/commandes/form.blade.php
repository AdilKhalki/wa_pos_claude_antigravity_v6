<?php

use App\Models\Article;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Services\DocumentNumerotationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $commandeId = null;
    public string $numero = '';
    public string $date_commande = '';
    public string $date_livraison_souhaitee = '';
    public int $client_id = 0;
    public string $statut = 'brouillon';
    public string $notes = '';
    public float $remise_globale_pct = 0;

    public float $total_ht = 0;
    public float $total_tva = 0;
    public float $total_ttc = 0;

    public array $lignes = [];
    public string $articleSearch = '';
    public array $articleResults = [];
    public ?int $editingLigneIndex = null;

    public function mount(?int $id = null): void
    {
        $this->date_commande = now()->toDateString();
        $this->date_livraison_souhaitee = now()->addDays(7)->toDateString();

        if ($id) {
            $commande = CommandeClient::with('lignes')->findOrFail($id);
            $this->commandeId = $commande->id;
            $this->numero = $commande->numero;
            $this->date_commande = $commande->date_commande->toDateString();
            $this->date_livraison_souhaitee = $commande->date_livraison_souhaitee?->toDateString() ?? '';
            $this->client_id = $commande->client_id;
            $this->statut = $commande->statut;
            $this->notes = $commande->notes ?? '';
            $this->remise_globale_pct = (float) $commande->remise_globale_pct;
            $this->total_ht = (float) $commande->total_ht;
            $this->total_tva = (float) $commande->total_tva;
            $this->total_ttc = (float) $commande->total_ttc;

            $this->lignes = $commande->lignes->map(fn ($l) => [
                'id'               => $l->id,
                'article_id'       => $l->article_id,
                'designation'      => $l->designation,
                'reference'        => $l->article?->reference ?? '',
                'quantite'         => (float) $l->quantite,
                'prix_unitaire_ht' => (float) $l->prix_unitaire_ht,
                'remise_pct'       => (float) $l->remise_pct,
                'taux_tva'         => (float) $l->taux_tva,
                'prix_net_ht'      => (float) $l->prix_net_ht,
                'montant_tva'      => (float) $l->montant_tva,
                'montant_ttc'      => (float) $l->montant_ttc,
            ])->toArray();
        } else {
            $this->numero = app(DocumentNumerotationService::class)->generer('commande_client');
            $this->addLigne();
        }
    }

    public function addLigne(): void
    {
        $this->lignes[] = [
            'id'               => null,
            'article_id'       => null,
            'designation'      => '',
            'reference'        => '',
            'quantite'         => 1,
            'prix_unitaire_ht' => 0,
            'remise_pct'       => 0,
            'taux_tva'         => 20,
            'prix_net_ht'      => 0,
            'montant_tva'      => 0,
            'montant_ttc'      => 0,
        ];
    }

    public function removeLigne(int $index): void
    {
        array_splice($this->lignes, $index, 1);
        $this->calculerTotaux();
    }

    public function searchArticle(int $index): void
    {
        $this->editingLigneIndex = $index;
        $term = $this->articleSearch;
        if (strlen($term) < 2) {
            $this->articleResults = [];
            return;
        }
        $this->articleResults = Article::where('actif', true)
            ->where(fn ($q) => $q->where('reference', 'like', "%{$term}%")
                ->orWhere('designation', 'like', "%{$term}%")
                ->orWhere('code_barre', 'like', "%{$term}%"))
            ->with('taxe')
            ->limit(8)
            ->get(['id', 'reference', 'designation', 'prix_vente_ht', 'taxe_id'])
            ->toArray();
    }

    public function selectArticle(int $articleId): void
    {
        $article = Article::with('taxe')->find($articleId);
        if (!$article || $this->editingLigneIndex === null) return;

        $index = $this->editingLigneIndex;
        $this->lignes[$index]['article_id']       = $article->id;
        $this->lignes[$index]['reference']        = $article->reference;
        $this->lignes[$index]['designation']      = $article->designation;
        $this->lignes[$index]['prix_unitaire_ht'] = (float) $article->prix_vente_ht;
        $this->lignes[$index]['taux_tva']         = $article->taxe ? (float) $article->taxe->taux : 20;
        $this->calculerLigne($index);

        $this->articleSearch = '';
        $this->articleResults = [];
        $this->editingLigneIndex = null;
    }

    public function updatedLignes(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $this->calculerLigne((int) $parts[0]);
        }
    }

    public function updatedRemiseGlobalePct(): void
    {
        $this->calculerTotaux();
    }

    private function calculerLigne(int $index): void
    {
        $l = &$this->lignes[$index];
        $prixNet = (float) $l['prix_unitaire_ht'] * (1 - (float) $l['remise_pct'] / 100);
        $l['prix_net_ht']  = round($prixNet * (float) $l['quantite'], 4);
        $l['montant_tva']  = round($l['prix_net_ht'] * (float) $l['taux_tva'] / 100, 4);
        $l['montant_ttc']  = round($l['prix_net_ht'] + $l['montant_tva'], 4);
        $this->calculerTotaux();
    }

    private function calculerTotaux(): void
    {
        $ht = collect($this->lignes)->sum('prix_net_ht');
        $remise = $ht * ($this->remise_globale_pct / 100);
        $htNet = $ht - $remise;
        $tva = collect($this->lignes)->sum('montant_tva') * (1 - $this->remise_globale_pct / 100);
        $this->total_ht  = round($htNet, 2);
        $this->total_tva = round($tva, 2);
        $this->total_ttc = round($htNet + $tva, 2);
    }

    public function save(): void
    {
        $this->validate([
            'client_id'      => 'required|exists:clients,id',
            'date_commande'  => 'required|date',
            'lignes'         => 'required|array|min:1',
            'lignes.*.designation' => 'required|string',
            'lignes.*.quantite'    => 'required|numeric|min:0.001',
        ]);

        $data = [
            'agence_id'               => Auth::user()->agence_id,
            'client_id'               => $this->client_id,
            'user_id'                 => Auth::id(),
            'date_commande'           => $this->date_commande,
            'date_livraison_souhaitee' => $this->date_livraison_souhaitee ?: null,
            'statut'                  => $this->statut,
            'notes'                   => $this->notes,
            'remise_globale_pct'      => $this->remise_globale_pct,
            'total_ht'                => $this->total_ht,
            'total_tva'               => $this->total_tva,
            'total_ttc'               => $this->total_ttc,
        ];

        if ($this->commandeId) {
            $commande = CommandeClient::findOrFail($this->commandeId);
            $commande->update($data);
            $commande->lignes()->delete();
        } else {
            $data['numero'] = $this->numero;
            $commande = CommandeClient::create($data);
            $this->commandeId = $commande->id;
        }

        foreach ($this->lignes as $ordre => $l) {
            $commande->lignes()->create([
                'article_id'       => $l['article_id'],
                'ordre'            => $ordre,
                'designation'      => $l['designation'],
                'quantite'         => $l['quantite'],
                'prix_unitaire_ht' => $l['prix_unitaire_ht'],
                'remise_pct'       => $l['remise_pct'],
                'prix_net_ht'      => $l['prix_net_ht'],
                'taux_tva'         => $l['taux_tva'],
                'montant_tva'      => $l['montant_tva'],
                'montant_ttc'      => $l['montant_ttc'],
            ]);
        }

        session()->flash('success', "Commande {$commande->numero} enregistrée.");
    }

    public function confirmer(): void
    {
        $this->save();

        if ($this->commandeId) {
            $commande = CommandeClient::findOrFail($this->commandeId);
            $commande->update(['statut' => 'confirmee']);
            $this->statut = 'confirmee';
            session()->flash('success', "Commande {$this->numero} confirmée.");
        }
    }

    public function with(): array
    {
        return [
            'clients'    => Client::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'prenom', 'raison_sociale', 'type', 'code']),
            'isEditable' => in_array($this->statut, ['brouillon', 'confirmee']),
            'title'      => $this->commandeId ? "Commande {$this->numero}" : 'Nouvelle commande',
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="space-y-4">

        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('ventes.commandes.index')" wire:navigate variant="ghost" />
                <flux:heading size="xl">{{ $title }}</flux:heading>
                @if($commandeId)
                    <flux:badge :color="match($statut) {
                        'brouillon'            => 'zinc',
                        'confirmee'            => 'blue',
                        'en_preparation'       => 'orange',
                        'partiellement_livree' => 'yellow',
                        'livree'               => 'green',
                        'facturee'             => 'purple',
                        'annulee'              => 'red',
                        default                => 'zinc'
                    }">{{ ucfirst(str_replace('_', ' ', $statut)) }}</flux:badge>
                @endif
            </div>
            <div class="flex gap-2">
                @if($commandeId)
                    <flux:button icon="arrow-down-tray" :href="route('ventes.commandes.pdf', $commandeId)" target="_blank" variant="ghost">
                        PDF
                    </flux:button>
                @endif
                @if($statut === 'brouillon' && $isEditable)
                    <flux:button wire:click="confirmer" variant="ghost" icon="check-badge" class="text-blue-600">
                        Confirmer
                    </flux:button>
                @endif
                @if($isEditable)
                    <flux:button wire:click="save" variant="primary" icon="check">
                        Enregistrer
                    </flux:button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.text>{{ session('success') }}</flux:callout.text>
            </flux:callout>
        @endif
        @if(session('error'))
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.text>{{ session('error') }}</flux:callout.text>
            </flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            {{-- En-tête --}}
            <flux:card class="p-4 lg:col-span-2">
                <flux:heading size="sm" class="mb-3">Informations</flux:heading>
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="numero" label="N° Commande" readonly class="bg-zinc-50 dark:bg-zinc-800" />
                    <div></div>
                    <div class="col-span-2">
                        <flux:select wire:model="client_id" label="Client *" :disabled="!$isEditable">
                            <option value="">Sélectionner un client...</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}">
                                    {{ $client->type === 'entreprise' ? $client->raison_sociale : "{$client->prenom} {$client->nom}" }}
                                    ({{ $client->code }})
                                </option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="date_commande" type="date" label="Date commande *" :disabled="!$isEditable" />
                    <flux:input wire:model="date_livraison_souhaitee" type="date" label="Livraison souhaitée" :disabled="!$isEditable" />
                </div>
            </flux:card>

            {{-- Totaux --}}
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Totaux</flux:heading>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-zinc-500">Total HT</span>
                        <span class="font-mono">{{ number_format($total_ht, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-zinc-500">TVA</span>
                        <span class="font-mono">{{ number_format($total_tva, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="border-t border-zinc-200 dark:border-zinc-700 pt-2 flex justify-between font-semibold text-base">
                        <span>Total TTC</span>
                        <span class="font-mono text-blue-700 dark:text-blue-400">{{ number_format($total_ttc, 2, ',', ' ') }} €</span>
                    </div>
                </div>
                <div class="mt-3">
                    <flux:input wire:model.live="remise_globale_pct" type="number" label="Remise globale (%)" step="0.01" min="0" max="100" :disabled="!$isEditable" />
                </div>
            </flux:card>
        </div>

        {{-- Lignes --}}
        <flux:card class="p-4">
            <div class="flex items-center justify-between mb-3">
                <flux:heading size="sm">Lignes</flux:heading>
                @if($isEditable)
                    <flux:button wire:click="addLigne" size="sm" icon="plus" variant="ghost">Ajouter une ligne</flux:button>
                @endif
            </div>

            {{-- Recherche article --}}
            @if($isEditable && $editingLigneIndex !== null)
                <div class="mb-3 flex gap-2">
                    <flux:input wire:model.live.debounce.200ms="articleSearch"
                        wire:updated-article-search="searchArticle({{ $editingLigneIndex }})"
                        placeholder="Rechercher un article (référence, désignation)..." icon="magnifying-glass" class="flex-1" />
                    <flux:button wire:click="$set('editingLigneIndex', null)" variant="ghost" size="sm">Fermer</flux:button>
                </div>
                @if(!empty($articleResults))
                    <div class="mb-3 border border-zinc-200 dark:border-zinc-700 rounded-lg divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach($articleResults as $art)
                            <button wire:click="selectArticle({{ $art['id'] }})"
                                class="w-full text-left px-4 py-2 hover:bg-zinc-50 dark:hover:bg-zinc-800 flex items-center justify-between">
                                <div>
                                    <span class="font-mono text-xs text-blue-600">{{ $art['reference'] }}</span>
                                    <span class="ml-2 text-sm">{{ $art['designation'] }}</span>
                                </div>
                                <span class="text-sm font-mono text-zinc-500">{{ number_format($art['prix_vente_ht'], 2, ',', ' ') }} € HT</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700 text-zinc-500">
                            <th class="pb-2 text-left w-8">#</th>
                            <th class="pb-2 text-left">Désignation</th>
                            <th class="pb-2 text-right w-24">Qté</th>
                            <th class="pb-2 text-right w-28">PU HT</th>
                            <th class="pb-2 text-right w-20">Rem %</th>
                            <th class="pb-2 text-right w-20">TVA %</th>
                            <th class="pb-2 text-right w-28">Net HT</th>
                            <th class="pb-2 text-right w-28">TTC</th>
                            @if($isEditable)
                                <th class="pb-2 w-8"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach($lignes as $index => $ligne)
                            <tr>
                                <td class="py-1 pr-2 text-zinc-400">{{ $index + 1 }}</td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <div class="flex gap-1">
                                            <flux:input wire:model.live="lignes.{{ $index }}.designation"
                                                placeholder="Désignation *" class="flex-1 text-sm" />
                                            <flux:button size="sm" icon="magnifying-glass"
                                                wire:click="$set('editingLigneIndex', {{ $index }})"
                                                variant="ghost" title="Rechercher article" />
                                        </div>
                                        @if($ligne['reference'])
                                            <div class="mt-0.5 font-mono text-xs text-blue-500">{{ $ligne['reference'] }}</div>
                                        @endif
                                    @else
                                        <div>{{ $ligne['designation'] }}</div>
                                        @if($ligne['reference'])
                                            <div class="font-mono text-xs text-blue-500">{{ $ligne['reference'] }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.quantite"
                                            type="number" step="0.001" min="0.001" class="w-24 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ number_format($ligne['quantite'], 3, ',', ' ') }}</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.prix_unitaire_ht"
                                            type="number" step="0.0001" min="0" class="w-28 text-right text-sm" />
                                    @else
                                        <div class="text-right font-mono">{{ number_format($ligne['prix_unitaire_ht'], 4, ',', ' ') }}</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.remise_pct"
                                            type="number" step="0.01" min="0" max="100" class="w-20 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ $ligne['remise_pct'] }}%</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.taux_tva"
                                            type="number" step="0.01" min="0" class="w-20 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ $ligne['taux_tva'] }}%</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2 text-right font-mono font-medium">
                                    {{ number_format($ligne['prix_net_ht'], 2, ',', ' ') }} €
                                </td>
                                <td class="py-1 text-right font-mono font-semibold text-blue-700 dark:text-blue-400">
                                    {{ number_format($ligne['montant_ttc'], 2, ',', ' ') }} €
                                </td>
                                @if($isEditable)
                                    <td class="py-1 pl-2">
                                        @if(count($lignes) > 1)
                                            <flux:button size="sm" icon="trash"
                                                wire:click="removeLigne({{ $index }})"
                                                variant="ghost" class="text-red-400" />
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </flux:card>

        {{-- Notes --}}
        <flux:card class="p-4">
            <flux:textarea wire:model="notes" label="Notes" rows="3" :disabled="!$isEditable"
                placeholder="Remarques, instructions particulières..." />
        </flux:card>

        @if($isEditable)
            <div class="flex justify-end gap-3">
                <flux:button :href="route('ventes.commandes.index')" wire:navigate variant="ghost">
                    Annuler
                </flux:button>
                @if($statut === 'brouillon')
                    <flux:button wire:click="confirmer" variant="ghost" icon="check-badge" class="text-blue-600">
                        Enregistrer et confirmer
                    </flux:button>
                @endif
                <flux:button wire:click="save" variant="primary" icon="check">
                    Enregistrer
                </flux:button>
            </div>
        @endif
    </div>
</x-layouts::app>
