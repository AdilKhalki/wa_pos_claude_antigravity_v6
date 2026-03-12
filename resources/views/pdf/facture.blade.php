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

        .societe-block { width: 55%; }
        .societe-nom { font-size: 18px; font-weight: bold; color: #1e40af; }
        .societe-info { font-size: 9px; color: #555; line-height: 1.5; margin-top: 6px; }

        .doc-block { width: 40%; text-align: right; }
        .doc-titre { font-size: 22px; font-weight: bold; color: #1e40af; text-transform: uppercase; }
        .doc-numero { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .doc-date { font-size: 10px; color: #555; margin-top: 2px; }

        .divider { border-top: 2px solid #1e40af; margin: 20px 0; }

        .addresses { display: flex; justify-content: space-between; margin-bottom: 25px; }
        .address-box { width: 48%; padding: 12px; background: #f8fafc; border-left: 3px solid #1e40af; }
        .address-label { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #1e40af; margin-bottom: 5px; }
        .address-name { font-size: 12px; font-weight: bold; }
        .address-detail { font-size: 9px; color: #444; line-height: 1.6; }

        table.lignes { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.lignes thead tr { background: #1e40af; color: white; }
        table.lignes thead th { padding: 8px 6px; font-size: 9px; text-align: left; }
        table.lignes thead th.right { text-align: right; }
        table.lignes tbody tr:nth-child(even) { background: #f1f5f9; }
        table.lignes tbody td { padding: 7px 6px; font-size: 9px; border-bottom: 1px solid #e2e8f0; }
        table.lignes tbody td.right { text-align: right; }

        .totaux { float: right; width: 260px; margin-top: 10px; }
        .totaux table { width: 100%; border-collapse: collapse; }
        .totaux td { padding: 5px 8px; font-size: 10px; }
        .totaux tr.total-ht td { background: #f1f5f9; }
        .totaux tr.total-ttc td { background: #1e40af; color: white; font-weight: bold; font-size: 12px; }

        .clear { clear: both; }

        .footer { margin-top: 40px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #888; text-align: center; }

        .badge { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 8px; font-weight: bold; }
        .badge-green { background: #dcfce7; color: #166534; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-orange { background: #fed7aa; color: #92400e; }
    </style>
</head>
<body>
<div class="page">

    {{-- Header --}}
    <div class="header">
        <div class="societe-block">
            <div class="societe-nom">{{ $societe?->nom ?? config('app.name') }}</div>
            @if($societe)
                <div class="societe-info">
                    {{ $societe->adresse }}<br>
                    {{ $societe->code_postal }} {{ $societe->ville }}<br>
                    @if($societe->telephone) Tél : {{ $societe->telephone }}<br>@endif
                    @if($societe->email) Email : {{ $societe->email }}<br>@endif
                    @if($societe->siret) SIRET : {{ $societe->siret }}<br>@endif
                    @if($societe->tva_intra) N° TVA : {{ $societe->tva_intra }}@endif
                </div>
            @endif
        </div>
        <div class="doc-block">
            <div class="doc-titre">Facture</div>
            <div class="doc-numero">{{ $facture->numero }}</div>
            <div class="doc-date">Date : {{ $facture->date_facture->format('d/m/Y') }}</div>
            @if($facture->date_echeance)
                <div class="doc-date">Échéance : {{ $facture->date_echeance->format('d/m/Y') }}</div>
            @endif
        </div>
    </div>

    <div class="divider"></div>

    {{-- Adresses --}}
    <div class="addresses">
        <div class="address-box">
            <div class="address-label">Émetteur</div>
            <div class="address-name">{{ $societe?->nom ?? config('app.name') }}</div>
            @if($societe)
                <div class="address-detail">
                    {{ $societe->adresse }}<br>
                    {{ $societe->code_postal }} {{ $societe->ville }}
                </div>
            @endif
        </div>
        <div class="address-box">
            <div class="address-label">Facturé à</div>
            <div class="address-name">{{ $facture->client->nom_complet }}</div>
            <div class="address-detail">
                @if($facture->client->raison_sociale && $facture->client->type === 'entreprise')
                    {{ $facture->client->raison_sociale }}<br>
                @endif
                {{ $facture->client->adresse }}<br>
                {{ $facture->client->code_postal }} {{ $facture->client->ville }}<br>
                @if($facture->client->siret) SIRET : {{ $facture->client->siret }}<br>@endif
                @if($facture->client->tva_intra) TVA : {{ $facture->client->tva_intra }}@endif
            </div>
        </div>
    </div>

    {{-- Lignes --}}
    <table class="lignes">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:38%">Désignation</th>
                <th class="right" style="width:10%">Qté</th>
                <th class="right" style="width:12%">P.U. HT</th>
                <th class="right" style="width:8%">Remise</th>
                <th class="right" style="width:12%">Net HT</th>
                <th class="right" style="width:7%">TVA</th>
                <th class="right" style="width:12%">Total TTC</th>
            </tr>
        </thead>
        <tbody>
            @foreach($facture->lignes as $i => $ligne)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $ligne->designation }}</strong>
                        @if($ligne->description)
                            <br><span style="color:#666">{{ $ligne->description }}</span>
                        @endif
                    </td>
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

    {{-- Totaux --}}
    <div class="totaux">
        <table>
            <tr>
                <td>Total HT</td>
                <td style="text-align:right">{{ number_format($facture->total_ht, 2, ',', ' ') }} €</td>
            </tr>
            @if($facture->total_remise > 0)
                <tr>
                    <td>Remise</td>
                    <td style="text-align:right">- {{ number_format($facture->total_remise, 2, ',', ' ') }} €</td>
                </tr>
            @endif
            <tr class="total-ht">
                <td>Total TVA</td>
                <td style="text-align:right">{{ number_format($facture->total_tva, 2, ',', ' ') }} €</td>
            </tr>
            <tr class="total-ttc">
                <td>TOTAL TTC</td>
                <td style="text-align:right">{{ number_format($facture->total_ttc, 2, ',', ' ') }} €</td>
            </tr>
            @if($facture->montant_paye > 0)
                <tr>
                    <td>Déjà réglé</td>
                    <td style="text-align:right">{{ number_format($facture->montant_paye, 2, ',', ' ') }} €</td>
                </tr>
                <tr style="font-weight:bold">
                    <td>Reste à payer</td>
                    <td style="text-align:right; color:#dc2626">{{ number_format($facture->montant_restant, 2, ',', ' ') }} €</td>
                </tr>
            @endif
        </table>
    </div>
    <div class="clear"></div>

    {{-- Notes & Conditions --}}
    @if($facture->notes)
        <div style="margin-top: 20px; padding: 10px; background: #f8fafc; border-left: 3px solid #cbd5e1; font-size: 9px;">
            <strong>Notes :</strong><br>{{ $facture->notes }}
        </div>
    @endif

    @if($facture->modeReglement)
        <div style="margin-top: 10px; font-size: 9px; color: #555;">
            Mode de règlement : <strong>{{ $facture->modeReglement->nom }}</strong>
        </div>
    @endif

    {{-- Footer --}}
    <div class="footer">
        @if($societe?->pied_facture)
            {{ $societe->pied_facture }}<br>
        @endif
        Document généré le {{ now()->format('d/m/Y à H:i') }}
    </div>
</div>
</body>
</html>
