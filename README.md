# QCM Sécurisé

## Description

QCM Sécurisé est une plateforme web permettant aux enseignants et étudiants de gérer et passer des QCM en ligne dans un environnement sécurisé.

Le projet intègre :

* une plateforme de passage des QCM ;
* un espace enseignant avancé ;
* un système anti-triche ;
* une analyse détaillée des résultats ;
* une gestion complète des banques de questions.

L’objectif principal est de fournir une solution pédagogique sécurisée, intuitive et compatible avec une architecture PHP/MySQL.

---

# Objectifs du Projet

## Espace Enseignant

Créer un espace dédié aux professeurs permettant :

* la création, modification et archivage des QCM ;
* l’analyse détaillée des résultats ;
* l’import/export des notes ;
* la gestion des banques de questions ;
* l’intégration avec la plateforme sécurisée.

## Plateforme Étudiant

Permettre aux étudiants :

* de passer des QCM en ligne ;
* d’obtenir une correction automatique ;
* de consulter leur historique ;
* de travailler dans un environnement sécurisé.

---

# Fonctionnalités Principales

# 1. Authentification

* inscription utilisateur ;
* connexion sécurisée ;
* déconnexion ;
* gestion des sessions ;
* double authentification (2FA).

---

# 2. Gestion des Banques de Questions

## Création de Questions

* saisie manuelle ;
* import CSV/Excel/JSON ;
* questions QCU/QCM ;
* réponses multiples.

## Catégorisation

Classement par :

* thème ;
* niveau ;
* difficulté.

Exemples :

* Réseaux ;
* BDD ;
* Cybersécurité ;
* pfSense.

Niveaux :

* BTS1 ;
* BTS2 ;
* B1 ;
* B2 ;
* B3.

## Banque Partagée

* partage entre enseignants ;
* droits d’édition restreints ;
* collaboration pédagogique.

## Versioning

Historique des modifications :

* auteur ;
* date ;
* contenu modifié.

## Validation

Workflow de validation collaborative avant publication.

---

# 3. Gestion des QCM

## Assemblage des QCM

Sélection des questions selon :

* thème ;
* niveau ;
* difficulté.

## Paramétrage

* durée limite ;
* nombre de tentatives ;
* ordre aléatoire ;
* pondération des notes.

## Planification

* date de début ;
* date de fin ;
* disponibilité programmée.

## Partage

Duplication des QCM entre enseignants.

---

# 4. Passage des QCM

* affichage dynamique des questions ;
* réponses multiples ;
* traitement automatique ;
* calcul du score ;
* affichage des résultats.

---

# 5. Analyse des Résultats

## Tableau de Bord

* taux de réussite ;
* moyennes ;
* médianes ;
* statistiques par classe.

## Analyse par Question

* taux d’échec ;
* temps moyen ;
* détection des questions difficiles.

## Suivi Individuel

* historique des notes ;
* progression des étudiants.

## Comparatifs

Comparaison entre classes ou promotions.

## Export des Statistiques

Formats :

* CSV ;
* Excel ;
* PDF.

---

# 6. Historique

* historique des tentatives ;
* consultation des anciens résultats ;
* archivage annuel.

---

# 7. Système Anti-Triche

Le projet intègre plusieurs mécanismes anti-triche :

* surveillance des sessions ;
* heartbeat de session ;
* détection de perte de focus ;
* journalisation des événements ;
* logs anti-triche ;
* sauvegarde des incidents.

Les événements sont stockés :

* en base de données ;
* dans un fichier de secours.

---

# 8. Dashboard

## Utilisateur

* consultation des résultats ;
* historique des QCM ;
* statistiques personnelles.

## Administrateur

* gestion des utilisateurs ;
* gestion des questions ;
* gestion des catégories ;
* supervision des logs.

---

# Structure du Projet

```bash id="qf2h1e"
qcm_app/
├── accueil.php
├── dashboard.php
├── config.php
├── anti_triche.php
├── api_anticheat.php
├── heartbeat.php
│
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   ├── questions.php
│   └── anticheat.php
│
├── qcm/
│   ├── choisir_categories.php
│   ├── start.php
│   ├── take.php
│   ├── process_answer.php
│   ├── result.php
│   └── quitter.php
│
├── user/
│   └── history.php
│
├── logs/
│   └── triche.txt
│
└── docs/
    ├── rapport.pdf
    ├── cahier_des_charges.pdf
    └── README.md
```

---

# Base de Données

## Tables Principales

| Table               | Description             |
| ------------------- | ----------------------- |
| utilisateur         | Comptes utilisateurs    |
| categorie           | Catégories des quiz     |
| quiz                | Informations des QCM    |
| question            | Questions               |
| tentative           | Historique des passages |
| reponse_utilisateur | Réponses données        |
| examen_session      | Sessions d’examen       |
| anticheat_log       | Logs anti-triche        |

---

# Technologies Utilisées

## Backend

* PHP 8+
* MySQL
* PDO

## Frontend

* HTML5
* CSS3
* JavaScript
* AJAX
* Bootstrap / Vue.js

---

# Sécurité

Le système intègre :

* mots de passe hashés ;
* sessions sécurisées ;
* gestion des rôles ;
* authentification 2FA ;
* sauvegardes automatiques ;
* conformité RGPD.

---

# Gestion des Rôles

## Administrateur

* accès complet ;
* gestion des utilisateurs ;
* supervision système.

## Enseignant

* création des QCM ;
* analyse des résultats ;
* gestion des questions.

## Utilisateur

* passage des QCM ;
* consultation des résultats.

## Invité

* consultation limitée.

---

# RGPD

Le projet respecte :

* l’anonymisation des données ;
* le droit à l’oubli ;
* la suppression des données sur demande ;
* la protection des données utilisateurs.

---

# Installation

## 1. Cloner le projet

```bash id="1g3a9d"
git clone https://github.com/votre-repository/qcm_app.git
```

---

## 2. Configurer la base de données

Modifier :

```bash id="r0n8mu"
config.php
```

Exemple :

```php id="7wsw4l"
$host = "localhost";
$dbname = "qcm_app";
$user = "root";
$password = "root";
```

---

## 3. Lancer le projet

Placer le projet dans :

```bash id="51qbvw"
htdocs/
```

Puis ouvrir :

```bash id="y4z62v"
http://localhost/qcm_app
```

---

# Documentation

Le dossier `docs/` contient :

* rapport.pdf ;
* cahier_des_charges.pdf ;
* README.md.

---

# Évolutions Futures

* webcam anti-triche ;
* IA de génération de questions ;
* API REST ;
* application mobile ;
* statistiques avancées ;
* notifications temps réel.

---

# Auteur

Projet porté par :
Frédéric GUEZ

---

# Licence

Projet pédagogique et éducatif.
