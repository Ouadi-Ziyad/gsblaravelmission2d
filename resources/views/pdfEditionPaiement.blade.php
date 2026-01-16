<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Édition paiement - {{ $moisFormate ?? '' }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 12px;
        }
        h1 {
            text-align: center;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            table-layout: fixed;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            vertical-align: middle;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .visiteur {
            width: 60%;
        }
        .montant {
            text-align: right;
            font-weight: bold;
            width: 40%;
            font-variant-numeric: tabular-nums;
        }
        .total {
            font-weight: bold;
            background-color: #f9f9f9;
        }
    </style>
</head>
<body>
    <h1>Édition des fiches à mettre en paiement</h1>
    <p><strong>Période :</strong> {{ $moisFormate ?? $mois ?? '' }}</p>
    @if(!empty($visiteurSelectionne))
        <p><strong>Visiteur :</strong> {{ $visiteurSelectionne['nom'] ?? '' }} {{ $visiteurSelectionne['prenom'] ?? '' }}</p>
    @endif
    <p><strong>État :</strong> Validée et mise en paiement</p>
    
    <table>
        <thead>
            <tr>
                <th class="visiteur">Visiteur</th>
                <th class="montant">Montant à payer (€)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($montants as $m)
                <tr>
                    <td>{{ $m['nom'] }} {{ $m['prenom'] }}</td>
                    <td class="montant">{{ number_format($m['total'], 2, ',', ' ') }} €</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" style="text-align:center;">Aucune fiche à mettre en paiement pour cette période.</td>
                </tr>
            @endforelse
            @if(count($montants) > 0)
                <tr class="total">
                    <td><strong>Total</strong></td>
                    <td class="montant">
                        <strong>{{ number_format(array_sum(array_column($montants, 'total')), 2, ',', ' ') }} €</strong>
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
    
    <p style="margin-top: 30px; font-size: 0.9em; color: #666;">
        Document généré le {{ date('d/m/Y à H:i') }}
    </p>
</body>
</html>