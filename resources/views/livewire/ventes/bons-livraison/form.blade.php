<?php

use App\Models\Article;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Depot;
use App\Services\DocumentNumerotationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {
    public ?BonLivraison $bl = null;
    public bool $isEdit = false;

    // En-tête
    public string $numero = '';
    public ?int $client_id = null;
    public ?int $depot_id = null;
    public string $date_bl = '';
    public string $adresse_livraison = '';
    public string $notes = '';

    // Lignes
    public array $lignes = [];

    // Totaux calculés
    public float $total_ht = 0;
    public float $total_tva = 0;
    public float $total_ttc = 0;

    // Recherche article
    public string $searchArticle = '';
    public array $articlesResultats = [];

    public function mount(?BonLivraison $bl = null): void
    {
        $this->date_bl = now()->toDateString();
        $this->depot_id = Auth::user()->depot_id;

        if ($bl && $bl->exists) {
            $this->bl = $bl;
            $this->isEdit = true;
            $this->fill($bl->only(['client_id', 'depot_id', 'adresse_livraison', 'notes']));
            $this->numero = $bl->numero;
            $this->date_bl = $bl->date_bl->toDateString();

            foreach ($bl->lignes as $ligne) {
                $this->lignes[] = [
                    'article_id'       => $ligne->article_id,
                    'designation'      => $ligne->designation,
                    'quantite'         => (float) $ligne->quantite,
                    'prix_unitaire_ht' => (float) $ligne->prix_unitaire_ht,
                    'remise_pct'       => (float) $ligne->remise_pct,
                    'taux_tva'         => (float) $ligne->taux_tva,
                    'prix_net_ht'      => (float) $ligne->prix_net_ht,
                    'montant_tva'      => (float) $ligne->montant_tva,
                    'montant_ttc'      => (float) $ligne->montant_ttc,
                ];
            }
        } else {
            $this->numero = app(DocumentNumerotationService::class)->generer('bon_livraison');
            $this->ajouterLigne();
        }

        $this->recalculer();
    }

    public function updatedSearchArticle(): void
    {
        if (strlen($this->searchArticle) >= 2) {
            $this->articlesResultats = Article::where('actif', true)
                ->where(function ($q) {
                    $q->where('reference', 'like', "%{$this->searchArticle}%")
                      ->orWhere('designation', 'like', "%{$this->searchArticle}%")
                      ->orWhere('code_barre', 'like', "%{$this->searchArticle}%");
                })
                ->with('taxe')
                ->limit(8)
                ->get()
                ->toArray();
        } else {
            $this->articlesResultats = [];
        }
    }

    public function selectionnerArticle(int $index, int $articleId): void
    {
        $article = Article::with('taxe')->find($articleId);
        if (!$article) return;

        $this->lignes[$index]['article_id']       = $article->id;
        $this->lignes[$index]['designation']      = $article->designation;
        $this->lignes[$index]['prix_unitaire_ht'] = (float) $article->prix_vente_ht;
        $this->lignes[$index]['taux_tva']         = $article->taxe ? (float) $article->taxe->taux : 0;
        $this->searchArticle = '';
        $this->articlesResultats = [];
        $this->calculerLigne($index);
    }

    public function updatedLignes(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $this->calculerLigne((int) $parts[0]);
        }
    }

    public function ajouterLigne(): void
    {
        $this->lignes[] = [
            'article_id'       => null,
            'designation'      => '',
            'quantite'         => 1,
            'prix_unitaire_ht' => 0,
            'remise_pct'       => 0,
            'taux_tva'         => 20,
            'prix_net_ht'      => 0,
            'montant_tva'      => 0,
            'montant_ttc'      => 0,
        ];
    }

    public function supprimerLigne(int $index): void
    {
        array_splice($this->lignes, $index, 1);
        $this->recalculer();
    }

    private function calculerLigne(int $index): void
    {
        $l = &$this->lignes[$index];
        $qte = (float) $l['quantite'];
        $pu  = (float) $l['prix_unitaire_ht'];
        $rem = (float) $l['remise_pct'];
        $tva = (float) $l['taux_tva'];

        $netHt = $pu * $qte * (1 - $rem / 100);
        $mntTva = $netHt * $tva / 100;

        $l['prix_net_ht']  = round($netHt, 4);
        $l['montant_tva']  = round($mntTva, 4);
        $l['montant_ttc']  = round($netHt + $mntTva, 4);

        $this->recalculer();
    }

    private function recalculer(): void
    {
        $this->total_ht  = array_sum(array_column($this->lignes, 'prix_net_ht'));
        $this->total_tva = array_sum(array_column($this->lignes, 'montant_tva'));
        $this->total_ttc = $this->total_ht + $this->total_tva;
    }

    public function save(): void
    {
        $this->validate([
            'client_id' => 'required|exists:clients,id',
            'depot_id'  => 'required|exists:depots,id',
            'date_bl'   => 'required|date',
            'lignes'    => 'required|array|min:1',
            'lignes.*.designation' => 'required|string',
            'lignes.*.quantite'    => 'required|numeric|min:0.001',
        ]);

        $blData = [
            'agence_id'         => Auth::user()->agence_id,
            'client_id'         => $this->client_id,
            'depot_id'          => $this->depot_id,
            'user_id'           => Auth::id(),
            'numero'            => $this->numero,
            'date_bl'           => $this->date_bl,
            'statut'            => 'brouillon',
            'total_ht'          => $this->total_ht,
            'total_tva'         => $this->total_tva,
            'total_ttc'         => $this->total_ttc,
            'adresse_livraison' => $this->adresse_livraison,
            'notes'             => $this->notes,
        ];

        \Illuminate\Support\Facades\DB::transaction(function () use ($blData) {
            if ($this->isEdit) {
                $this->bl->update($blData);
                $this->bl->lignes()->delete();
            } else {
                $this->bl = BonLivraison::create($blData);
            }

            foreach ($this->lignes as $i => $ligne) {
                $this->bl->lignes()->create([
                    'ordre'            => $i,
                    'article_id'       => $ligne['article_id'],
                    'designation'      => $ligne['designation'],
                    'quantite'         => $ligne['quantite'],
                    'prix_unitaire_ht' => $ligne['prix_unitaire_ht'],
                    'remise_pct'       => $ligne['remise_pct'],
                    'prix_net_ht'      => $ligne['prix_net_ht'],
                    'taux_tva'         => $ligne['taux_tva'],
                    'montant_tva'      => $ligne['montant_tva'],
                    'montant_ttc'      => $ligne['montant_ttc'],
                ]);
            }
        });

        session()->flash('success', 'Bon de livraison ' . ($this->isEdit ? 'mis à jour' : 'créé') . '.');
        $this->redirect(route('ventes.bons-livraison.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'clients' => Client::where('actif', true)->orderBy('nom')->get(),
            'depots'  => Depot::where('actif', true)->orderBy('nom')->get(),
        ];
    }
}; ?>

<x-layouts::app :title="$isEdit ? 'Modifier BL' : 'Nouveau bon de livraison'">
    <div class="mx-auto max-w-5xl space-y-4">

        <div class="flex items-center gap-4">
            <flux:button icon="arrow-left" variant="ghost" :href="route('ventes.bons-livraison.index')" wire:navigate />
            <flux:heading size="xl">{{ $isEdit ? 'Modifier le bon de livraison' : 'Nouveau bon de livraison' }}</flux:heading>
        </div>

        <form wire:submit="save" class="space-y-4">

            {{-- En-tête --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">En-tête</flux:heading>
                <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                    <flux:input wire:model="numero" label="N° BL" readonly class="bg-zinc-50" />
                    <flux:input wire:model="date_bl" label="Date" type="date" required />
                    <flux:select wire:model="client_id" label="Client" required>
                        <option value="">-- Choisir un client --</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->nom_complet }} ({{ $client->code }})</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="depot_id" label="Dépôt" required>
                        <option value="">-- Choisir un dépôt --</option>
                        @foreach($depots as $depot)
                            <option value="{{ $depot->id }}">{{ $depot->nom }}</option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:input wire:model="adresse_livraison" label="Adresse de livraison" placeholder="Si différente de l'adresse client" />
            </flux:card>

            {{-- Lignes --}}
            <flux:card class="p-6 space-y-3">
                <div class="flex items-center justify-between">
                    <flux:heading size="sm">Lignes</flux:heading>
                    <flux:button type="button" icon="plus" size="sm" variant="ghost" wire:click="ajouterLigne">
                        Ajouter une ligne
                    </flux:button>
                </div>

                {{-- Recherche article --}}
                @if(count($articlesResultats))
                    <div class="relative z-10">
                        <div class="absolute w-full border border-zinc-200 dark:border-zinc-700 rounded-lg bg-white dark:bg-zinc-900 shadow-lg overflow-hidden">
                            @foreach($articlesResultats as $art)
                                <button type="button" wire:click="selectionnerArticle({{ count($lignes) - 1 }}, {{ $art['id'] }})"
                                    class="w-full text-left px-4 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-sm flex justify-between">
                                    <span><strong>{{ $art['reference'] }}</strong> — {{ $art['designation'] }}</span>
                                    <span class="text-zinc-400">{{ number_format($art['prix_vente_ht'], 2, ',', ' ') }} € HT</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Table des lignes --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-200 dark:border-zinc-700 text-xs text-zinc-500">
                                <th class="py-2 text-left w-8">#</th>
                                <th class="py-2 text-left">Désignation</th>
                                <th class="py-2 text-right w-20">Qté</th>
                                <th class="py-2 text-right w-24">PU HT</th>
                                <th class="py-2 text-right w-16">Rem%</th>
                                <th class="py-2 text-right w-20">Net HT</th>
                                <th class="py-2 text-right w-16">TVA%</th>
                                <th class="py-2 text-right w-24">TTC</th>
                                <th class="py-2 w-8"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lignes as $i => $ligne)
                                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                                    <td class="py-1 pr-2 text-zinc-400 text-xs">{{ $i + 1 }}</td>
                                    <td class="py-1 pr-2">
                                        <flux:input
                                            wire:model.blur="lignes.{{ $i }}.designation"
                                            placeholder="Désignation article..."
                                            size="sm"
                                            wire:focus="searchArticle = '{{ $i }}'"
                                        />
                                        @if(!$ligne['article_id'])
                                            <flux:input
                                                wire:model.live.debounce.300ms="searchArticle"
                                                placeholder="Rechercher un article..."
                                                size="sm"
                                                class="mt-1"
                                            />
                                        @endif
                                    </td>
                                    <td class="py-1 pr-2">
                                        <flux:input wire:model.blur="lignes.{{ $i }}.quantite" type="number" step="0.001" min="0" size="sm" class="text-right" />
                                    </td>
                                    <td class="py-1 pr-2">
                                        <flux:input wire:model.blur="lignes.{{ $i }}.prix_unitaire_ht" type="number" step="0.0001" min="0" size="sm" class="text-right" />
                                    </td>
                                    <td class="py-1 pr-2">
                                        <flux:input wire:model.blur="lignes.{{ $i }}.remise_pct" type="number" step="0.01" min="0" max="100" size="sm" class="text-right" />
                                    </td>
                                    <td class="py-1 pr-2 text-right font-medium text-sm">
                                        {{ number_format($ligne['prix_net_ht'], 2, ',', ' ') }}
                                    </td>
                                    <td class="py-1 pr-2">
                                        <flux:input wire:model.blur="lignes.{{ $i }}.taux_tva" type="number" step="0.1" min="0" max="100" size="sm" class="text-right" />
                                    </td>
                                    <td class="py-1 pr-2 text-right font-semibold">
                                        {{ number_format($ligne['montant_ttc'], 2, ',', ' ') }}
                                    </td>
                                    <td class="py-1">
                                        @if(count($lignes) > 1)
                                            <flux:button type="button" size="sm" variant="ghost" icon="x-mark" class="text-red-400"
                                                wire:click="supprimerLigne({{ $i }})" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Totaux --}}
                <div class="flex justify-end">
                    <div class="w-64 space-y-1 text-sm">
                        <div class="flex justify-between">
                            <span class="text-zinc-500">Total HT</span>
                            <span class="font-medium">{{ number_format($total_ht, 2, ',', ' ') }} €</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-500">Total TVA</span>
                            <span>{{ number_format($total_tva, 2, ',', ' ') }} €</span>
                        </div>
                        <div class="flex justify-between border-t border-zinc-200 dark:border-zinc-700 pt-1 font-bold text-base">
                            <span>Total TTC</span>
                            <span class="text-blue-600">{{ number_format($total_ttc, 2, ',', ' ') }} €</span>
                        </div>
                    </div>
                </div>
            </flux:card>

            {{-- Notes --}}
            <flux:card class="p-4">
                <flux:textarea wire:model="notes" label="Notes" rows="2" />
            </flux:card>

            {{-- Actions --}}
            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" :href="route('ventes.bons-livraison.index')" wire:navigate>
                    Annuler
                </flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $isEdit ? 'Enregistrer' : 'Créer le BL' }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
