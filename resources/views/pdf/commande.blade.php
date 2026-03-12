<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1a1a1a; }
        .page { padding: 30px 35px; }
        .header { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .societe-nom { font-size: 18px; font-weight: bold; color: #1d4ed8; }
        .societe-info { font-size: 9px; color: #555; line-height: 1.5; margin-top: 6px; }
        .doc-titre { font-size: 22px; font-weight: bold; color: #1d4ed8; text-transform: uppercase; }
        .doc-numero { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .doc-date { font-size: 10px; color: #555; margin-top: 2px; }
        .divider { border-top: 2px solid #1d4ed8; margin: 20px 0; }
        .addresses { display: flex; justify-content: space-between; margin-bottom: 25px; }
        .address-box { width: 48%; padding: 12px; background: #eff6ff; border-left: 3px solid #1d4ed8; }
        .address-label { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #1d4ed8; margin-bottom: 5px; }
        .address-name { font-size: 12px; font-weight: bold; }
        .address-detail { font-size: 9px; color: #444; line-height: 1.6; }
        table.lignes { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.lignes thead tr { background: #1d4ed8; color: white; }
        table.lignes thead th { padding: 8px 6px; font-size: 9px; text-align: left; }
        table.lignes thead th.right { text-align: right; }
        table.lignes tbody tr:nth-child(even) { background: #eff6ff; }
        table.lignes tbody td { padding: 7px 6px; font-size: 9px; border-bottom: 1px solid #bfdbfe; }
        table.lignes tbody td.right { text-align: right; }
        .totaux { float: right; width: 260px; margin-top: 10px; }
        .totaux table { width: 100%; border-collapse: collapse; }
        .totaux td { padding: 5px 8px; font-size: 10px; }
        .totaux tr.total-ttc td { background: #1d4ed8; color: white; font-weight: bold; font-size: 12px; }
        .clear { clear: both; }
        .footer { margin-top: 40px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #888; text-align: center; }
        .statut-badge { display:inline-block; padding: 3px 10px; border-radius: 10px; font-size: 8px; font-weight: bold; background:#dbeafe; color:#1d4ed8; }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <div>
            <div class="societe-nom">{{ $societe?->nom ?? config('app.name') }}</div>
            @if($societe)
                <div class="societe-info">
                    {{ $societe->adresse }}<br>
                    {{ $societe->code_postal }} {{ $societe->ville }}<br>
                    @if($societe->telephone) Tél : {{ $societe->telephone }}<br>@endif
                    @if($societe->email) Email : {{ $societe->email }}<br>@endif
                    @if($societe->siret) SIRET : {{ $societe->siret }}<br>@endif
                </div>
            @endif
        </div>
        <div style="text-align:right">
            <div class="doc-titre">Commande client</div>
            <div class="doc-numero">{{ $commande->numero }}</div>
            <div class="doc-date">Date : {{ $commande->date_commande->format('d/m/Y') }}</div>
            @if($commande->date_livraison_souhaitee)
                <div class="doc-date">Livraison souhaitée : {{ \Carbon\Carbon::parse($commande->date_livraison_souhaitee)->format('d/m/Y') }}</div>
            @endif
            <div style="margin-top:6px"><span class="statut-badge">{{ strtoupper($commande->statut) }}</span></div>
        </div>
    </div>

    <div class="divider"></div>

    <div class="addresses">
        <div class="address-box">
            <div class="address-label">Émetteur</div>
            <div class="address-name">{{ $societe?->nom ?? config('app.name') }}</div>
        </div>
        <div class="address-box">
            <div class="address-label">Client</div>
            <div class="address-name">{{ $commande->client->nom }}</div>
            <div class="address-detail">
                @if($commande->client->adresse){{ $commande->client->adresse }}<br>@endif
                {{ $commande->client->code_postal }} {{ $commande->client->ville }}
                @if($commande->client->email)<br>{{ $commande->client->email }}@endif
            </div>
        </div>
    </div>

    <table class="lignes">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:42%">Désignation</th>
                <th class="right" style="width:10%">Qté</th>
                <th class="right" style="width:12%">P.U. HT</th>
                <th class="right" style="width:8%">Remise</th>
                <th class="right" style="width:12%">Net HT</th>
                <th class="right" style="width:7%">TVA</th>
                <th class="right" style="width:12%">TTC</th>
            </tr>
        </thead>
        <tbody>
            @foreach($commande->lignes as $i => $ligne)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $ligne->designation }}</strong></td>
                    <td class="right">{{ number_format($ligne->quantite, 2, ',', ' ') }}</td>
                    <td class="right">{{ number_format($ligne->prix_unitaire_ht, 2, ',', ' ') }} €</td>
                    <td class="right">{{ $ligne->remise_pct > 0 ? number_format($ligne->remise_pct, 1) . '%' : '—' }}</td>
                    <td class="right">{{ number_format($ligne->prix_net_ht, 2, ',', ' ') }} €</td>
                    <td class="right">{{ number_format($ligne->taux_tva, 1) }}%</td>
                    <td class="right"><strong>{{ number_format($ligne->montant_ttc, 2, ',', ' ') }} €</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totaux">
        <table>
            <tr><td>Total HT</td><td style="text-align:right">{{ number_format($commande->total_ht, 2, ',', ' ') }} €</td></tr>
            <tr><td>Total TVA</td><td style="text-align:right">{{ number_format($commande->total_tva, 2, ',', ' ') }} €</td></tr>
            <tr class="total-ttc">
                <td>TOTAL TTC</td>
                <td style="text-align:right">{{ number_format($commande->total_ttc, 2, ',', ' ') }} €</td>
            </tr>
        </table>
    </div>
    <div class="clear"></div>

    @if($commande->notes)
        <div style="margin-top:20px; padding:10px; background:#f8fafc; border-left:3px solid #94a3b8; font-size:9px;">
            <strong>Notes :</strong> {{ $commande->notes }}
        </div>
    @endif

    <div class="footer">
        {{ $societe?->nom ?? config('app.name') }}
        @if($societe?->siret) — SIRET : {{ $societe->siret }}@endif
        @if($societe?->tva_intra) — TVA : {{ $societe->tva_intra }}@endif
    </div>
</div>
</body>
</html>
