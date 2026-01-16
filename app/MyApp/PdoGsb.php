<?php
namespace App\MyApp;
use PDO;
use Illuminate\Support\Facades\Config;
class PdoGsb{
        private static $serveur;
        private static $bdd;
        private static $user;
        private static $mdp;
        private  $monPdo;
	
/**
 * crée l'instance de PDO qui sera sollicitée
 * pour toutes les méthodes de la classe
 */				
	public function __construct(){
        
        self::$serveur='mysql:host=' . Config::get('database.connections.mysql.host');
        self::$bdd='dbname=' . Config::get('database.connections.mysql.database');
        self::$user=Config::get('database.connections.mysql.username') ;
        self::$mdp=Config::get('database.connections.mysql.password');	  
        $this->monPdo = new PDO(self::$serveur.';'.self::$bdd, self::$user, self::$mdp); 
  		$this->monPdo->query("SET CHARACTER SET utf8");
	}
	public function _destruct(){
		$this->monPdo =null;
	}
	

/**
 * Retourne les informations d'un visiteur
 
 * @param $login 
 * @param $mdp
 * @return l'id, le nom et le prénom sous la forme d'un tableau associatif 
*/
	public function getInfosVisiteur($login, $mdp){
		$req = "select visiteur.id as id, visiteur.nom as nom, visiteur.prenom as prenom from visiteur 
        where visiteur.login='" . $login . "' and visiteur.mdp='" . $mdp ."'";
    	$rs = $this->monPdo->query($req);
		$ligne = $rs->fetch();
		return $ligne;
	}



/**
 * Retourne sous forme d'un tableau associatif toutes les lignes de frais au forfait
 * concernées par les deux arguments
 
 * @param $idVisiteur 
 * @param $mois sous la forme aaaamm
 * @return l'id, le libelle et la quantité sous la forme d'un tableau associatif 
*/
	public function getLesFraisForfait($idVisiteur, $mois){
		$req = "select fraisforfait.id as idfrais, fraisforfait.libelle as libelle, 
		lignefraisforfait.quantite as quantite from lignefraisforfait inner join fraisforfait 
		on fraisforfait.id = lignefraisforfait.idfraisforfait
		where lignefraisforfait.idvisiteur ='$idVisiteur' and lignefraisforfait.mois='$mois' 
		order by lignefraisforfait.idfraisforfait";	
		$res = $this->monPdo->query($req);
		$lesLignes = $res->fetchAll();
		return $lesLignes; 
	}
/**
 * Retourne tous les id de la table FraisForfait
 
 * @return un tableau associatif 
*/
	public function getLesIdFrais(){
		$req = "select fraisforfait.id as idfrais from fraisforfait order by fraisforfait.id";
		$res = $this->monPdo->query($req);
		$lesLignes = $res->fetchAll();
		return $lesLignes;
	}
/**
 * Met à jour la table ligneFraisForfait
 
 * Met à jour la table ligneFraisForfait pour un visiteur et
 * un mois donné en enregistrant les nouveaux montants
 
 * @param $idVisiteur 
 * @param $mois sous la forme aaaamm
 * @param $lesFrais tableau associatif de clé idFrais et de valeur la quantité pour ce frais
 * @return un tableau associatif 
*/
	public function majFraisForfait($idVisiteur, $mois, $lesFrais){
		$lesCles = array_keys($lesFrais);
		foreach($lesCles as $unIdFrais){
			$qte = $lesFrais[$unIdFrais];
			$req = "update lignefraisforfait set lignefraisforfait.quantite = $qte
			where lignefraisforfait.idvisiteur = '$idVisiteur' and lignefraisforfait.mois = '$mois'
			and lignefraisforfait.idfraisforfait = '$unIdFrais'";
			$this->monPdo->exec($req);
		}
		
	}

/**
 * Teste si un visiteur possède une fiche de frais pour le mois passé en argument
 
 * @param $idVisiteur 
 * @param $mois sous la forme aaaamm
 * @return vrai ou faux 
*/	
	public function estPremierFraisMois($idVisiteur,$mois)
	{
		$ok = false;
		$req = "select count(*) as nblignesfrais from fichefrais 
		where fichefrais.mois = '$mois' and fichefrais.idvisiteur = '$idVisiteur'";
		$res = $this->monPdo->query($req);
		$laLigne = $res->fetch();
		if($laLigne['nblignesfrais'] == 0){
			$ok = true;
		}
		return $ok;
	}
/**
 * Retourne le dernier mois en cours d'un visiteur
 
 * @param $idVisiteur 
 * @return le mois sous la forme aaaamm
*/	
	public function dernierMoisSaisi($idVisiteur){
		$req = "select max(mois) as dernierMois from fichefrais where fichefrais.idvisiteur = '$idVisiteur'";
		$res = $this->monPdo->query($req);
		$laLigne = $res->fetch();
		$dernierMois = $laLigne['dernierMois'];
		return $dernierMois;
	}
	
/**
 * Crée une nouvelle fiche de frais et les lignes de frais au forfait pour un visiteur et un mois donnés
 
 * récupère le dernier mois en cours de traitement, met à 'CL' son champs idEtat, crée une nouvelle fiche de frais
 * avec un idEtat à 'CR' et crée les lignes de frais forfait de quantités nulles 
 * @param $idVisiteur 
 * @param $mois sous la forme aaaamm
*/
	public function creeNouvellesLignesFrais($idVisiteur,$mois){
		$dernierMois = $this->dernierMoisSaisi($idVisiteur);
		$laDerniereFiche = $this->getLesInfosFicheFrais($idVisiteur,$dernierMois);
		if($laDerniereFiche['idEtat']=='CR'){
				$this->majEtatFicheFrais($idVisiteur, $dernierMois,'CL');
				
		}
		$req = "insert into fichefrais(idvisiteur,mois,nbJustificatifs,montantValide,dateModif,idEtat) 
		values('$idVisiteur','$mois',0,0,now(),'CR')";
		$this->monPdo->exec($req);
		$lesIdFrais = $this->getLesIdFrais();
		foreach($lesIdFrais as $uneLigneIdFrais){
			$unIdFrais = $uneLigneIdFrais['idfrais'];
			$req = "insert into lignefraisforfait(idvisiteur,mois,idFraisForfait,quantite) 
			values('$idVisiteur','$mois','$unIdFrais',0)";
			$this->monPdo->exec($req);
		 }
	}


/**
 * Retourne les mois pour lesquel un visiteur a une fiche de frais
 
 * @param $idVisiteur 
 * @return un tableau associatif de clé un mois -aaaamm- et de valeurs l'année et le mois correspondant 
*/
	public function getLesMoisDisponibles($idVisiteur){
		$req = "select fichefrais.mois as mois from  fichefrais where fichefrais.idvisiteur ='$idVisiteur' 
		order by fichefrais.mois desc ";
		$res = $this->monPdo->query($req);
		$lesMois =array();
		$laLigne = $res->fetch();
		while($laLigne != null)	{
			$mois = $laLigne['mois'];
			$numAnnee =substr( $mois,0,4);
			$numMois =substr( $mois,4,2);
			$lesMois["$mois"]=array(
		     "mois"=>"$mois",
		    "numAnnee"  => "$numAnnee",
			"numMois"  => "$numMois"
             );
			$laLigne = $res->fetch(); 		
		}
		return $lesMois;
	}

    /**
     * Retourne l'ensemble des visiteurs (id, nom, prenom)
     *
     * @return array
     */
    public function getTousLesVisiteurs()
    {
        $sql = "SELECT id, nom, prenom FROM visiteur ORDER BY nom, prenom";
        $stmt = $this->monPdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne l'identité d'un visiteur par son id ou null
     */
    public function getVisiteurParId($idVisiteur)
    {
        $sql = "SELECT id, nom, prenom FROM visiteur WHERE id = :id LIMIT 1";
        $stmt = $this->monPdo->prepare($sql);
        $stmt->execute([':id' => $idVisiteur]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }
/**
 * Retourne les informations d'une fiche de frais d'un visiteur pour un mois donné
 
 * @param $idVisiteur 
 * @param $mois sous la forme aaaamm
 * @return un tableau avec des champs de jointure entre une fiche de frais et la ligne d'état 
*/	
	public function getLesInfosFicheFrais($idVisiteur,$mois){
		$req = "select fichefrais.idEtat as idEtat, fichefrais.dateModif as dateModif, fichefrais.nbJustificatifs as nbJustificatifs, 
			fichefrais.montantValide as montantValide, etat.libelle as libEtat from  fichefrais inner join etat on fichefrais.idEtat = etat.id 
			where fichefrais.idvisiteur ='$idVisiteur' and fichefrais.mois = '$mois'";
		$res = $this->monPdo->query($req);
		$laLigne = $res->fetch();
		return $laLigne;
	}
/**
 * Modifie l'état et la date de modification d'une fiche de frais
 
 * Modifie le champ idEtat et met la date de modif à aujourd'hui
 * @param $idVisiteur 
 * @param $mois sous la forme aaaamm
 */
 
	public function majEtatFicheFrais($idVisiteur,$mois,$etat){
		$req = "update ficheFrais set idEtat = '$etat', dateModif = now() 
		where fichefrais.idvisiteur ='$idVisiteur' and fichefrais.mois = '$mois'";
		$this->monPdo->exec($req);
	}

    /**
     * Retourne les infos d'un comptable (id, nom, prenom) ou false
     */
    public function getInfosComptable($login, $mdp)
    {
        $req = "SELECT id, nom, prenom FROM comptable WHERE login = :login AND mdp = :mdp";
        $stmt = $this->monPdo->prepare($req);
        $stmt->execute([':login' => $login, ':mdp' => $mdp]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res : false;
    }

    /**
     * Retourne les fiches en état 'VA' (validées)
     */
    public function getLesFichesValider()
    {
        $req = "SELECT fichefrais.idVisiteur as idVisiteur, fichefrais.mois as mois, fichefrais.montantValide as montantValide,
                fichefrais.dateModif as dateModif, visiteur.nom as nom, visiteur.prenom as prenom, etat.libelle as libEtat
                FROM fichefrais
                INNER JOIN visiteur ON fichefrais.idVisiteur = visiteur.id
                INNER JOIN etat ON fichefrais.idEtat = etat.id
                WHERE fichefrais.idEtat = 'VA'
                ORDER BY fichefrais.mois DESC";
        $stmt = $this->monPdo->query($req);
        $lesFiches = [];
        while ($laLigne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $lesFiches[] = $laLigne;
        }
        return $lesFiches;
    }

    /**
     * Met à jour les fiches transmises en paramètre : idEtat='RB' et dateModif = NOW()
     * $fiches = [ ['idVisiteur'=>..., 'mois'=>...], ... ]
     */
    public function rembourserFiches($fiches)
    {
        $req = $this->monPdo->prepare("UPDATE fichefrais SET idEtat = 'RB', dateModif = NOW() WHERE idVisiteur = :idVisiteur AND mois = :mois");
        foreach ($fiches as $fiche) {
            $req->execute([':idVisiteur' => $fiche['idVisiteur'], ':mois' => $fiche['mois']]);
        }
    }

    /**
     * Retourne pour un mois donné le montant total à mettre en paiement par visiteur
     * Ne prend que les fiches en état 'VA' (Validée et mise en paiement)
     */
    public function getMontantsMiseEnPaiementPourMois($mois)
    {
        $sql = "SELECT f.idVisiteur as idVisiteur, v.nom as nom, v.prenom as prenom, SUM(f.montantValide) as total
                FROM fichefrais f
                INNER JOIN visiteur v ON f.idVisiteur = v.id
                WHERE f.mois = :mois AND f.idEtat = 'VA'
                GROUP BY f.idVisiteur, v.nom, v.prenom
                ORDER BY v.nom, v.prenom";
        $stmt = $this->monPdo->prepare($sql);
        $stmt->execute([':mois' => $mois]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne les fiches en état 'VA' (mise en paiement) pour une plage de mois
     * Du mois précédent au mois actuel
     */
    public function getFichesMiseEnPaiementParPlage($moisDebut, $moisFin)
    {
        $sql = "SELECT f.idVisiteur as idVisiteur, f.mois as mois, v.nom as nom, v.prenom as prenom, 
                f.montantValide as montantValide, f.dateModif as dateModif
                FROM fichefrais f
                INNER JOIN visiteur v ON f.idVisiteur = v.id
                WHERE f.idEtat = 'VA' AND f.mois >= :moisDebut AND f.mois <= :moisFin
                ORDER BY f.mois DESC, v.nom, v.prenom";
        $stmt = $this->monPdo->prepare($sql);
        $stmt->execute([':moisDebut' => $moisDebut, ':moisFin' => $moisFin]);
        $lesFiches = [];
        while ($laLigne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $lesFiches[] = $laLigne;
        }
        return $lesFiches;
    }

    /**
     * Retourne les montants totaux par visiteur pour les fiches en état 'VA' 
     * dans une plage de mois (du mois précédent au mois actuel)
     */
    public function getMontantsMiseEnPaiementParPlage($moisDebut, $moisFin)
    {
        $sql = "SELECT f.idVisiteur as idVisiteur, v.nom as nom, v.prenom as prenom, 
                SUM(f.montantValide) as total
                FROM fichefrais f
                INNER JOIN visiteur v ON f.idVisiteur = v.id
                WHERE f.idEtat = 'VA' AND f.mois >= :moisDebut AND f.mois <= :moisFin
                GROUP BY f.idVisiteur, v.nom, v.prenom
                ORDER BY v.nom, v.prenom";
        $stmt = $this->monPdo->prepare($sql);
        $stmt->execute([':moisDebut' => $moisDebut, ':moisFin' => $moisFin]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne tous les mois présents dans les fiches de frais (pour tout visiteur)
     * triés du plus récent au plus ancien.
     *
     * @return array tableau de chaînes aaaamm
     */
    public function getMoisDisponiblesToutesFiches()
    {
        $sql = "SELECT DISTINCT mois FROM fichefrais ORDER BY mois DESC";
        $stmt = $this->monPdo->query($sql);
        $mois = [];
        while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($ligne['mois'])) {
                $mois[] = $ligne['mois'];
            }
        }
        return $mois;
    }

    /**
     * Retourne le montant validé pour un visiteur donné et un mois
     */
    public function getMontantsMiseEnPaiementPourVisiteur($idVisiteur, $mois)
    {
        $sql = "SELECT f.idVisiteur as idVisiteur, v.nom as nom, v.prenom as prenom,
                SUM(f.montantValide) as total
                FROM fichefrais f
                INNER JOIN visiteur v ON f.idVisiteur = v.id
                WHERE f.idVisiteur = :idVisiteur
                AND f.mois = :mois
                AND f.idEtat = 'VA'
                GROUP BY f.idVisiteur, v.nom, v.prenom";
        $stmt = $this->monPdo->prepare($sql);
        $stmt->execute([':idVisiteur' => $idVisiteur, ':mois' => $mois]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
