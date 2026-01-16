@extends('modeles/visiteur')

@php
    $infosComptable = is_array($comptable ?? null) ? $comptable : null;
@endphp

@section('menu')
    <div id="menuGauche">
        <div id="infosUtil"></div>
        <ul id="menuList">
            <li>
                <strong>
                    Bonjour {{ $infosComptable['nom'] ?? 'Comptable' }}
                    {{ $infosComptable['prenom'] ?? '' }}
                </strong>
            </li>
            <p>Vous êtes connecté en tant que comptable</p>
            <li class="smenu">
                <a href="{{ route('chemin_suiviPaiement') }}" title="Suivre mes paiements fiches de frais">
                    Suivre le paiement fiches de frais
                </a>
            </li>
            <li class="smenu">
                <a href="{{ route('chemin_selectionMoisEdition') }}" title="Édition des fiches à mettre en paiement">
                    Édition des fiches à mettre en paiement
                </a>
            </li>
            <li class="smenu">
                <a href="{{ route('chemin_deconnexion') }}" title="Se déconnecter">Déconnexion</a>
            </li>
        </ul>
    </div>
@endsection