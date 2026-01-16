<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\MyApp\PdoGsb;
use App\MyApp\MyDate;
class gererFraisController extends Controller
{

    function saisirFrais(Request $request){
        if( session('visiteur') != null){
            $visiteur = session('visiteur');
            $idVisiteur = $visiteur['id'];
            $anneeMois = MyDate::getAnneeMoisCourant();
            $mois = $anneeMois['mois'];
            $pdo = new PdoGsb();
            if($pdo->estPremierFraisMois($idVisiteur,$mois)){
                 $pdo->creeNouvellesLignesFrais($idVisiteur,$mois);
            }
            $lesFrais = $pdo->getLesFraisForfait($idVisiteur,$mois);
            $view = view('majFraisForfait')
                    ->with('lesFrais', $lesFrais)
                    ->with('numMois',$anneeMois['numMois'])
                    ->with('erreurs',null)
                    ->with('numAnnee',$anneeMois['numAnnee'])
                    ->with('visiteur',$visiteur)
                    ->with('message',"")
                    ->with ('method',$request->method());
            return $view;
        }
        else{
            return view('connexion')->with('erreurs',null);
        }
    }
    function sauvegarderFrais(Request $request){
        if( session('visiteur')!= null){
            $visiteur = session('visiteur');
            $idVisiteur = $visiteur['id'];
            $anneeMois = MyDate::getAnneeMoisCourant();
            $mois = $anneeMois['mois'];
            $lesFrais = $request['lesFrais'];
            $lesLibFrais = $request['lesLibFrais'];
            $nbNumeric = 0;
            foreach($lesFrais as $unFrais){
                if(is_numeric($unFrais))
                    $nbNumeric++;
            }
            $view = view('majFraisForfait')->with('lesFrais', $lesFrais)
                    ->with('numMois',$anneeMois['numMois'])
                    ->with('numAnnee',$anneeMois['numAnnee'])
                    ->with('visiteur',$visiteur)
                    ->with('lesLibFrais',$lesLibFrais)
                    ->with ('method',$request->method());
            if($nbNumeric == 4){
                $message = "Votre fiche a été mise à jour";
                $erreurs = null;
                $pdo = new PdoGsb();
                $pdo->majFraisForfait($idVisiteur,$mois,$lesFrais);
        	}
		    else{
                $erreurs[] ="Les valeurs des frais doivent être numériques";
                $message = '';
            }
            return $view->with('erreurs',$erreurs)
                        ->with('message',$message);
        }
        else{
            return view('connexion')->with('erreurs',null);
        }
    }
    /**
     * Affiche les fiches validées (état 'VA') pour sélection par le comptable
     */
    public function suivipaiement(Request $request)
    {
        // Vérifier que l'utilisateur est un comptable
        if (session('comptable') == null) {
            return redirect()->route('chemin_connexion');
        }
        
        $pdo = new PdoGsb();
        $lesFiches = $pdo->getLesFichesValider();
        $comptable = session('comptable');
        return view('suivipaiement')
            ->with('lesFiches', $lesFiches)
            ->with('comptable', $comptable)
            ->with('message', session('message') ?? null);
    }

    /**
     * Traite la validation des paiements : change l'état en 'RB' et met dateModif = NOW()
     */
    public function validerPaiement(Request $request)
    {
        // Vérifier que l'utilisateur est un comptable
        if (session('comptable') == null) {
            return redirect()->route('chemin_connexion');
        }
        
        $fichesSelectionnees = $request->input('fiches', []);
        $fiches = [];
        foreach ($fichesSelectionnees as $val) {
            if (strpos($val, '|') !== false) {
                list($idVisiteur, $mois) = explode('|', $val);
                $fiches[] = ['idVisiteur' => $idVisiteur, 'mois' => $mois];
            }
        }

        if (!empty($fiches)) {
            $pdo = new PdoGsb();
            $pdo->rembourserFiches($fiches);
            return redirect()->route('chemin_suiviPaiement')->with('message', 'Les fiches sélectionnées ont été remboursées.');
        }

        return redirect()->route('chemin_suiviPaiement')->with('message', 'Aucune fiche sélectionnée.');
    }

    /**
     * Affiche la page de sélection du mois pour l'édition des paiements
     */
    public function selectionnerMoisEdition()
    {
        // Vérifier que l'utilisateur est un comptable
        if (session('comptable') == null) {
            return redirect()->route('chemin_connexion');
        }
        
        $comptable = session('comptable');
        $anneeMois = MyDate::getAnneeMoisCourant();
        $anneeCourante = (int)$anneeMois['numAnnee'];
        $moisCourant = (int)$anneeMois['numMois'];

        $pdo = new PdoGsb();
        $moisBruts = $pdo->getMoisDisponiblesToutesFiches();
        $visiteurs = $pdo->getTousLesVisiteurs();

        $moisDisponibles = [];
        $anneesDisponibles = [];
        foreach ($moisBruts as $mois) {
            $annee = (int) MyDate::extraireAnnee($mois);
            $moisNum = (int) MyDate::extraireMois($mois);
            if (!in_array($moisNum, $moisDisponibles, true)) {
                $moisDisponibles[] = $moisNum;
            }
            if (!in_array($annee, $anneesDisponibles, true)) {
                $anneesDisponibles[] = $annee;
            }
        }
        sort($moisDisponibles);
        rsort($anneesDisponibles);

        // garantir la présence du mois/année courant si base vide
        if (empty($moisDisponibles)) {
            $moisDisponibles[] = (int)$moisCourant;
        }
        if (empty($anneesDisponibles)) {
            $anneesDisponibles[] = (int)$anneeCourante;
        }
        
        return view('selectionMoisEdition')
            ->with('comptable', $comptable)
            ->with('visiteurs', $visiteurs)
            ->with('moisDisponibles', $moisDisponibles)
            ->with('anneesDisponibles', $anneesDisponibles)
            ->with('moisCourant', str_pad($moisCourant, 2, '0', STR_PAD_LEFT))
            ->with('anneeCourante', $anneeCourante);
    }

    /**
     * Edition PDF : génère/retourne un PDF pour les fiches du mois précédent au mois actuel
     * avec état 'VA' (mise en paiement)
     */
    public function editionPaiements(Request $request)
    {
        // Vérifier que l'utilisateur est un comptable
        if (session('comptable') == null) {
            return redirect()->route('chemin_connexion');
        }
        
        $idVisiteur = $request->input('visiteur');
        $moisChoisi = $request->input('mois');
        $anneeChoisie = $request->input('annee');
        if (!$moisChoisi || !$anneeChoisie) {
            $anneeMois = MyDate::getAnneeMoisCourant();
            $moisChoisi = $anneeMois['numMois'];
            $anneeChoisie = $anneeMois['numAnnee'];
        }
        $moisNormalise = str_pad($moisChoisi, 2, '0', STR_PAD_LEFT);
        $moisComplet = $anneeChoisie . $moisNormalise;
        $moisFormate = $moisNormalise . '/' . $anneeChoisie;

        $pdo = new PdoGsb();
        $visiteurInfos = $pdo->getVisiteurParId($idVisiteur);
        if ($visiteurInfos === null) {
            return redirect()
                ->route('chemin_selectionMoisEdition')
                ->withErrors(['visiteur' => 'Veuillez choisir un visiteur valide.'])
                ->withInput($request->all());
        }

        $montants = $pdo->getMontantsMiseEnPaiementPourVisiteur($idVisiteur, $moisComplet);
        
        // Générer le PDF si la bibliothèque est disponible, sinon afficher la vue HTML
        try {
            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdfEditionPaiement', [
                    'montants' => $montants, 
                    'mois' => $moisComplet,
                    'moisFormate' => $moisFormate,
                    'visiteurSelectionne' => $visiteurInfos
                ]);
                $filename = "edition_paiement_{$moisComplet}.pdf";
                return $pdf->download($filename);
            } elseif (class_exists(\PDF::class)) {
                $pdf = \PDF::loadView('pdfEditionPaiement', [
                    'montants' => $montants, 
                    'mois' => $moisComplet,
                    'moisFormate' => $moisFormate,
                    'visiteurSelectionne' => $visiteurInfos
                ]);
                $filename = "edition_paiement_{$moisComplet}.pdf";
                return $pdf->download($filename);
            }
        } catch (\Exception $e) {
            // Si erreur de génération PDF, continuer avec la vue HTML
        }

        // Si pas de PDF, retourner la vue HTML (imprimable)
        return view('pdfEditionPaiement')
            ->with('montants', $montants)
            ->with('mois', $moisComplet)
            ->with('moisFormate', $moisFormate)
            ->with('visiteurSelectionne', $visiteurInfos);
    }
}
















