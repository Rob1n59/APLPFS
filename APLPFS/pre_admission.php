RamuRemu
ramuremu
Invisible

RamuRemu [MHL],  — Hier à 13:47
FICHE N°6 — Conception et gestion de la base de données
Organisation support : Lycée Ensemble Saint-Luc — AP
Intitulé : Conception, modélisation et gestion de la base de données de l'application clinique
Période : 08/09/2025 → 03/04/2026 — Lieu : Au lycée
Modalité : Seul(e)
Compétences travaillées :

✅ Gérer les données
✅ Concevoir et développer une solution applicative
secretaire medecin admin, trello(inviter le prof : mcfly59400@hotmail.fr), github, screen des differents ecran pour aller jusqu'à la fiche de situation, si vpn(faut expliquer), schema de bdd, bien avoir les mdp des rôles dans la fiche 
RamuRemu
 a épinglé un message dans ce salon. Voir tous les messages épinglés. — Hier à 13:50
Rob1n [ɢᴀ㎜ᴀ],  — Hier à 13:51
Type de fichier joint : acrobat
mission10-SLAM.pdf
317.09 KB
RamuRemu [MHL],  — Hier à 14:03
https://docs.google.com/document/d/1N0Xkm8kP51goTjwFFT0w-FuFBnjVHBGL4toHnPU_rjE/edit?usp=sharing
RamuRemu [MHL],  — Hier à 14:27
https://trello.com/b/N9GpnZUo/ap-sio2-groupe
Trello
Organize anything, together. Trello is a collaboration tool that organizes your projects into boards. In one glance, know what's being worked on, who's working on what, and where something is in a process.
RamuRemu [MHL],  — Hier à 14:57
Type de fichier joint : archive
ap_final.zip
76.84 KB
Modifie le style de la pre-admission pour qu'il soit en accord avec le reste du site, de même pour le medecin il faut lui enlèver les émojis ca fait trop ia🏥📅📭 comme cest trois la 
Rob1n [ɢᴀ㎜ᴀ],  — Hier à 15:44
Type de fichier joint : archive
ap_final.zip
76.22 KB
RamuRemu [MHL],  — Hier à 16:40
pré admission, faut pas que la date de naissance puissent être dans le futur. 
il faut que quand on dit oui a une chambre particuliere, il faut choisir parmis une des chambres libre a cette date.
numéro d'adhérent de l'assurance.
lors de la pre admission, quand je dois envoyer ma carte d'identité, carte vitale, carte mutuelle, livret de famille ca me met "Une erreur est survenue lors de l'enregistrement. Veuillez réessayer.".
dans la page rendez-vous, ça marque : "Gestion des Pré-admissions" et "+ Nouvelle Pré-admission" règle pour que ça soit bien rendez-vous
Type de fichier joint : archive
TROUDUC.zip
83.81 KB
Rob1n [ɢᴀ㎜ᴀ],  — Hier à 16:56
je vais avoir besoin de toi pour rédiger une "fiche de situation" pour mon épreuve E6 de mon BTS SIO option SLAM, cette fiche porte sur le sujet de mon AP fait en cours lors de ma deuxième année de BTS. sais tu lire ce PDF pour avoir tout le contexte ?
Rob1n [ɢᴀ㎜ᴀ],  — 09:10
logo aplpfs
sur site
Image
RamuRemu [MHL],  — 09:19
ya moyen tu demande a claude qu'il règle les bugs de la pre admission stp il galère là j'en ai marre
Type de fichier joint : archive
TROUDUC.zip
83.81 KB
-- phpMyAdmin SQL Dump
-- version 5.2.1deb1
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : mar. 31 mars 2026 à 07:19

aplpfs_clinique (3).sql
20 Ko
Rob1n [ɢᴀ㎜ᴀ],  — 09:22
je dis ça exactement ?
Image
ça clc, j'ai plus de token claude
alors qu'il a même pas fini
RamuRemu [MHL],  — 09:29
mdr
bah ff
j'vais tenter autre chose
Rob1n [ɢᴀ㎜ᴀ],  — 09:29
attend je vais réessayer avec un autre compte
Rob1n [ɢᴀ㎜ᴀ],  — 09:36
<?php
// Page publique – aucune session requise
define('BASE_URL', '');
include 'includes/db.php';

// Chargement des médecins depuis la table personnel

pre_admission.php
38 Ko
Voici les 3 bugs corrigés dans pre_admission.php :

Bug 1 — CSS .alert-err : double display conflictuel (lignes ~297-302)
Dans le même bloc CSS, il y avait d'abord display: none; puis display: flex; (le flex écrasait le none), suivi d'une règle dupliquée .alert-err { display: none; } qui re-cachait les boîtes. Ce code était fragile : un simple changement d'ordre aurait rendu toutes les erreurs visibles en permanence. → Nettoyé en une seule règle propre avec display: none par défaut.

Bug 2 — Validation JS étape 2 : adresse, code_postal, ville jamais vérifiés (fonction validateStep)
Ces trois champs sont marqués obligatoires (*) dans le HTML mais validateStep(2) ne les contrôlait pas, permettant de passer à l'étape suivante sans les remplir. → 3 contrôles ajoutés avec leurs messages d'erreur.

Bug 3 — Stepper goStep : retour arrière ne réinitialise pas l'état visuel (fonction goStep)
Quand on revenait en arrière (ex : étape 3 → étape 2), l'étape cible conservait sa classe done (cercle plein), ce qui était visuellement incohérent — une étape active semblait déjà validée. → Ajout d'un flag goingBack qui retire la classe done de l'étape cible lors d'un retour.
RamuRemu [MHL],  — 09:37
envoie tt le texte que claude il t'as dit stp
Rob1n [ɢᴀ㎜ᴀ],  — 09:38
je te l'ai envoyé, c'est le truc au dessus
﻿
Rob1n
rob1n3280
 
 
.　 ✦˚　　 .　　.　　˚　　. ✦　　˚　.　˚　　  　. ✦ 　🪐　　.   　 　　　˚　　　　　*　　 　　　　　.　　.　　　 　　.🌍 　　　˚　　　. 　˚　　.　*　　. 　˚˚　　　. 　˚　　.　*　　. ✦ ˚˚ 　.　 ✦˚
<?php
// Page publique – aucune session requise
define('BASE_URL', '');
include 'includes/db.php';

// Chargement des médecins depuis la table personnel
$medecins = [];
if ($pdo) {
    $medecins = $pdo->query(
        "SELECT id, nom, specialite FROM personnel
          WHERE role_personnel IN ('medecin','chef_service') AND statut='Actif'
          ORDER BY nom ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pré-Admission — APLPFS Clinique</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* ── Variables & base ─────────────────────── */
        body {
            background: var(--light-bg);
        }

        /* ── Header clinique ──────────────────────── */
        .pa-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover) 100%);
            color: #fff;
            padding: 20px 0;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,.15);
        }
        .pa-header-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .pa-header h1 {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: .5px;
        }
        .pa-header p {
            font-size: .85rem;
            color: rgba(255,255,255,.8);
            margin-top: 4px;
        }

        /* ── Conteneur principal ──────────────────── */
        .pa-wrapper {
            max-width: 780px;
            margin: 36px auto 60px;
            padding: 0 16px;
        }

        /* ── Bandeau intro ────────────────────────── */
        .pa-intro {
            background: var(--white);
            border-radius: 12px;
            padding: 22px 28px;
            text-align: center;
            margin-bottom: 28px;
            box-shadow: var(--shadow);
            border-top: 4px solid var(--primary-color);
        }
        .pa-intro-icon {
            width: 48px; height: 48px;
            background: rgba(44,122,123,.1);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 12px;
            color: var(--primary-color);
        }
        .pa-intro p {
            font-size: .93rem;
            color: var(--text-light);
            line-height: 1.6;
        }

        /* ── Stepper ──────────────────────────────── */
        .stepper {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            gap: 0;
            margin-bottom: 28px;
        }
        .step-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }
        .step-item:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 18px;
            left: calc(50% + 18px);
            width: 80px;
            height: 2px;
            background: var(--border-color);
            transition: background .3s;
        }
        .step-item.done::after { background: var(--primary-color); }
        .step-num {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: .85rem;
            background: var(--border-color);
            color: var(--text-light);
            border: 2px solid var(--border-color);
            transition: all .3s;
        }
        .step-item.active .step-num {
            background: var(--primary-color);
            color: var(--white);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(44,122,123,.15);
        }
        .step-item.done .step-num {
            background: var(--primary-color);
            color: var(--white);
            border-color: var(--primary-color);
        }
        .step-label {
            font-size: .68rem;
            font-weight: 600;
            margin-top: 8px;
            color: var(--text-light);
            text-align: center;
            text-transform: uppercase;
            letter-spacing: .5px;
            max-width: 72px;
        }
        .step-item.active .step-label,
        .step-item.done .step-label { color: var(--primary-color); }
        .step-connector { width: 80px; }

        /* ── Card formulaire ──────────────────────── */
        .pa-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        .pa-card-header {
            background: var(--primary-color);
            color: var(--white);
            padding: 16px 28px;
            font-size: 1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .pa-card-header svg {
            opacity: .85;
        }
        .pa-card-body { padding: 28px; }

        /* ── Séparateur de section ────────────────── */
        .section-title {
            font-size: .75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--primary-color);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 6px;
            margin: 24px 0 18px;
        }

        /* ── Groupes de formulaire ────────────────── */
        .form-row { display: flex; gap: 16px; margin-bottom: 18px; }
        .form-row .form-group { flex: 1; margin-bottom: 0; }

        .form-group label {
            font-size: .82rem;
            font-weight: 600;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: .4px;
        }
        .form-group label .req { color: var(--danger-color); margin-left: 2px; }

        .form-group input,
        .form-group select,
        .form-group textarea {
            background: var(--light-bg);
            border: 1.5px solid var(--border-color);
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            background: var(--white);
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(44,122,123,.1);
        }
        .form-group textarea { resize: vertical; min-height: 70px; }
        .form-group input[type="file"] {
            padding: 8px;
            cursor: pointer;
        }

        /* Petits champs */
        .w-sm { flex: 0 0 140px !important; }
        .w-md { flex: 0 0 220px !important; }

        /* ── Footer avec boutons ──────────────────── */
        .pa-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 28px;
            border-top: 1px solid var(--border-color);
            background: var(--light-bg);
            gap: 12px;
        }

        .btn-outline {
            background: var(--white);
            color: var(--text-dark);
            border: 1.5px solid var(--border-color);
            padding: 10px 22px;
            border-radius: 8px;
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all .2s;
        }
        .btn-outline:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        .btn-success-pa {
            background: var(--success-color);
            color: var(--white);
            padding: 10px 28px;
            border-radius: 8px;
            border: none;
            font-size: .9rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all .2s;
        }
        .btn-success-pa:hover {
            background: #38a169;
            transform: translateY(-1px);
        }

        /* ── Steps masqués/visibles ───────────────── */
        .pa-step { display: none; }
        .pa-step.active { display: block; }

        /* ── Message succès ───────────────────────── */
        .pa-success {
            background: var(--white);
            border: 2px solid var(--success-color);
            border-radius: 12px;
            padding: 48px 28px;
            text-align: center;
            display: none;
            box-shadow: var(--shadow);
        }
        .pa-success-icon {
            width: 72px; height: 72px;
            background: #c6f6d5;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
            color: #22543d;
        }
        .pa-success h2 { color: var(--success-color); font-size: 1.5rem; margin-bottom: 10px; }
        .pa-success p  { color: var(--text-light); font-size: .95rem; line-height: 1.6; }

        /* ── Alerte erreur ────────────────────────── */
        .alert-err {
            background: #fed7d7;
            border: 1.5px solid var(--danger-color);
            color: #742a2a;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 18px;
            font-size: .88rem;
            display: none;
            align-items: center;
            gap: 8px;
        }

        /* ── Encart info documents ────────────────── */
        .info-box {
            background: rgba(44,122,123,.06);
            border: 1px solid rgba(44,122,123,.2);
            border-left: 4px solid var(--primary-color);
            border-radius: 8px;
            padding: 16px;
            margin-top: 8px;
        }
        .info-box strong { color: var(--primary-color); font-size: .85rem; }
        .info-box ul { margin: 8px 0 0 18px; font-size: .85rem; color: var(--text-light); line-height: 1.8; }

        /* ── Responsive ───────────────────────────── */
        @media(max-width: 580px) {
            .form-row { flex-direction: column; }
            .step-connector { width: 40px; }
            .step-item:not(:last-child)::after { width: 40px; }
            .pa-card-body { padding: 20px 16px; }
            .pa-footer { padding: 14px 16px; }
        }
    </style>
</head>
<body>

<header class="pa-header">
    <div class="pa-header-inner">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
        </svg>
        <div>
            <h1>APLPFS — Clinique</h1>
            <p>Formulaire de Pré-Admission en ligne</p>
        </div>
    </div>
</header>

<div class="pa-wrapper">

    <!-- Intro -->
    <div class="pa-intro">
        <div class="pa-intro-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
            </svg>
        </div>
        <p>Nous vous remercions de bien vouloir remplir avec attention ce formulaire.<br>
           Il nous permettra de préparer votre admission dans les meilleures conditions.</p>
    </div>

    <!-- Stepper -->
    <div class="stepper" id="stepper">
        <div class="step-item active" id="si-1">
            <div class="step-num">1</div>
            <div class="step-label">Hospitalisation</div>
        </div>
        <div class="step-connector"></div>
        <div class="step-item" id="si-2">
            <div class="step-num">2</div>
            <div class="step-label">Patient</div>
        </div>
        <div class="step-connector"></div>
        <div class="step-item" id="si-3">
            <div class="step-num">3</div>
            <div class="step-label">Couverture Sociale</div>
        </div>
        <div class="step-connector"></div>
        <div class="step-item" id="si-4">
            <div class="step-num">4</div>
            <div class="step-label">Documents</div>
        </div>
    </div>

    <!-- Formulaire principal -->
    <form id="paForm" method="POST" action="actions/save_pre_admission.php" enctype="multipart/form-data">

        <!-- ═══════════════════════════════════════════ -->
        <!-- ÉTAPE 1 — HOSPITALISATION                   -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="pa-step active" id="step-1">
            <div class="pa-card">
                <div class="pa-card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    Étape 1 — Hospitalisation
                </div>
                <div class="pa-card-body">
                    <div id="err-1" class="alert-err"></div>

                    <div class="form-group">
                        <label>Pré-admission pour <span class="req">*</span></label>
                        <select name="type_admission" id="type_admission">
                            <option value="">Choix</option>
                            <option value="Ambulatoire chirurgie">Ambulatoire chirurgie</option>
                            <option value="Hospitalisation (au moins une nuit)">Hospitalisation (au moins une nuit)</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Date d'hospitalisation <span class="req">*</span></label>
                            <input type="date" name="date_hospitalisation" id="date_hospitalisation"
                                   min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label>Heure de l'intervention <span class="req">*</span></label>
                            <input type="time" name="heure_intervention" id="heure_intervention">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Nom du médecin <span class="req">*</span></label>
                        <select name="personnel_id" id="personnel_id">
                            <option value="">Choix</option>
                            <?php foreach ($medecins as $m): ?>
                            <option value="<?= $m['id'] ?>">
                                <?= htmlspecialchars($m['nom']) ?>
                                <?php if ($m['specialite']): ?> — <?= htmlspecialchars($m['specialite']) ?><?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="pa-footer">
                    <span></span>
                    <button type="button" class="btn btn-primary" onclick="goStep(2)">
                        Suivant
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- ÉTAPE 2 — PATIENT + PERSONNES CONTACT       -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="pa-step" id="step-2">
            <div class="pa-card">
                <div class="pa-card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                    </svg>
                    Étape 2 — Informations Patient
                </div>
                <div class="pa-card-body">
                    <div id="err-2" class="alert-err"></div>

                    <div class="section-title">Identité du patient</div>

                    <div class="form-row">
                        <div class="form-group w-sm">
                            <label>Civ. <span class="req">*</span></label>
                            <select name="civilite" id="civilite">
                                <option value="">Choix</option>
                                <option value="M.">M.</option>
                                <option value="Mme">Mme</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nom de naissance <span class="req">*</span></label>
                            <input type="text" name="nom" id="p_nom">
                        </div>
                        <div class="form-group">
                            <label>Nom d'épouse</label>
                            <input type="text" name="nom_epouse" placeholder="Si applicable">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Prénom <span class="req">*</span></label>
                            <input type="text" name="prenom" id="p_prenom">
                        </div>
                        <div class="form-group">
                            <label>Date de naissance <span class="req">*</span></label>
                            <input type="date" name="date_naissance" id="p_ddn">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Adresse <span class="req">*</span></label>
                        <input type="text" name="adresse" placeholder="Numéro et rue">
                    </div>

                    <div class="form-row">
                        <div class="form-group w-md">
                            <label>Code postal <span class="req">*</span></label>
                            <input type="text" name="code_postal" maxlength="10" placeholder="75001">
                        </div>
                        <div class="form-group">
                            <label>Ville <span class="req">*</span></label>
                            <input type="text" name="ville" placeholder="Paris">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email <span class="req">*</span></label>
                            <input type="email" name="email" id="p_email">
                        </div>
                        <div class="form-group">
                            <label>Téléphone <span class="req">*</span></label>
                            <input type="tel" name="telephone" id="p_tel"
                                   maxlength="10" pattern="[0-9]{10}" inputmode="numeric"
                                   placeholder="0612345678"
                                   oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                        </div>
                    </div>

                    <!-- Personne à prévenir -->
                    <div class="section-title">Personne à Prévenir</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nom <span class="req">*</span></label>
                            <input type="text" name="prev_nom" id="prev_nom">
                        </div>
                        <div class="form-group">
                            <label>Prénom <span class="req">*</span></label>
                            <input type="text" name="prev_prenom" id="prev_prenom">
                        </div>
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="prev_telephone"
                                   maxlength="10" inputmode="numeric"
                                   oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Adresse</label>
                        <textarea name="prev_adresse" placeholder="Adresse complète"></textarea>
                    </div>

                    <!-- Personne de confiance -->
                    <div class="section-title">Personne de Confiance</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nom <span class="req">*</span></label>
                            <input type="text" name="conf_nom" id="conf_nom">
                        </div>
                        <div class="form-group">
                            <label>Prénom <span class="req">*</span></label>
                            <input type="text" name="conf_prenom" id="conf_prenom">
                        </div>
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="conf_telephone"
                                   maxlength="10" inputmode="numeric"
                                   oninput="this.value=this.value.replace(/[^0-9]/g,'').substring(0,10)">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Adresse</label>
                        <textarea name="conf_adresse" placeholder="Adresse complète"></textarea>
                    </div>
                </div>
                <div class="pa-footer">
                    <button type="button" class="btn-outline" onclick="goStep(1)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
                        Précédent
                    </button>
                    <button type="button" class="btn btn-primary" onclick="goStep(3)">
                        Suivant
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- ÉTAPE 3 — COUVERTURE SOCIALE                -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="pa-step" id="step-3">
            <div class="pa-card">
                <div class="pa-card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    Étape 3 — Couverture Sociale
                </div>
                <div class="pa-card-body">
                    <div id="err-3" class="alert-err"></div>

                    <div class="form-group">
                        <label>Organisme de sécurité sociale / Caisse d'assurance maladie <span class="req">*</span></label>
                        <input type="text" name="organisme_secu" id="organisme_secu"
                               placeholder="Ex : CPAM du Lot, RSI, MSA...">
                    </div>

                    <div class="form-group">
                        <label>Numéro de sécurité sociale <span class="req">*</span></label>
                        <input type="text" name="cs_numero_secu" id="cs_numero_secu"
                               maxlength="15" placeholder="1 85 01 75 123 456 78">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Le patient est-il l'assuré ? <span class="req">*</span></label>
                            <select name="est_assure" id="est_assure">
                                <option value="">Choix</option>
                                <option value="1">Oui</option>
                                <option value="0">Non</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Le patient est-il en ALD ? <span class="req">*</span></label>
                            <select name="est_ald" id="est_ald">
                                <option value="">Choix</option>
                                <option value="1">Oui</option>
                                <option value="0">Non</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Nom de la mutuelle ou de l'assurance <span class="req">*</span></label>
                        <input type="text" name="nom_mutuelle" id="nom_mutuelle"
                               placeholder="Ex : MGEN, Harmonie Mutuelle...">
                    </div>

                    <div class="form-group">
                        <label>Numéro d'adhérent <span class="req">*</span></label>
                        <input type="text" name="numero_adherent" id="numero_adherent">
                    </div>

                    <div class="form-group">
                        <label>Chambre particulière ? <span class="req">*</span></label>
                        <select name="chambre_particuliere" id="chambre_particuliere">
                            <option value="">Choix</option>
                            <option value="1">Oui</option>
                            <option value="0">Non</option>
                        </select>
                    </div>
                </div>
                <div class="pa-footer">
                    <button type="button" class="btn-outline" onclick="goStep(2)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
                        Précédent
                    </button>
                    <button type="button" class="btn btn-primary" onclick="goStep(4)">
                        Suivant
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════ -->
        <!-- ÉTAPE 4 — DOCUMENTS                         -->
        <!-- ═══════════════════════════════════════════ -->
        <div class="pa-step" id="step-4">
            <div class="pa-card">
                <div class="pa-card-header">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                    </svg>
                    Étape 4 — Pièces à Joindre
                </div>
                <div class="pa-card-body">
                    <div id="err-4" class="alert-err"></div>

                    <p style="color:var(--text-light);font-size:.88rem;margin-bottom:20px;">
                        Formats acceptés : <strong style="color:var(--text-dark)">jpg, png ou pdf</strong>
                    </p>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Carte d'identité (recto / verso)</label>
                            <input type="file" name="doc_carte_identite" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="form-group">
                            <label>Carte vitale</label>
                            <input type="file" name="doc_carte_vitale" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Carte de mutuelle</label>
                            <input type="file" name="doc_carte_mutuelle" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                        <div class="form-group">
                            <label>Livret de famille <small style="color:var(--text-light)">(enfants mineurs)</small></label>
                            <input type="file" name="doc_livret_famille" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                    </div>

                    <div class="info-box">
                        <strong>Pour les enfants mineurs :</strong>
                        <ul>
                            <li>Une autorisation de soin et d'opérer signée par les deux représentants légaux</li>
                            <li>Le livret de famille</li>
                            <li>Ou en cas de monoparentalité, la décision du juge</li>
                        </ul>
                    </div>
                </div>
                <div class="pa-footer">
                    <button type="button" class="btn-outline" onclick="goStep(3)">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
                        Précédent
                    </button>
                    <button type="submit" class="btn-success-pa">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Valider la pré-admission
                    </button>
                </div>
            </div>
        </div>

    </form>

    <!-- Message de succès -->
    <div class="pa-success" id="successBox">
        <div class="pa-success-icon">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
        </div>
        <h2>Pré-admission envoyée !</h2>
        <p>Votre dossier a bien été enregistré.<br>Notre équipe vous contactera prochainement pour confirmer votre admission.</p>
        <p style="margin-top:20px">
            <a href="pre_admission.php" class="btn btn-primary" style="display:inline-flex">Faire une nouvelle pré-admission</a>
        </p>
    </div>

</div><!-- .pa-wrapper -->

<script>
let currentStep = 1;

function showErr(step, msg) {
    const el = document.getElementById('err-' + step);
    el.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ' + msg;
    el.style.display = 'flex';
}
function hideErr(step) {
    const el = document.getElementById('err-' + step);
    if (el) { el.style.display = 'none'; el.innerHTML = ''; }
}

function validateStep(s) {
    hideErr(s);
    if (s === 1) {
        if (!document.getElementById('type_admission').value)     return showErr(1, 'Veuillez choisir le type de pré-admission.'), false;
        if (!document.getElementById('date_hospitalisation').value) return showErr(1, "Veuillez saisir la date d'hospitalisation."), false;
        if (!document.getElementById('heure_intervention').value)  return showErr(1, "Veuillez saisir l'heure de l'intervention."), false;
        if (!document.getElementById('personnel_id').value)        return showErr(1, 'Veuillez choisir un médecin.'), false;
    }
    if (s === 2) {
        if (!document.getElementById('civilite').value)   return showErr(2, 'Veuillez choisir une civilité.'), false;
        if (!document.getElementById('p_nom').value)      return showErr(2, 'Veuillez saisir le nom de naissance.'), false;
        if (!document.getElementById('p_prenom').value)   return showErr(2, 'Veuillez saisir le prénom.'), false;
        if (!document.getElementById('p_ddn').value)      return showErr(2, 'Veuillez saisir la date de naissance.'), false;
        if (!document.querySelector('[name="adresse"]').value)     return showErr(2, "Veuillez saisir l'adresse."), false;
        if (!document.querySelector('[name="code_postal"]').value) return showErr(2, 'Veuillez saisir le code postal.'), false;
        if (!document.querySelector('[name="ville"]').value)       return showErr(2, 'Veuillez saisir la ville.'), false;
        if (!document.getElementById('p_email').value)    return showErr(2, "Veuillez saisir l'email."), false;
        if (!document.getElementById('p_tel').value)      return showErr(2, 'Veuillez saisir le téléphone.'), false;
        if (!document.getElementById('prev_nom').value)   return showErr(2, 'Veuillez saisir le nom de la personne à prévenir.'), false;
        if (!document.getElementById('prev_prenom').value) return showErr(2, 'Veuillez saisir le prénom de la personne à prévenir.'), false;
        if (!document.getElementById('conf_nom').value)   return showErr(2, 'Veuillez saisir le nom de la personne de confiance.'), false;
        if (!document.getElementById('conf_prenom').value) return showErr(2, 'Veuillez saisir le prénom de la personne de confiance.'), false;
    }
    if (s === 3) {
        if (!document.getElementById('organisme_secu').value)     return showErr(3, "Veuillez saisir l'organisme de sécurité sociale."), false;
        if (!document.getElementById('cs_numero_secu').value)     return showErr(3, 'Veuillez saisir le numéro de sécurité sociale.'), false;
        if (!document.getElementById('est_assure').value)          return showErr(3, "Veuillez indiquer si le patient est l'assuré."), false;
        if (!document.getElementById('est_ald').value)             return showErr(3, 'Veuillez indiquer si le patient est en ALD.'), false;
        if (!document.getElementById('nom_mutuelle').value)        return showErr(3, 'Veuillez saisir le nom de la mutuelle.'), false;
        if (!document.getElementById('numero_adherent').value)     return showErr(3, "Veuillez saisir le numéro d'adhérent."), false;
        if (!document.getElementById('chambre_particuliere').value) return showErr(3, 'Veuillez choisir pour la chambre particulière.'), false;
    }
    return true;
}

function goStep(target) {
    if (target > currentStep && !validateStep(currentStep)) return;

    document.getElementById('step-' + currentStep).classList.remove('active');
    document.getElementById('si-' + currentStep).classList.remove('active');
    if (target > currentStep) document.getElementById('si-' + currentStep).classList.add('done');
    else document.getElementById('si-' + currentStep).classList.remove('done');

    const goingBack = target < currentStep;
    currentStep = target;
    document.getElementById('step-' + currentStep).classList.add('active');
    document.getElementById('si-' + currentStep).classList.add('active');
    if (goingBack) document.getElementById('si-' + currentStep).classList.remove('done');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Check URL param success
const params = new URLSearchParams(window.location.search);
if (params.get('success') === '1') {
    document.getElementById('paForm').style.display    = 'none';
    document.getElementById('stepper').style.display   = 'none';
    document.querySelector('.pa-intro').style.display  = 'none';
    document.getElementById('successBox').style.display = 'block';
}
</script>
</body>
</html>
pre_admission.php
38 Ko