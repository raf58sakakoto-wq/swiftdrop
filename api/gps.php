<?php
/**
 * SwiftDrop — API GPS
 *
 * POST : le livreur envoie sa position
 *   Body JSON : { lat, lng }
 *   Auth : session PHP active, role=livreur
 *
 * GET  : le client lit la position du livreur pour une commande
 *   ?cmd_id=X
 *   Auth : session PHP active, client de la commande
 */
if(session_status()===PHP_SESSION_NONE) session_start();
require_once '../includes/db.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store');

// Doit être connecté
if(empty($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Non authentifié']);
    exit;
}

$u  = $_SESSION['user'];
$db = getDB();

// ── POST : livreur envoie sa position ────────────────────
if($_SERVER['REQUEST_METHOD']==='POST'){

    if($u['role'] !== 'livreur'){
        http_response_code(403);
        echo json_encode(['ok'=>false,'error'=>'Réservé aux livreurs']);
        exit;
    }

    $body = json_decode(file_get_contents('php://input'), true);
    $lat  = isset($body['lat'])  ? (float)$body['lat']  : null;
    $lng  = isset($body['lng'])  ? (float)$body['lng']  : null;

    if($lat===null || $lng===null || $lat<-90||$lat>90||$lng<-180||$lng>180){
        http_response_code(400);
        echo json_encode(['ok'=>false,'error'=>'Coordonnées invalides']);
        exit;
    }

    $now = date('Y-m-d H:i:s');
    $s = $db->prepare(
        "UPDATE livreurs SET gps_lat=?, gps_lng=?, gps_updated_at=?
         WHERE user_id=?"
    );
    $s->bind_param('ddsi', $lat, $lng, $now, $u['id']);
    $s->execute();
    $s->close();

    echo json_encode(['ok'=>true,'lat'=>$lat,'lng'=>$lng,'at'=>$now]);
    exit;
}

// ── GET : client lit la position du livreur ──────────────
if($_SERVER['REQUEST_METHOD']==='GET'){

    $cmd_id = (int)($_GET['cmd_id'] ?? 0);
    if(!$cmd_id){
        http_response_code(400);
        echo json_encode(['ok'=>false,'error'=>'cmd_id requis']);
        exit;
    }

    // Vérifier que le client est bien lié à cette commande
    if($u['role']==='client'){
        $cmd = $db->query(
            "SELECT c.livreur_id, c.statut,
                    l.gps_lat, l.gps_lng, l.gps_updated_at,
                    u.nom as livreur_nom
             FROM commandes c
             LEFT JOIN livreurs l ON l.user_id=c.livreur_id
             LEFT JOIN users u ON u.id=c.livreur_id
             WHERE c.id=$cmd_id AND c.client_id={$u['id']}
             LIMIT 1"
        )->fetch_assoc();
    } elseif($u['role']==='admin'){
        $cmd = $db->query(
            "SELECT c.livreur_id, c.statut,
                    l.gps_lat, l.gps_lng, l.gps_updated_at,
                    u.nom as livreur_nom
             FROM commandes c
             LEFT JOIN livreurs l ON l.user_id=c.livreur_id
             LEFT JOIN users u ON u.id=c.livreur_id
             WHERE c.id=$cmd_id
             LIMIT 1"
        )->fetch_assoc();
    } else {
        http_response_code(403);
        echo json_encode(['ok'=>false,'error'=>'Accès refusé']);
        exit;
    }

    if(!$cmd){
        http_response_code(404);
        echo json_encode(['ok'=>false,'error'=>'Commande introuvable']);
        exit;
    }

    // Pas encore de livreur assigné
    if(!$cmd['livreur_id']){
        echo json_encode(['ok'=>true,'gps'=>false,'reason'=>'Aucun livreur assigné']);
        exit;
    }

    // Pas encore de position GPS
    if(!$cmd['gps_lat']){
        echo json_encode([
            'ok'          => true,
            'gps'         => false,
            'reason'      => 'Position GPS non encore partagée',
            'livreur_nom' => $cmd['livreur_nom'],
            'statut'      => $cmd['statut'],
        ]);
        exit;
    }

    // Calculer le délai depuis la dernière mise à jour
    $sec_ago = $cmd['gps_updated_at']
        ? (time() - strtotime($cmd['gps_updated_at']))
        : null;

    echo json_encode([
        'ok'          => true,
        'gps'         => true,
        'lat'         => (float)$cmd['gps_lat'],
        'lng'         => (float)$cmd['gps_lng'],
        'updated_at'  => $cmd['gps_updated_at'],
        'sec_ago'     => $sec_ago,
        'livreur_nom' => $cmd['livreur_nom'],
        'statut'      => $cmd['statut'],
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok'=>false,'error'=>'Méthode non autorisée']);