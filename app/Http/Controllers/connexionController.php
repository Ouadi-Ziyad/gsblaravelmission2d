<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\MyApp\PdoGsb;

class connexionController extends Controller
{
    function connecter(){
        
        return view('connexion')->with('erreurs',null);
    } 
    function valider(Request $request){
        $login = $request['login'];
        $mdp = $request['mdp'];
        $pdo = new PdoGsb();
        $visiteur = $pdo->getInfosVisiteur($login,$mdp);
        $comptable = $pdo->getInfosComptable($login,$mdp);
        if(is_array($comptable)){
            session(['comptable' => $comptable]);
            return view('sommaireComptable')->with('comptable',session('comptable'));
        }
        if(!is_array($visiteur)){
            $erreurs[] = "Login ou mot de passe incorrect(s)";
            return view('connexion')->with('erreurs',$erreurs);
        }
        else{
            session(['visiteur' => $visiteur]);
            return view('sommaire')->with('visiteur',session('visiteur'));
        }
    }
    
    function deconnecter(){
        session(['visiteur' => null]);
        session(['comptable' => null]);
        return redirect()->route('chemin_connexion');
    }
} 