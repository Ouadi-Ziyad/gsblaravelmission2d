@extends('sommaireComptable')

@section('contenu1')
    <div id="contenu">
        <h2>Édition des fiches à mettre en paiement</h2>
        <p>
            Choisissez d'abord le visiteur concerné, puis le mois et l'année pour éditer le montant à mettre en paiement.
        </p>

        @if($errors->any())
            <div class="erreurs">
                <ul>
                    @foreach($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('chemin_editionPaiement') }}">
            @csrf
            <fieldset style="border: 1px solid #ccc; padding: 15px; margin-bottom: 15px;">
                <legend>Visiteur</legend>
                <div class="corpsForm">
                    <label for="visiteur">Sélectionner le visiteur :</label>
                    <select id="visiteur" name="visiteur">
                        @php($visiteurParDefaut = old('visiteur'))
                        @if(!$visiteurParDefaut && !empty($visiteurs))
                            @php($visiteurParDefaut = $visiteurs[0]['id'])
                        @endif
                        @foreach($visiteurs as $visiteur)
                            <option value="{{ $visiteur['id'] }}" {{ $visiteur['id'] == $visiteurParDefaut ? 'selected' : '' }}>
                                {{ $visiteur['nom'] }} {{ $visiteur['prenom'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </fieldset>

            <fieldset style="border: 1px solid #ccc; padding: 15px;">
                <legend>Période</legend>
                <div class="corpsForm">
                    @php($moisSelectionne = old('mois', $moisCourant))
                    @php($anneeSelectionnee = old('annee', $anneeCourante))
                    <div style="margin-bottom: 10px;">
                        <label for="mois">Mois :</label>
                        <select id="mois" name="mois">
                            @foreach($moisDisponibles as $mois)
                                @php($moisValeur = str_pad($mois, 2, '0', STR_PAD_LEFT))
                                <option value="{{ $moisValeur }}" {{ $moisValeur == $moisSelectionne ? 'selected' : '' }}>
                                    {{ (int)$mois }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="annee">Année :</label>
                        <select id="annee" name="annee">
                            @foreach($anneesDisponibles as $annee)
                                <option value="{{ $annee }}" {{ (string)$annee === (string)$anneeSelectionnee ? 'selected' : '' }}>
                                    {{ $annee }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </fieldset>

            <div class="piedForm" style="margin-top: 20px;">
                <button type="submit">Télécharger le PDF</button>
                <a href="{{ route('chemin_suiviPaiement') }}" style="margin-left: 10px;">Retour</a>
            </div>
        </form>
    </div>
@endsection

