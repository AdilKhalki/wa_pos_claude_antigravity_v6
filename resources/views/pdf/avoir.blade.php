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
        .societe-nom { font-size: 18px; font-weight: bold; color: #b45309; }
        .societe-info { font-size: 9px; color: #555; line-height: 1.5; margin-top: 6px; }
        .doc-titre { font-size: 22px; font-weight: bold; color: #b45309; text-transform: uppercase; }
        .doc-numero { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .doc-date { font-size: 10px; color: #555; margin-top: 2px; }
        .divider { border-top: 2px solid #b45309; margin: 20px 0; }
        .addresses { display: flex; justify-content: space-between; margin-bottom: 25px; }
        .address-box { width: 48%; padding: 12px; background: #fffbeb; border-left: 3px solid #b45309; }
        .address-label { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #b45309; margin-bottom: 5px; }
        .address-name { font-size: 12px; font-weight: bold; }
        .address-detail { font-size: 9px; color: #444; line-height: 1.6; }
        table.lignes { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.lignes thead tr { background: #b45309; color: white; }
        table.lignes thead th { padding: 8px 6px; font-size: 9px; text-align: left; }
        table.lignes thead th.right { text-align: right; }
        table.lignes tbody tr:nth-child(even) { background: #fffbeb; }
        table.lignes tbody td { padding: 7px 6px; font-size: 9px; border-bottom: 1px solid #fde68a; }
        table.lignes tbody td.right { text-align: right; }
        .totaux { float: right; width: 260px; margin-top: 10px; }
        .totaux table { width: 100%; border-collapse: collapse; }
        .totaux td { padding: 5px 8px; font-size: 10px; }
        .totaux tr.total-ttc td { background: #b45309; color: white; font-weight: bold; font-size: 12px; }
        .clear { clear: both; }
        .mention { margin-top: 20px; padding: 10px; background: #fef3c7; border-left: 3px solid #f59e0b; font-size: 9px; }
        .footer { margin-top: 40px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #888; text-align: center; }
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
            <div class="doc-titre">Avoir client</div>
            <div class="doc-numero">{{ $avoir->numero }}</div>
            <div class="doc-date">Date : {{ $avoir->date_avoir->format('d/m/Y') }}</div>
            <div class="doc-date" style="margin-top:4px">
                Motif : {{ str_replace('_', ' ', $avoir->motif) }}
            </div>
        </div>
    </div>

    <div class="divider"></div>

    <div class="addresses">
        <div class="address-box">
            <div class="address-label">Émetteur</div>
            <div class="address-name">{{ $societe?->nom ?? config('app.name') }}</div>
        </div>
        <div class="address-box">
            <div class="address-label">Bénéficiaire</div>
            <div class="address-name">{{ $avoir->client->nom }}</div>
            <div class="address-detail">
                @if($avoir->client->adresse){{ $avoir->client->adresse }}<br>@endif
                {{ $avoir->client->code_postal }} {{ $avoir->client->ville }}
                @if($avoir->client->email)<br>{{ $avoir->client->email }}@endif
            </div>
        </div>
    </div>

    <table class="lignes">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:45%">Désignation</th>
                <th class="right" style="width:10%">Qté</th>
                <th class="right" style="width:13%">P.U. HT</th>
                <th class="right" style="width:8%">Remise</th>
                <th class="right" style="width:12%">Net HT</th>
                <th class="right" style="width:7%">TVA</th>
            </tr>
        </thead>
        <tbody>
            @foreach($avoir->lignes as $i => $ligne)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $ligne->designation }}</strong></td>
                    <td class="right">{{ number_format($ligne->quantite, 2, ',', ' ') }}</td>
                    <td class="right">{{ number_format($ligne->prix_unitaire_ht, 2, ',', ' ') }} €</td>
                    <td class="right">{{ $ligne->remise_pct > 0 ? number_format($ligne->remise_pct, 1) . '%' : '—' }}</td>
                    <td class="right">{{ number_format($ligne->prix_net_ht, 2, ',', ' ') }} €</td>
                    <td class="right">{{ number_format($ligne->taux_tva, 1) }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totaux">
        <table>
            <tr><td>Total HT</td><td style="text-align:right">{{ number_format($avoir->total_ht, 2, ',', ' ') }} €</td></tr>
            <tr><td>Total TVA</td><td style="text-align:right">{{ number_format($avoir->total_tva, 2, ',', ' ') }} €</td></tr>
            <tr class="total-ttc">
                <td>MONTANT AVOIR TTC</td>
                <td style="text-align:right">{{ number_format($avoir->total_ttc, 2, ',', ' ') }} €</td>
            </tr>
        </table>
    </div>
    <div class="clear"></div>

    <div class="mention">
        Cet avoir d'un montant de <strong>{{ number_format($avoir->total_ttc, 2, ',', ' ') }} €</strong>
        est à valoir sur vos prochaines commandes ou à déduire de votre prochaine facture.
        @if($avoir->montant_restant > 0)
            Solde disponible : <strong>{{ number_format($avoir->montant_restant, 2, ',', ' ') }} €</strong>.
        @endif
    </div>

    @if($avoir->notes)
        <div style="margin-top:10px; padding:10px; background:#f8fafc; border-left:3px solid #94a3b8; font-size:9px;">
            <strong>Notes :</strong> {{ $avoir->notes }}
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
