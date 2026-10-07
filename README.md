# SAE 502 - Cycle de Vie Logiciel & Analyse de Logs

## Table des matières

1. [Présentation du Projet](#1-presentation-du-projet)
2. [Stack Technique (Exemple d'environnement)](#2-stack-technique-exemple-denvironnement)
3. [Structure du Dépôt](#3-structure-du-depot)
4. [Fonctionnalités Principales](#4-fonctionnalites-principales)
5. [Rôles de l'Équipe](#5-roles-de-lequipe)
6. [Avancement et Cycles du Projet (Unified Process)](#6-avancement-et-cycles-du-projet-unified-process)



## 1. Présentation du Projet

Ce projet s'inscrit dans le cadre de la **SAE 502** (BUT R&T). L'objectif est d'appliquer une méthode de projet informatique rigoureuse suivant le cycle de vie normalisé **Unified Process (UP)**, avec une approche agile, incrémentale et itérative.

Le livrable consiste en une application Web centralisée permettant d'analyser les fichiers de logs de serveurs (prioritairement les serveurs Web Apache - formats Common/Combined), d'afficher les données sous forme de tableaux structurés, de calculer des statistiques d'utilisation et de détecter des requêtes sensibles ou des intrusions potentielles.

## 2. Stack Technique (Exemple d'environnement)

* **Backend :** Node.js / Fastify (ou framework MVC équivalent)
* **Frontend :** HTML5, CSS3 (ou templates EJS / React)
* **Gestion de projet :** ProjectLibre (Gantt), GitHub / Git (Dépôt et gestion de versions)
* **Modélisation UML :** Modelio ou BoUML (Diagrammes de cas d'utilisation, de séquence, de classes)
* **Environnement de test :** Machines virtuelles (KVM/QEMU / VirtualBox) sous Linux avec serveur Apache.

## 3. Structure du Dépôt

```
/
├── .git/                 # Suivi de version Git
├── docs/                 # Documentation, diagrammes UML et rapports
│   ├── uml/              # Diagrammes de cas d'utilisation, séquence, classes
│   └── gantt/            # Planification du projet (ProjectLibre)
├── src/                  # Code source de l'application (Architecture MVC)
│   ├── controllers/      # Contrôleurs de l'application
│   ├── models/           # Modèles de données et parseurs de logs
│   ├── routes/           # Gestion des routes Web
│   └── views/            # Vues HTML / EJS (IHM)
├── tests/                # Jeux de tests unitaires et d'intégration
├── README.md             # Ce fichier de documentation
└── package.json          # Dépendances et scripts du projet
```

## 4. Fonctionnalités Principales

1. **Import et Parsing de Logs :** Lecture et traitement modulaire des fichiers `access.log` d'Apache.
2. **Visualisation Tabulaire :** Affichage des logs sur une page Web structurée (chaque ligne correspond à une entrée de log, chaque colonne à un champ : IP, date, méthode, URL, statut, etc.).
3. **Statistiques S.I. :**
   * Fréquence des adresses IP.
   * Fréquence des navigateurs et systèmes d'exploitation (User-Agent).
4. **Détection d'Intrusions :** Identification et mise en avant des requêtes suspectes ou sensibles (erreurs 403/500 récurrentes, tentatives d'attaques).

## 5. Rôles de l'Équipe

* **Coordonnateur :** Planification, suivi des tâches et des cycles (Gantt).
* **Analyste :** Conception architecturale (MVC), modélisation UML et définition des jeux de tests.
* **Développeur :** Implémentation du code source et réalisation des tests unitaires.
* **Testeur :** Validation des tests d'intégration et vérification de la conformité avec les besoins client.

## 6. Avancement et Cycles du Projet (Unified Process)

*(Indicateurs d'état : ✅ Terminé, 🟡 En cours, ⏳ À venir)*

* **1. Phase d'Initialisation (Inception) :** ✅
  * Cadrage du besoin, analyse conceptuelle et première maquette de l'IHM.
  * Réalisation des premiers diagrammes de cas d'utilisation et de séquence.

* **2. Phase d'Élaboration :** 🟡
  * **Cycle 1 :** 🟡 En cours (Mise en place de l'environnement, choix de l'architecture MVC, chaîne de traitement de base et affichage de la page de test).
  * **Cycle 2 :** ⏳ À venir (Affichage des logs sur la page web, développement du routeur, contrôleur et vue EJS).

* **3. Phase de Construction :** ⏳
  * Développement incrémental et itératif des modules de statistiques avancées et de détection de requêtes sensibles.

* **4. Phase de Transition :** ⏳
  * Finalisation du rapport final (~20 pages), tests finaux et préparation de la soutenance orale.
