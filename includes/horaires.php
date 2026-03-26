<?php
/**
 * SwiftDrop — Gestion des horaires de service
 *
 * Plages de service : 06h00 – 22h00
 * Hors plage       : livraison de nuit → supplément +500 F CFA
 */

define('HEURE_OUVERTURE',  6);   // 6h00
define('HEURE_FERMETURE', 22);   // 22h00
define('SUPPLEMENT_NUIT', 1000);  // F CFA

/**
 * Retourne true si l'heure actuelle est dans la plage de service
 */
function estHeureService(): bool {
    $h = (int)date('G');
    return $h >= HEURE_OUVERTURE && $h < HEURE_FERMETURE;
}

/**
 * Retourne true si c'est une livraison de nuit (hors plage)
 */
function estNuit(): bool {
    return !estHeureService();
}

/**
 * Calcule le montant total avec supplément nuit si applicable
 */
function calculerMontant(float $montant_base): array {
    $nuit      = estNuit();
    $suppl     = $nuit ? SUPPLEMENT_NUIT : 0;
    $total     = $montant_base + $suppl;
    $commission = round($total * 0.20, 2);
    $gain_livreur = $total - $commission;

    return [
        'montant_base'   => $montant_base,
        'heure_nuit'     => $nuit ? 1 : 0,
        'supplement_nuit'=> $suppl,
        'total'          => $total,
        'commission'     => $commission,
        'gain_livreur'   => $gain_livreur,
    ];
}

/**
 * Message d'information sur les horaires
 */
function infoHoraires(): string {
    $h     = (int)date('G');
    $mn    = date('i');
    $nuit  = estNuit();

    if($nuit){
        if($h < HEURE_OUVERTURE){
            $reste = (HEURE_OUVERTURE - $h) * 60 - (int)$mn;
            return "Service de nuit actif · Supplément +".SUPPLEMENT_NUIT." F CFA · Tarif normal dans {$reste} min (6h00)";
        } else {
            $reste = (24 - $h + HEURE_OUVERTURE) * 60 - (int)$mn;
            $hres  = floor($reste/60);
            $mns   = $reste % 60;
            return "Service de nuit actif · Supplément +".SUPPLEMENT_NUIT." F CFA · Tarif normal dans {$hres}h{$mns}min (6h00)";
        }
    } else {
        $reste = (HEURE_FERMETURE - $h) * 60 - (int)$mn;
        $hres  = floor($reste/60);
        $mns   = $reste % 60;
        return "Service actif · Tarif normal · Supplément nuit (+".SUPPLEMENT_NUIT." F) dans {$hres}h{$mns}min (22h00)";
    }
}