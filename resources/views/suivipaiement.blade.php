@extends('sommaireComptable')

@section('contenu1')
    <div id="contenu">
        <h2>Suivre le paiement des fiches de frais</h2>
        <p>Sélectionnez les fiches validées à mettre en paiement puis validez.</p>

        @if(!empty($message))
            <div style="color: green; padding: 10px; margin: 10px 0; background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px;">
                {{ $message }}
            </div>
        @endif

        <form method="post" action="{{ route('chemin_validerPaiement') }}">
            @csrf
            <table class="listeLegere" border="1" cellpadding="5" cellspacing="0" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background-color: #f2f2f2;">
                        <th style="text-align: center; padding: 8px;">Sélection</th>
                        <th style="padding: 8px;">Visiteur</th>
                        <th style="padding: 8px;">Mois</th>
                        <th style="text-align: right; padding: 8px;">Montant (€)</th>
                        <th style="padding: 8px;">Date modif</th>
                        <th style="padding: 8px;">État</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lesFiches as $fiche)
                        <tr>
                            <td style="text-align: center; padding: 8px;">
                                <input type="checkbox" name="fiches[]" value="{{ $fiche['idVisiteur'] }}|{{ $fiche['mois'] }}">
                            </td>
                            <td style="padding: 8px;">{{ $fiche['nom'] }} {{ $fiche['prenom'] }}</td>
                            <td style="padding: 8px;">{{ substr($fiche['mois'], 4, 2) }}/{{ substr($fiche['mois'], 0, 4) }}</td>
                            <td style="text-align: right; padding: 8px;">{{ number_format($fiche['montantValide'], 2, ',', ' ') }} €</td>
                            <td style="padding: 8px;">{{ $fiche['dateModif'] }}</td>
                            <td style="padding: 8px;">{{ $fiche['libEtat'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px; color: #666;">
                                Aucune fiche validée à mettre en paiement.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if(count($lesFiches) > 0)
                <div style="margin-top: 20px;">
                    <button type="submit">Valider le paiement des fiches sélectionnées</button>
                </div>
            @endif
        </form>
    </div>
@endsection