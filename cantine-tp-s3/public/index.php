<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de reservation et liste des reservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiche en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('POST /reserver', function(){
   $pdo = Database::connexion();

    $data = Flight::request()->data->getData();

    $client = $data['client'] ?? null;
    $menu = $data['menu'] ?? null;
    $couverts = $data['couverts'] ?? null;
    $date_debut = $data['date_debut'] ?? null;
    $date_fin = $data['date_fin'] ?? null;
    $date_jour = $data['date_jour'] ?? null;
    
    if(!empty($client) && !empty($couverts) && !empty($menu) && !empty($date_debut) && !empty($date_fin) && !empty($date_jour)) {
        $vraiNomDeb = 0;
        $vraiNomFin = 0;
    
        
        for ($i=0; $i < strlen($client); $i++) { 
            
            if($client[$i] != " ") {
                $vraiNomDeb = $i;
                break;
            }
        }
        for($i= strlen($client) - 1; $i >= 0; $i--) { 
            if($client[$i] != " ") {
                $vraiNomFin = $i;
                break;
            }
        }
        if(($vraiNomFin - $vraiNomDeb) > 40) {
            Flight::render('accueil', [
                'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
                'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
                'message' => "Le nom du client doit contenir au maximum 40 caracteres.",
                'type' => 'erreur',
                'saisie' => [],           // valeurs à remettre dans le formulaire
                'dateJour' => '2026-03-02',
            ]);
            return;
        }

        if((int)$couverts == 0 || (int)$couverts > 50 || strpos($couverts, '.') !== false || strpos($couverts, ',') !== false) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => "Le nombre de couverts doit etre un nombre entier compris entre 1 et 50.",
            'type' => 'erreur',
            'saisie' => [],           // valeurs à remettre dans le formulaire
            'dateJour' => '2026-03-02',
        ]);
        return;
        }
            $date_deb = DateTime::createFromFormat('!Y-m-d', $date_debut);
    $valide_deb = $date_deb !== false && $date_deb->format('Y-m-d') === $date_debut;   // 2026-02-30 : faux
    
    $date_f = DateTime::createFromFormat('!Y-m-d', $date_fin);
    $valide_f = $date_f !== false && $date_f->format('Y-m-d') === $date_fin;   // 2026-02-30 : faux

    $date_j = DateTime::createFromFormat('!Y-m-d', $date_jour);
    $valide_j = $date_j !== false && $date_j->format('Y-m-d') === $date_jour;
    if((!$valide_deb)||(!$valide_f)||(!$valide_j)){
        Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => "Entrez des dates valides",        // texte affiché en haut de page
        'type' => 'error',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
    return;


    }
    $date_j=new DateTime($date_jour); 
    $date_deb = new DateTime($date_debut);
    $date_f = new DateTime($date_fin);

    $ecart = $date_deb->diff($date_f)->format('%r%a');      

    if($ecart>=5){
        Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => "La date ne doit pas exceder 5 jours",        // texte affiché en haut de page
        'type' => 'error',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
    return;
    }
    $ecart = $date_deb->diff($date_j)->format('%r%a');      

    if($ecart>2){
        Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => "La date ne doit pas exceder 2 jours de la date du jour",        // texte affiché en haut de page
        'type' => 'error',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
    return;
    }
    for($i=$date_deb;$i<$date_f;$i->modify('+1 day')){
        $jour=$i->format('Y-m-d');
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(couverts), 0) as couverts FROM reservations WHERE date_debut <= :code AND date_fin >= :codee AND statut=:ato');
        $stmt->execute([':code' => $jour,':codee'=>$jour,':ato'=>'confirmee']);
        $exist = (int) $stmt->fetchColumn();
        if($exist>120){
             Flight::render('accueil', [
                    'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
                    'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
                    'message' => "Plus d'ajout de couvert disponible pour une date ".$jour ,        // texte affiché en haut de page
                    'type' => 'error',       // 'succes' ou 'erreur'
                    'saisie' => [],           // valeurs à remettre dans le formulaire
                    'dateJour' => '2026-03-02',
    ]); 
    return;
        }
        else{
            if($exist+$couverts>120){
                Flight::render('accueil', [
                    'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
                    'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
                    'message' => "Vous ne pouvez pas mettre des couverts plus de".(120-$exist)." durant ces jours selectionnees",        // texte affiché en haut de page
                    'type' => 'error',       // 'succes' ou 'erreur'
                    'saisie' => [],           // valeurs à remettre dans le formulaire
                    'dateJour' => '2026-03-02',
    ]);           
        return;
 }}
        
    }
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiche en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);


        $stmt = $pdo->prepare('INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, date_jour) VALUES (:client, :menu, :couverts, :date_debut, :date_fin, :date_jour)');
        $stmt->execute([
            ':client' => $client,
            ':menu' => $menu,
            ':couverts' => $couverts,
            ':date_debut' => $date_debut,
            ':date_fin' => $date_fin,
            ':date_jour' => $date_jour
        ]);
    
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => null,        // texte affiche en haut de page
            'type' => 'succes',       // 'succes' ou 'erreur'
            'saisie' => [],           // valeurs à remettre dans le formulaire
            'dateJour' => '2026-03-02',
        ]);
    
    }else{
        
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => "Chaque saisie est obligatoire.",
            'type' => 'erreur',
            'saisie' => [],           // valeurs à remettre dans le formulaire
            'dateJour' => '2026-03-02',
        ]);
        return;
    }

    });


Flight::start();
