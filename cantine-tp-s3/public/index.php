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
