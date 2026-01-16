<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
        /*-------------------- Use case connexion---------------------------*/
Route::get('/',[
        'as' => 'chemin_connexion',
        'uses' => 'connexionController@connecter'
]);

Route::post('/',[
        'as'=>'chemin_valider',
        'uses'=>'connexionController@valider'
]);
Route::get('deconnexion',[
        'as'=>'chemin_deconnexion',
        'uses'=>'connexionController@deconnecter'
]);

         /*-------------------- Use case état des frais---------------------------*/
Route::get('selectionMois',[
        'as'=>'chemin_selectionMois',
        'uses'=>'etatFraisController@selectionnerMois'
]);

Route::post('listeFrais',[
        'as'=>'chemin_listeFrais',
        'uses'=>'etatFraisController@voirFrais'
]);

        /*-------------------- Use case gérer les frais---------------------------*/

Route::get('gererFrais',[
        'as'=>'chemin_gestionFrais',
        'uses'=>'gererFraisController@saisirFrais'
]);

Route::post('sauvegarderFrais',[
        'as'=>'chemin_sauvegardeFrais',
        'uses'=>'gererFraisController@sauvegarderFrais'
]);


Route::get('suivipaiement',[
        'as'=>'chemin_suiviPaiement',
        'uses'=>'gererFraisController@suivipaiement'
]);

// POST pour valider le paiement des fiches sélectionnées (change l'état en RB)
Route::post('validerpaiement', [
    'as' => 'chemin_validerPaiement',
    'uses' => 'gererFraisController@validerPaiement'
]);

// Sélection du mois pour l'édition des paiements
Route::get('selectionMoisEdition', [
    'as' => 'chemin_selectionMoisEdition',
    'uses' => 'gererFraisController@selectionnerMoisEdition'
]);

// Générer/éditer un PDF pour une plage de mois (du mois précédent au mois actuel)
Route::post('editionpaiement', [
    'as' => 'chemin_editionPaiement',
    'uses' => 'gererFraisController@editionPaiements'
]);
