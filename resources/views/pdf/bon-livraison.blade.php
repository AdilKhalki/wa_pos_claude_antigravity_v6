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
        .societe-nom { font-size: 18px; font-weight: bold; color: #7c3aed; }
        .societe-info { font-size: 9px; color: #555; line-height: 1.5; margin-top: 6px; }
        .doc-titre { font-size: 22px; font-weight: bold; color: #7c3aed; text-transform: uppercase; }
        .doc-numero { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .divider { border-top: 2px solid #7c3aed; margin: 20px 0; }
        .addresses { display: flex; justify-content: space-between; margin-bottom: 25px; }
        .address-box { width: 48%; padding: 12px; background: #faf5ff; border-left: 3px solid #7c3aed; }
        .address-label { font-size: 8px; font-weight: bold; text-transform: uppercase; color: #7c3aed; margin-bottom: 5px; }
        .address-name { font-size: 12px; font-weight: bold; }
        .address-detail { font-size: 9px; color: #444; line-height: 1.6; }
        table.lignes { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.lignes thead tr { background: #7c3aed; color: white; }
        table.lignes thead th { padding: 8px 6px; font-size: 9px; text-align: left; }
        table.lignes thead th.right { text-align: right; }
        table.lignes tbody tr:nth-child(even) { background: #faf5ff; }
        table.lignes tbody td { padding: 7px 6px; font-size: 9px; border-bottom: 1px solid #ede9fe; }
        table.lignes tbody td.right { text-align: right; }
        .depot-info { margin-top: 20px; padding: 10px; background: #f5f3ff; border: 1px solid #ddd6fe; font-size: 9px; }
        .footer { margin-top: 40px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 8px; color: #888; text-align: center; }
        .signature { display: flex; justify-content: space-between; margin-top: 40px; }
        .signature-box { width: 45%; border-top: 1px solid #333; padding-top: 8px; font-size: 9px; text-align: center; }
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
                </div>
            @endif
        </div>
        <div style="text-align:right">
            <div class="doc-titre">Bon de livraison</div>
            <div class="doc-numero">{{ $bl->numero }}</div>
            <div style="font-size:10px; color:#555; margin-top:4px">Date : {{ $bl->date_bl->format('d/m/Y') }}</div>
        </div>
    </div>

    <div class="divider"></div>

    <div class="addresses">
        <div class="address-box">
            <div class="address-label">Expédié depuis</div>
            <div class="address-name">{{ $bl->depot->nom }}</div>
            <div class="address-detail">{{ $bl->depot->adresse }}</div>
        </div>
        <div class="address-box">
            <div class="address-label">Livré à</div>
            <div class="address-name">{{ $bl->client->nom_complet }}</div>
            <div class="address-detail">
                @if($bl->adresse_livraison)
                    {{ $bl->adresse_livraison }}
                @else
                    {{ $bl->client->adresse }}<br>
                    {{ $bl->client->code_postal }} {{ $bl->client->ville }}
                @endif
            </div>
        </div>
    </div>

    <table class="lignes">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:55%">Désignation</th>
                <th class="right" style="width:15%">Quantité livrée</th>
                <th style="width:25%">Observation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($bl->lignes as $i => $ligne)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $ligne->designation }}</strong></td>
                    <td class="right" style="font-size:12px; font-weight:bold">
                        {{ number_format($ligne->quantite, 2, ',', ' ') }}
                    </td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($bl->notes)
        <div style="margin-top: 15px; padding: 10px; background: #f8fafc; border-left: 3px solid #7c3aed; font-size: 9px;">
            <strong>Notes :</strong> {{ $bl->notes }}
        </div>
    @endif

    <div class="signature">
        <div class="signature-box">
            Signature livreur
        </div>
        <div class="signature-box">
            Signature client<br>
            <span style="font-size:8px; color:#666">Lu et approuvé, bon pour réception</span>
        </div>
    </div>

    <div class="footer">
        Document généré le {{ now()->format('d/m/Y à H:i') }}
    </div>
</div>
</body>
</html>
