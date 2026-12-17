SET NAMES utf8mb4;
-- Base complète pour la VM de l'IUT (lainf-sae3-13) : création + insertion + exploitation
-- A importer dans phpMyAdmin, base 'sae' sélectionnée
-- Base : sae (même nom que dans app/models/BaseDeDonnees.php)
-- ps_choisir_creneau est la version modifiée
-- Espace enseignant : restrictions (genre, lunettes, langue), date_retribution, ps_s_inscrire modifiée


USE sae;

-- Version pour la VM de l'IUT : le compte 'etu' ne peut pas supprimer ni créer la base,
-- donc on vide seulement la base 'sae' (le script peut être relancé autant de fois qu'on veut)
SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS v_experimentations_ouvertes, v_inscriptions_participant, v_notifications_non_lues, v_inscriptions_experimentation, v_remplissage_creneaux, v_suivi_presences, v_journal_connexions, v_demandes_suppression_en_attente, v_utilisateurs_roles;
DROP TABLE IF EXISTS PARLER, FAIRE_PARTIE, POSSEDER, RECEVOIR, PART_CRENEAU, INSCRIPTION, CRENEAU, DOCUMENT, EXPERIMENTATION, JOURNAL, DEMANDE_SUPPRESSION, PARAMETRE, NOTIFICATION, TYPE_RETRIBUTION, MODELE, LANGUE, EQUIPE, LABORATOIRE, ROLE, UTILISATEUR;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE UTILISATEUR(
   id_utilisateur INT AUTO_INCREMENT,
   nom VARCHAR(50) NOT NULL,
   prenom VARCHAR(50) NOT NULL,
   email VARCHAR(100) NOT NULL,
   mot_de_passe VARCHAR(255) NOT NULL,
   statut_compte VARCHAR(20) NOT NULL DEFAULT 'actif',
   date_anonymisation DATETIME,
   date_naissance DATE,
   genre VARCHAR(20),
   porte_lunettes TINYINT(1),
   PRIMARY KEY(id_utilisateur),
   UNIQUE(email),
   CHECK (statut_compte IN ('actif', 'désactivé'))
) ENGINE=InnoDB;

CREATE TABLE ROLE(
   id_role INT AUTO_INCREMENT,
   libelle_role VARCHAR(50) NOT NULL,
   PRIMARY KEY(id_role),
   UNIQUE(libelle_role)
) ENGINE=InnoDB;

CREATE TABLE LABORATOIRE(
   id_labo INT AUTO_INCREMENT,
   nom_labo VARCHAR(150) NOT NULL,
   ville VARCHAR(50) NOT NULL,
   description_labo TEXT,
   PRIMARY KEY(id_labo),
   UNIQUE(nom_labo)
) ENGINE=InnoDB;

CREATE TABLE EQUIPE(
   id_equipe INT AUTO_INCREMENT,
   nom_equipe VARCHAR(100) NOT NULL,
   id_labo INT NOT NULL,
   PRIMARY KEY(id_equipe),
   UNIQUE(nom_equipe),
   FOREIGN KEY(id_labo) REFERENCES LABORATOIRE(id_labo)
) ENGINE=InnoDB;

CREATE TABLE LANGUE(
   id_langue INT AUTO_INCREMENT,
   libelle_langue VARCHAR(50) NOT NULL,
   PRIMARY KEY(id_langue),
   UNIQUE(libelle_langue)
) ENGINE=InnoDB;

CREATE TABLE MODELE(
   id_modele INT AUTO_INCREMENT,
   titre_modele VARCHAR(150) NOT NULL,
   description_modele TEXT,
   type_modele VARCHAR(20) NOT NULL,
   date_creation_modele DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   id_utilisateur INT NOT NULL,
   PRIMARY KEY(id_modele),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   CHECK (type_modele IN ('global', 'personnel'))
) ENGINE=InnoDB;

CREATE TABLE TYPE_RETRIBUTION(
   id_type_retrib INT AUTO_INCREMENT,
   libelle_retrib VARCHAR(50) NOT NULL,
   PRIMARY KEY(id_type_retrib),
   UNIQUE(libelle_retrib)
) ENGINE=InnoDB;

CREATE TABLE NOTIFICATION(
   id_notification INT AUTO_INCREMENT,
   message VARCHAR(500) NOT NULL,
   date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   PRIMARY KEY(id_notification)
) ENGINE=InnoDB;

CREATE TABLE PARAMETRE(
   id_parametre INT AUTO_INCREMENT,
   cle VARCHAR(50) NOT NULL,
   valeur VARCHAR(255) NOT NULL,
   PRIMARY KEY(id_parametre),
   UNIQUE(cle)
) ENGINE=InnoDB;

CREATE TABLE DEMANDE_SUPPRESSION(
   id_demande INT AUTO_INCREMENT,
   date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   statut_demande VARCHAR(20) NOT NULL DEFAULT 'en attente',
   id_utilisateur_administrateur INT,
   id_utilisateur_demandeur INT NOT NULL,
   PRIMARY KEY(id_demande),
   FOREIGN KEY(id_utilisateur_administrateur) REFERENCES UTILISATEUR(id_utilisateur),
   FOREIGN KEY(id_utilisateur_demandeur) REFERENCES UTILISATEUR(id_utilisateur),
   CHECK (statut_demande IN ('en attente', 'traitée', 'rejetée'))
) ENGINE=InnoDB;

CREATE TABLE JOURNAL(
   id_log INT AUTO_INCREMENT,
   adresse_ip VARCHAR(45) NOT NULL,
   date_debut_connexion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   date_fin_connexion DATETIME,
   erreurs_connexion VARCHAR(255),
   id_utilisateur INT,
   PRIMARY KEY(id_log),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   CHECK (date_fin_connexion IS NULL OR date_fin_connexion >= date_debut_connexion)
) ENGINE=InnoDB;

CREATE TABLE EXPERIMENTATION(
   id_experimentation INT AUTO_INCREMENT,
   titre VARCHAR(150) NOT NULL,
   description_experimentation TEXT,
   date_debut DATE NOT NULL,
   date_fin DATE NOT NULL,
   duree_session INT NOT NULL,
   nombre_sessions INT NOT NULL,
   date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   statut_experimentation VARCHAR(20) NOT NULL DEFAULT 'brouillon',
   id_type_retrib INT NOT NULL,
   id_modele INT,
   id_equipe INT NOT NULL,
   id_utilisateur INT NOT NULL,
   genre_requis VARCHAR(20),
   lunettes_requises TINYINT(1),
   id_langue_requise INT,
   PRIMARY KEY(id_experimentation),
   FOREIGN KEY(id_type_retrib) REFERENCES TYPE_RETRIBUTION(id_type_retrib),
   FOREIGN KEY(id_modele) REFERENCES MODELE(id_modele),
   FOREIGN KEY(id_equipe) REFERENCES EQUIPE(id_equipe),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   FOREIGN KEY(id_langue_requise) REFERENCES LANGUE(id_langue),
   CHECK (date_fin >= date_debut),
   CHECK (duree_session > 0),
   CHECK (nombre_sessions > 0),
   CHECK (statut_experimentation IN ('brouillon', 'ouverte', 'clôturée', 'archivée')),
   CHECK (genre_requis IS NULL OR genre_requis IN ('femme', 'homme'))
) ENGINE=InnoDB;

CREATE TABLE DOCUMENT(
   id_document INT AUTO_INCREMENT,
   nom_document VARCHAR(150) NOT NULL,
   type_document VARCHAR(30) NOT NULL,
   chemin_fichier VARCHAR(255) NOT NULL,
   id_experimentation INT NOT NULL,
   PRIMARY KEY(id_document),
   FOREIGN KEY(id_experimentation) REFERENCES EXPERIMENTATION(id_experimentation),
   CHECK (type_document IN ('protocole', 'questionnaire', 'fiche de consentement', 'autre'))
) ENGINE=InnoDB;

CREATE TABLE CRENEAU(
   id_creneau INT AUTO_INCREMENT,
   date_heure_debut DATETIME NOT NULL,
   date_heure_fin DATETIME NOT NULL,
   capacite_maximale INT NOT NULL,
   id_experimentation INT NOT NULL,
   PRIMARY KEY(id_creneau),
   FOREIGN KEY(id_experimentation) REFERENCES EXPERIMENTATION(id_experimentation),
   CHECK (date_heure_fin > date_heure_debut),
   CHECK (capacite_maximale > 0)
) ENGINE=InnoDB;

CREATE TABLE INSCRIPTION(
   id_inscription INT AUTO_INCREMENT,
   date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   date_consentement DATETIME NOT NULL,
   statut_inscription VARCHAR(20) NOT NULL DEFAULT 'en attente',
   date_completion_questionnaire DATETIME,
   date_retribution DATETIME,
   id_experimentation INT NOT NULL,
   id_utilisateur INT NOT NULL,
   PRIMARY KEY(id_inscription),
   UNIQUE(id_utilisateur, id_experimentation),
   FOREIGN KEY(id_experimentation) REFERENCES EXPERIMENTATION(id_experimentation),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   CHECK (statut_inscription IN ('en attente', 'validée', 'refusée'))
) ENGINE=InnoDB;

CREATE TABLE PART_CRENEAU(
   id_part_creneau INT AUTO_INCREMENT,
   statut_choix VARCHAR(20) NOT NULL DEFAULT 'choisi',
   id_creneau INT NOT NULL,
   id_inscription INT NOT NULL,
   PRIMARY KEY(id_part_creneau),
   UNIQUE(id_inscription, id_creneau),
   FOREIGN KEY(id_creneau) REFERENCES CRENEAU(id_creneau),
   FOREIGN KEY(id_inscription) REFERENCES INSCRIPTION(id_inscription),
   CHECK (statut_choix IN ('choisi', 'validé', 'présent', 'absent', 'annulé'))
) ENGINE=InnoDB;

CREATE TABLE RECEVOIR(
   id_utilisateur INT,
   id_notification INT,
   date_lecture DATETIME,
   est_lu TINYINT(1) NOT NULL DEFAULT 0,
   PRIMARY KEY(id_utilisateur, id_notification),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   FOREIGN KEY(id_notification) REFERENCES NOTIFICATION(id_notification)
) ENGINE=InnoDB;

CREATE TABLE POSSEDER(
   id_utilisateur INT,
   id_role INT,
   PRIMARY KEY(id_utilisateur, id_role),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   FOREIGN KEY(id_role) REFERENCES ROLE(id_role)
) ENGINE=InnoDB;

CREATE TABLE FAIRE_PARTIE(
   id_utilisateur INT,
   id_equipe INT,
   PRIMARY KEY(id_utilisateur, id_equipe),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   FOREIGN KEY(id_equipe) REFERENCES EQUIPE(id_equipe)
) ENGINE=InnoDB;

CREATE TABLE PARLER(
   id_utilisateur INT,
   id_langue INT,
   PRIMARY KEY(id_utilisateur, id_langue),
   FOREIGN KEY(id_utilisateur) REFERENCES UTILISATEUR(id_utilisateur),
   FOREIGN KEY(id_langue) REFERENCES LANGUE(id_langue)
) ENGINE=InnoDB;



 
-- ROLE : 1 Administrateur, 2 Enseignant-chercheur, 3 Participant
INSERT INTO ROLE (libelle_role) VALUES
   ('Administrateur'),
   ('Enseignant-chercheur'),
   ('Participant');
 
-- LABORATOIRE
INSERT INTO LABORATOIRE (nom_labo, ville, description_labo) VALUES
   ('Laboratoire d''Informatique de l''Université du Mans (LIUM)', 'Le Mans', 'Recherche en traitement automatique de la parole et en environnements informatiques pour l''apprentissage humain.'),
   ('Laboratoire d''Acoustique de l''Université du Mans (LAUM)', 'Le Mans', 'Acoustique physique, transducteurs, vibrations et perception sonore.'),
   ('Institut des Molécules et Matériaux du Mans (IMMM)', 'Le Mans', 'Chimie et physique des matériaux et des polymères.'),
   ('Laboratoire Manceau de Mathématiques (LMM)', 'Le Mans', 'Probabilités, statistique et analyse.'),
   ('Groupe d''Analyse des Itinéraires et des Niveaux Salariaux (GAINS)', 'Le Mans', 'Économie du travail et de la santé.'),
   ('Centre de Recherche en Éducation de Nantes - site du Mans (CREN)', 'Le Mans', 'Sciences de l''éducation et psychologie des apprentissages.'),
   ('Langues, Littératures, Linguistique des universités d''Angers et du Mans (3L.AM)', 'Le Mans', 'Linguistique, phonétique et littératures.'),
   ('Mouvement, Interactions, Performance (MIP)', 'Le Mans', 'Sciences du sport, contrôle moteur et performance.'),
   ('Espaces et Sociétés - Le Mans (ESO)', 'Le Mans', 'Géographie sociale et aménagement du territoire.'),
   ('Temps, Mondes, Sociétés (TEMOS)', 'Le Mans', 'Histoire contemporaine et patrimoine.');
 
-- EQUIPE
INSERT INTO EQUIPE (nom_equipe, id_labo) VALUES
   ('Langue et parole', 1),
   ('Environnements informatiques pour l''apprentissage', 1),
   ('Transducteurs et perception sonore', 2),
   ('Acoustique guidée et vibrations', 2),
   ('Matériaux fonctionnels', 3),
   ('Probabilités et statistique', 4),
   ('Psychologie cognitive des apprentissages', 6),
   ('Phonétique expérimentale', 7),
   ('Contrôle moteur et performance', 8),
   ('Activité physique et santé', 8);
 
-- LANGUE
INSERT INTO LANGUE (libelle_langue) VALUES
   ('français'),
   ('anglais'),
   ('espagnol'),
   ('allemand'),
   ('italien'),
   ('arabe'),
   ('portugais'),
   ('chinois'),
   ('russe'),
   ('turc');
 
-- TYPE_RETRIBUTION : liste finie
INSERT INTO TYPE_RETRIBUTION (libelle_retrib) VALUES
   ('aucune'),
   ('bon d''achat'),
   ('crédits universitaires'),
   ('gratification');
 
-- UTILISATEUR :
INSERT INTO UTILISATEUR (nom, prenom, email, mot_de_passe, statut_compte, date_anonymisation, date_naissance, genre, porte_lunettes) VALUES
   ('Lemoine', 'Claire', 'claire.lemoine@univ-lemans.fr', '$2b$10$egX9HrzUqRKG3UoseyJTLuRiXKgv7R4jmQ.vUUDUhdlUC.mkfXEG6', 'actif', NULL, NULL, NULL, NULL),
   ('Garnier', 'Thomas', 'thomas.garnier@univ-lemans.fr', '$2b$10$ube8V3QiBGB7/..kkwaApOMlaQHWZcXBdrNV5CH1fhhrmkEetcLJa', 'actif', NULL, NULL, NULL, NULL),
   ('Bouvier', 'Nathalie', 'nathalie.bouvier@univ-lemans.fr', '$2b$10$CcfSseOA7.3Fkf8E/mqvReEcULkwlIFqZVKVwc1ZHujZTzR/uPnJ2', 'actif', NULL, NULL, NULL, NULL),
   ('Perrin', 'Julien', 'julien.perrin@univ-lemans.fr', '$2b$10$QVvoVYG/wkIi.JQ60Pgfg.pU/Gj3uEkps1/j9G1KwXro7uJRbphtS', 'actif', NULL, NULL, NULL, NULL),
   ('Marchand', 'Sophie', 'sophie.marchand@univ-lemans.fr', '$2b$10$a2FLPSwjG5eXKeQYyZyKsOskl1.4Nkc/aqi.QRKhzdV0omWlw8cbO', 'actif', NULL, '1982-08-23', 'femme', 1),
   ('Robin', 'Antoine', 'antoine.robin@univ-lemans.fr', '$2b$10$c2XjOmZ1FHPX7sdqWXVwxOboDwsJWZL5DSLPR7x3O.oxHrQb0a42y', 'actif', NULL, NULL, NULL, NULL),
   ('Faure', 'Isabelle', 'isabelle.faure@univ-lemans.fr', '$2b$10$tV87WXGeD6xm1WOInxPOtuy/Z9eQ28V8ZJwO3429DHYo7dVdEUp7y', 'actif', NULL, NULL, NULL, NULL),
   ('Chevalier', 'Marc', 'marc.chevalier@univ-lemans.fr', '$2b$10$5tN5A2W3BrlndPWChwC.hOfnA.FaU6//hf4PKFLROhzBtDUrpasJG', 'actif', NULL, NULL, NULL, NULL),
   ('Lambert', 'Hélène', 'helene.lambert@univ-lemans.fr', '$2b$10$NYXxiG9o5V5DWmtyMjQBeexkMzrmCXUWqWvoJFgOFSpexfIom0J/e', 'actif', NULL, NULL, NULL, NULL),
   ('Roussel', 'Pierre', 'pierre.roussel@univ-lemans.fr', '$2b$10$szp1WQqdGdLQFgUpvctjke4ZR/kNJbba94DYne.krWYXts5bp7oTm', 'actif', NULL, NULL, NULL, NULL),
   ('Giraud', 'Céline', 'celine.giraud@univ-lemans.fr', '$2b$10$tvqmGAaSpu6StZ5d7GMOSe4Oc4ijtAOURutGtMxVZhkLTjANJq67W', 'actif', NULL, NULL, NULL, NULL),
   ('Mercier', 'Laurent', 'laurent.mercier@univ-lemans.fr', '$2b$10$Y4jDFIlfD8cPxpOMGDuN3uRhZmzd5b8aozR0LuhMu8B.JEZYFSe.u', 'désactivé', NULL, NULL, NULL, NULL),
   ('Martin', 'Léa', 'lea.martin@etu.univ-lemans.fr', '$2b$10$4I6/aXkAfQr4NMv4Azz5nOdv4DL0Wcwu7N0rk/Z58cIrFn3ldyoDO', 'actif', NULL, '2004-03-14', 'femme', 1),
   ('Bernard', 'Hugo', 'hugo.bernard@etu.univ-lemans.fr', '$2b$10$aYLZ2vfd8V4nH4B3b78yQOF2o8NJUHc68IseoLWKde3jdDfvzPHCW', 'actif', NULL, '2003-11-02', 'homme', 0),
   ('Dubois', 'Inès', 'ines.dubois@gmail.com', '$2b$10$9Ldo/ERsB0tHdYfmMd.hruE7hsBBVaBOBk41O5tjeRMVZ1jaPlAke', 'actif', NULL, '1998-06-25', 'femme', 0),
   ('Moreau', 'Lucas', 'lucas.moreau@etu.univ-lemans.fr', '$2b$10$F03X/F6.aOHH8zxO5eWe4en5vr9pK3uDl5JiC6AAfmWIy3Fh8A9g.', 'actif', NULL, '2005-01-09', 'homme', 1),
   ('Laurent', 'Manon', 'manon.laurent@outlook.fr', '$2b$10$pUBFpQhAKfnlZIK6K7htd.oJssrYjH8R8w1NkJ8vJ4hZei7TjBiUm', 'actif', NULL, '1990-09-17', 'femme', 1),
   ('Simon', 'Nathan', 'nathan.simon@etu.univ-lemans.fr', '$2b$10$HBPopYHsb5y23uDeRU6mwuHA74TaQk.4JU868rmkNKq4JQCIt9LYW', 'actif', NULL, '2004-07-30', 'homme', 0),
   ('Michel', 'Yasmine', 'yasmine.michel@gmail.com', '$2b$10$caeQ85msSiGl9Pt.lsHEQeiVqAhVum/jKvgub5Oera4Fy6AJ7RIEm', 'actif', NULL, '2001-12-05', 'femme', 0),
   ('Lefèvre', 'Théo', 'theo.lefevre@etu.univ-lemans.fr', '$2b$10$MEl7ubxwtOaYe5P/UhDwoubMHFxtTyKslpLZboihW7tH6SJ18FdkO', 'actif', NULL, '2002-04-21', 'homme', 1),
   ('Garcia', 'Camille', 'camille.garcia@gmail.com', '$2b$10$jB60FzJRndqeKaKh4Wmw6.6PSo2jvLy1EBT0vU4ZHBXLVM3pWCV2m', 'actif', NULL, '1985-02-11', 'non précisé', 0),
   ('David', 'Enzo', 'enzo.david@etu.univ-lemans.fr', '$2b$10$kSxkRlK16o5VrZHpZ3TWVex62/5cr9tgOQtqHcWYIRkAmtVY5Uy2i', 'actif', NULL, '2004-10-08', 'homme', 0),
   ('Bertrand', 'Chloé', 'chloe.bertrand@laposte.net', '$2b$10$R7.Ze3Awj7H9BtpekRcXtOPY7jQwAU0TivdssqSmfs4U/tbA6/ldC', 'actif', NULL, '1976-05-19', 'femme', 1),
   ('Anonyme', 'Anonyme', 'anonyme24@supprime.invalid', '$2b$10$78D0Nft.bt.bKBqwcCdo0uEfdguietr0bflzoyqAuFsRKtgY83ZlC', 'désactivé', '2026-09-25 10:12:00', NULL, NULL, NULL);
 
-- POSSEDER :
INSERT INTO POSSEDER (id_utilisateur, id_role) VALUES
   (1, 1),
   (2, 1),
   (3, 2),
   (4, 2),
   (5, 2),
   (6, 2),
   (7, 2),
   (8, 2),
   (9, 2),
   (10, 2),
   (11, 2),
   (12, 2),
   (13, 3),
   (14, 3),
   (15, 3),
   (16, 3),
   (17, 3),
   (18, 3),
   (19, 3),
   (20, 3),
   (21, 3),
   (22, 3),
   (23, 3),
   (24, 3),
   (5, 3);
 
-- FAIRE_PARTIE :
INSERT INTO FAIRE_PARTIE (id_utilisateur, id_equipe) VALUES
   (3, 1),
   (3, 2),
   (4, 1),
   (5, 2),
   (6, 3),
   (7, 4),
   (7, 3),
   (8, 5),
   (9, 6),
   (10, 7),
   (11, 8),
   (12, 9),
   (12, 10);
 
-- PARLER :
INSERT INTO PARLER (id_utilisateur, id_langue) VALUES
   (13, 1),
   (13, 2),
   (14, 1),
   (15, 1),
   (15, 3),
   (16, 1),
   (16, 6),
   (17, 1),
   (17, 2),
   (17, 4),
   (18, 1),
   (19, 1),
   (19, 5),
   (20, 1),
   (20, 7),
   (21, 8),
   (21, 2),
   (22, 1),
   (23, 1),
   (23, 10),
   (5, 1),
   (5, 2);
 
-- MODELE : 
INSERT INTO MODELE (titre_modele, description_modele, type_modele, date_creation_modele, id_utilisateur) VALUES
   ('Étude oculométrique standard', 'Protocole type de suivi du regard : calibration, tâche, questionnaire final.', 'global', '2025-09-01 09:00:00', 1),
   ('Test de perception auditive', 'Écoute de stimuli au casque et réponse sur interface.', 'global', '2025-09-01 09:30:00', 1),
   ('Questionnaire de satisfaction', 'Recueil de l''avis des participants sur un outil ou un service.', 'global', '2025-10-06 14:00:00', 2),
   ('Mesure du temps de réaction', 'Réponse à des stimuli visuels le plus rapidement possible.', 'global', '2025-11-12 10:00:00', 2),
   ('Enregistrement de parole en cabine', 'Lecture de phrases enregistrées en cabine insonorisée.', 'personnel', '2026-01-15 11:00:00', 3),
   ('Test d''écoute au casque', 'Évaluation de la sonie de sons calibrés.', 'personnel', '2026-02-03 15:20:00', 6),
   ('Évaluation d''un tuteur intelligent', 'Séance d''utilisation d''un tuteur suivie d''un questionnaire.', 'personnel', '2026-03-10 09:45:00', 5),
   ('Mesure de l''effort physique', 'Exercice sur ergomètre avec mesure de la fréquence cardiaque.', 'personnel', '2026-04-22 13:00:00', 12),
   ('Lecture à voix haute', 'Lecture de textes courts avec enregistrement audio.', 'personnel', '2026-01-20 16:00:00', 11),
   ('Test de mémoire de travail', 'Tâches d''empan et de mise à jour en mémoire.', 'personnel', '2026-05-04 10:30:00', 10);
 
-- EXPERIMENTATION :
INSERT INTO EXPERIMENTATION (titre, description_experimentation, date_debut, date_fin, duree_session, nombre_sessions, date_creation, statut_experimentation, id_type_retrib, id_modele, id_equipe, id_utilisateur) VALUES
   ('Reconnaissance vocale en milieu bruité', 'Mesure du taux de reconnaissance de la parole avec différents niveaux de bruit.', '2026-11-02', '2026-11-27', 45, 2, '2026-09-15 10:00:00', 'ouverte', 2, 5, 1, 3),
   ('Tuteur intelligent pour l''apprentissage du SQL', 'Évaluation de l''efficacité d''un tuteur intelligent sur des exercices SQL.', '2026-11-03', '2026-12-11', 60, 3, '2026-09-20 14:00:00', 'ouverte', 3, 7, 2, 5),
   ('Perception de la sonie au casque', 'Évaluation de la sonie perçue de sons calibrés.', '2026-11-09', '2026-11-30', 30, 1, '2026-09-28 09:00:00', 'ouverte', 2, 6, 3, 6),
   ('Localisation de sources sonores', 'Identification de la direction de sources sonores en chambre sourde.', '2026-10-01', '2026-10-31', 40, 2, '2026-08-30 11:00:00', 'clôturée', 4, 2, 4, 7),
   ('Suivi oculaire et lecture d''écran', 'Analyse du parcours du regard lors de la lecture d''une page web.', '2026-11-16', '2026-12-18', 30, 1, '2026-10-05 15:00:00', 'ouverte', 1, 1, 1, 4),
   ('Temps de réaction et fatigue', 'Évolution du temps de réaction après un effort physique.', '2026-11-02', '2026-12-04', 20, 3, '2026-09-25 08:30:00', 'ouverte', 2, 4, 9, 12),
   ('Effort perçu en vélo ergométrique', 'Comparaison entre effort perçu et fréquence cardiaque.', '2027-01-11', '2027-02-12', 50, 2, '2026-10-12 16:00:00', 'brouillon', 4, 8, 10, 12),
   ('Mémoire de travail chez les étudiants', 'Mesure de l''empan mnésique et de la mise à jour en mémoire.', '2026-11-05', '2026-11-26', 35, 1, '2026-10-01 10:00:00', 'ouverte', 3, 10, 7, 10),
   ('Prosodie de la lecture à voix haute', 'Analyse de l''intonation lors de la lecture de textes.', '2026-03-02', '2026-04-10', 30, 1, '2026-01-25 09:00:00', 'archivée', 1, 9, 8, 11),
   ('Satisfaction d''un logiciel de statistique', 'Recueil de l''avis des utilisateurs d''un logiciel de statistique.', '2026-11-02', '2026-11-20', 20, 1, '2026-10-08 13:00:00', 'ouverte', 1, 3, 6, 9),
   ('Perception tactile de matériaux', 'Évaluation de la rugosité perçue de différents matériaux.', '2027-01-04', '2027-01-29', 30, 2, '2026-10-15 11:30:00', 'brouillon', 2, NULL, 5, 8),
   ('Compréhension de consignes orales', 'Mesure de la compréhension de consignes enregistrées.', '2026-09-14', '2026-10-16', 25, 1, '2026-08-28 10:00:00', 'clôturée', 3, NULL, 2, 3);
 
-- DOCUMENT
INSERT INTO DOCUMENT (nom_document, type_document, chemin_fichier, id_experimentation) VALUES
   ('Protocole reconnaissance vocale', 'protocole', '/documents/exp1/protocole.pdf', 1),
   ('Fiche de consentement reconnaissance vocale', 'fiche de consentement', '/documents/exp1/consentement.pdf', 1),
   ('Protocole tuteur SQL', 'protocole', '/documents/exp2/protocole.pdf', 2),
   ('Questionnaire post-séance tuteur SQL', 'questionnaire', '/documents/exp2/questionnaire.pdf', 2),
   ('Protocole sonie', 'protocole', '/documents/exp3/protocole.pdf', 3),
   ('Fiche de consentement localisation sonore', 'fiche de consentement', '/documents/exp4/consentement.pdf', 4),
   ('Protocole oculométrie', 'protocole', '/documents/exp5/protocole.pdf', 5),
   ('Consignes de sécurité effort physique', 'autre', '/documents/exp6/consignes_securite.pdf', 6),
   ('Questionnaire mémoire de travail', 'questionnaire', '/documents/exp8/questionnaire.pdf', 8),
   ('Textes de lecture', 'autre', '/documents/exp9/textes.pdf', 9),
   ('Questionnaire de satisfaction', 'questionnaire', '/documents/exp10/questionnaire.pdf', 10),
   ('Protocole consignes orales', 'protocole', '/documents/exp12/protocole.pdf', 12);
 
-- CRENEAU :
INSERT INTO CRENEAU (date_heure_debut, date_heure_fin, capacite_maximale, id_experimentation) VALUES
   ('2026-11-02 09:00:00', '2026-11-02 09:45:00', 4, 1),
   ('2026-11-02 10:00:00', '2026-11-02 10:45:00', 4, 1),
   ('2026-11-04 14:00:00', '2026-11-04 14:45:00', 4, 1),
   ('2026-11-03 14:00:00', '2026-11-03 15:00:00', 10, 2),
   ('2026-11-10 14:00:00', '2026-11-10 15:00:00', 10, 2),
   ('2026-11-09 10:00:00', '2026-11-09 10:30:00', 2, 3),
   ('2026-11-09 11:00:00', '2026-11-09 11:30:00', 2, 3),
   ('2026-10-05 09:00:00', '2026-10-05 09:40:00', 3, 4),
   ('2026-10-12 09:00:00', '2026-10-12 09:40:00', 3, 4),
   ('2026-11-16 09:00:00', '2026-11-16 09:30:00', 1, 5),
   ('2026-11-02 16:00:00', '2026-11-02 16:20:00', 5, 6),
   ('2026-11-09 16:00:00', '2026-11-09 16:20:00', 5, 6),
   ('2026-11-05 13:30:00', '2026-11-05 14:05:00', 6, 8),
   ('2026-03-10 10:00:00', '2026-03-10 10:30:00', 2, 9),
   ('2026-11-02 11:00:00', '2026-11-02 11:20:00', 8, 10),
   ('2026-09-21 14:00:00', '2026-09-21 14:25:00', 4, 12);
 
-- INSCRIPTION :
INSERT INTO INSCRIPTION (date_inscription, date_consentement, statut_inscription, date_completion_questionnaire, id_experimentation, id_utilisateur) VALUES
   ('2026-10-10 18:20:00', '2026-10-10 18:19:00', 'validée', NULL, 1, 13),
   ('2026-10-11 09:05:00', '2026-10-11 09:04:00', 'validée', NULL, 1, 14),
   ('2026-10-12 12:40:00', '2026-10-12 12:39:00', 'validée', NULL, 2, 15),
   ('2026-10-18 21:10:00', '2026-10-18 21:09:00', 'en attente', NULL, 3, 16),
   ('2026-09-22 10:00:00', '2026-09-22 09:58:00', 'validée', '2026-10-12 10:05:00', 4, 17),
   ('2026-09-23 14:30:00', '2026-09-23 14:29:00', 'validée', '2026-10-12 09:50:00', 4, 18),
   ('2026-10-14 08:15:00', '2026-10-14 08:14:00', 'refusée', NULL, 6, 19),
   ('2026-10-14 17:45:00', '2026-10-14 17:44:00', 'validée', NULL, 6, 20),
   ('2026-10-16 11:00:00', '2026-10-16 10:59:00', 'validée', NULL, 8, 21),
   ('2026-10-17 19:30:00', '2026-10-17 19:29:00', 'validée', NULL, 10, 22),
   ('2026-02-18 16:00:00', '2026-02-18 15:59:00', 'validée', '2026-03-10 10:40:00', 9, 23),
   ('2026-09-08 13:20:00', '2026-09-08 13:19:00', 'validée', '2026-09-21 14:35:00', 12, 24),
   ('2026-10-19 10:00:00', '2026-10-19 09:59:00', 'validée', NULL, 3, 5),
   ('2026-10-15 20:00:00', '2026-10-15 19:58:00', 'validée', NULL, 6, 13);
 
-- PART_CRENEAU : 
INSERT INTO PART_CRENEAU (statut_choix, id_creneau, id_inscription) VALUES
   ('validé', 1, 1),
   ('validé', 2, 2),
   ('validé', 4, 3),
   ('choisi', 5, 3),
   ('présent', 8, 5),
   ('présent', 9, 5),
   ('absent', 8, 6),
   ('présent', 9, 6),
   ('validé', 11, 8),
   ('choisi', 13, 9),
   ('validé', 15, 10),
   ('présent', 14, 11),
   ('présent', 16, 12),
   ('validé', 6, 13),
   ('choisi', 11, 14);
 
-- NOTIFICATION
INSERT INTO NOTIFICATION (message, date_envoi) VALUES
   ('Votre inscription à « Reconnaissance vocale en milieu bruité » a été validée.', '2026-10-12 09:00:00'),
   ('Votre inscription à « Temps de réaction et fatigue » a été refusée.', '2026-10-15 10:00:00'),
   ('Votre créneau du 02/11/2026 à 16h00 est confirmé.', '2026-10-16 08:30:00'),
   ('Rappel : votre session de localisation sonore a lieu demain à 9h00.', '2026-10-04 09:00:00'),
   ('Nouvelle expérimentation ouverte : « Mémoire de travail chez les étudiants ».', '2026-10-02 12:00:00'),
   ('Merci pour votre participation à l''expérimentation « Localisation de sources sonores ».', '2026-10-13 11:00:00'),
   ('Votre demande de suppression de données a été traitée.', '2026-09-25 10:15:00'),
   ('Une nouvelle inscription est en attente de validation.', '2026-10-18 21:11:00'),
   ('Maintenance de la plateforme prévue le 25/10/2026 de 18h à 20h.', '2026-10-19 14:00:00'),
   ('Votre inscription à « Tuteur intelligent pour l''apprentissage du SQL » a été validée.', '2026-10-13 08:00:00');
 
-- RECEVOIR : 
INSERT INTO RECEVOIR (id_utilisateur, id_notification, date_lecture, est_lu) VALUES
   (13, 1, '2026-10-12 12:30:00', 1),
   (14, 1, NULL, 0),
   (19, 2, '2026-10-15 18:02:00', 1),
   (20, 3, '2026-10-16 19:00:00', 1),
   (13, 3, NULL, 0),
   (17, 4, '2026-10-04 10:15:00', 1),
   (18, 4, '2026-10-04 20:40:00', 1),
   (21, 5, '2026-10-03 08:00:00', 1),
   (22, 5, NULL, 0),
   (23, 5, NULL, 0),
   (17, 6, NULL, 0),
   (18, 6, '2026-10-13 18:30:00', 1),
   (24, 7, NULL, 0),
   (6, 8, '2026-10-19 08:45:00', 1),
   (1, 9, '2026-10-19 14:05:00', 1),
   (2, 9, NULL, 0),
   (3, 9, '2026-10-19 15:30:00', 1),
   (15, 10, '2026-10-13 12:00:00', 1);
 
-- PARAMETRE
INSERT INTO PARAMETRE (cle, valeur) VALUES
   ('nom_application', 'Gestion des expérimentations'),
   ('langue_defaut', 'fr'),
   ('url_limesurvey', 'https://enquetes.univ-lemans.fr'),
   ('email_contact', 'experimentations@univ-lemans.fr'),
   ('delai_annulation_heures', '24'),
   ('nb_max_inscriptions_simultanees', '5'),
   ('duree_session_defaut_minutes', '30'),
   ('taille_max_document_mo', '10'),
   ('duree_conservation_journal_jours', '365'),
   ('validation_inscription_defaut', '1');
 
-- DEMANDE_SUPPRESSION : 
INSERT INTO DEMANDE_SUPPRESSION (date_demande, statut_demande, id_utilisateur_administrateur, id_utilisateur_demandeur) VALUES
   ('2026-09-24 17:00:00', 'traitée', 1, 24),
   ('2026-10-15 09:30:00', 'en attente', NULL, 16),
   ('2026-09-30 11:00:00', 'rejetée', 2, 19),
   ('2026-10-16 14:10:00', 'en attente', NULL, 22),
   ('2026-10-01 08:45:00', 'rejetée', 1, 15),
   ('2026-10-17 20:20:00', 'en attente', NULL, 23),
   ('2026-10-03 16:00:00', 'rejetée', 2, 14),
   ('2026-10-18 10:05:00', 'en attente', NULL, 21),
   ('2026-10-06 13:40:00', 'rejetée', 1, 12),
   ('2026-10-19 07:55:00', 'en attente', NULL, 20);
 
-- JOURNAL : 
INSERT INTO JOURNAL (adresse_ip, date_debut_connexion, date_fin_connexion, erreurs_connexion, id_utilisateur) VALUES
   ('192.168.1.24', '2026-10-19 08:55:00', '2026-10-19 09:40:00', NULL, 1),
   ('10.12.0.15', '2026-10-19 09:02:00', '2026-10-19 10:15:00', NULL, 3),
   ('172.16.4.8', '2026-10-19 10:20:00', NULL, 'Mot de passe incorrect', 13),
   ('82.64.120.33', '2026-10-19 10:21:00', NULL, 'Identifiant inconnu', NULL),
   ('172.16.4.8', '2026-10-19 10:22:00', '2026-10-19 10:48:00', NULL, 13),
   ('2a01:cb08:8a2:1500::1c', '2026-10-19 11:05:00', '2026-10-19 11:30:00', NULL, 15),
   ('90.112.45.201', '2026-10-19 14:00:00', '2026-10-19 14:20:00', NULL, 2),
   ('10.12.0.42', '2026-10-19 15:10:00', '2026-10-19 16:45:00', NULL, 6),
   ('185.22.91.7', '2026-10-19 22:41:00', NULL, 'Identifiant inconnu', NULL),
   ('86.245.12.90', '2026-10-20 08:30:00', NULL, 'Compte désactivé', 12),
   ('10.12.0.15', '2026-10-20 09:00:00', '2026-10-20 09:25:00', NULL, 5),
   ('192.168.1.24', '2026-10-20 13:50:00', NULL, NULL, 1);


/* ######################## RÔLE : PARTICIPANT ######################### */

/* ---------------------------------------------------------
   Commande P1 : v_experimentations_ouvertes
   Objectif :
     Afficher au participant les expérimentations aux quelles il peut
     s'inscrire (statut "ouverte"), avec leur rétribution, l'équipe,
     le laboratoire, le responsable et le nombre de créneaux futurs
     encore disponibles
   Fonctionnement :
     - Jointures vers type de rétribution, équipe, laboratoire et responsable
     - Sous-requête : compte les créneaux à venir dont la capacité n'est
       pas atteinte (choix actifs = choisi, validé, présent)
   --------------------------------------------------------- */
CREATE OR REPLACE VIEW v_experimentations_ouvertes AS
SELECT e.id_experimentation,
       e.titre,
       e.description_experimentation,
       e.date_debut,
       e.date_fin,
       e.duree_session,
       e.nombre_sessions,
       tr.libelle_retrib,
       eq.nom_equipe,
       l.nom_labo,
       CONCAT(u.prenom, ' ', u.nom) AS responsable,
       (SELECT COUNT(*)
        FROM CRENEAU c
        WHERE c.id_experimentation = e.id_experimentation
          AND c.date_heure_debut > NOW()
          AND c.capacite_maximale > (SELECT COUNT(*)
                                     FROM PART_CRENEAU pc
                                     WHERE pc.id_creneau = c.id_creneau
                                       AND pc.statut_choix IN ('choisi', 'validé', 'présent'))
       ) AS nb_creneaux_disponibles
FROM EXPERIMENTATION e
JOIN TYPE_RETRIBUTION tr ON tr.id_type_retrib = e.id_type_retrib
JOIN EQUIPE eq ON eq.id_equipe = e.id_equipe
JOIN LABORATOIRE l ON l.id_labo = eq.id_labo
JOIN UTILISATEUR u ON u.id_utilisateur = e.id_utilisateur
WHERE e.statut_experimentation = 'ouverte';

/* ---------------------------------------------------------
   Commande P2 : v_inscriptions_participant
   Objectif :
     Afficher à un participant toutes ses inscriptions, leur statut,
     l'état du questionnaire et les créneaux choisis avec leur statut
   Fonctionnement :
     - LEFT JOIN sur PART_CRENEAU / CRENEAU : une inscription sans créneau
       reste affichée (colonnes du créneau à NULL).
     - id_utilisateur permet à l'IHM de filtrer sur le participant connecté
   --------------------------------------------------------- */

CREATE OR REPLACE VIEW v_inscriptions_participant AS
SELECT i.id_utilisateur,
       i.id_inscription,
       e.titre,
       i.statut_inscription,
       CASE WHEN i.date_completion_questionnaire IS NULL THEN 'à remplir' ELSE 'rempli' END AS questionnaire,
       c.date_heure_debut,
       c.date_heure_fin,
       pc.statut_choix
FROM INSCRIPTION i
JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
LEFT JOIN PART_CRENEAU pc ON pc.id_inscription = i.id_inscription
LEFT JOIN CRENEAU c ON c.id_creneau = pc.id_creneau;

/* ---------------------------------------------------------
   Commande P3 : v_notifications_non_lues
   Objectif :
     Afficher à un utilisateur ses notifications non lues
   Fonctionnement :
     - RECEVOIR enregistre la lecture par destinataire : on garde est_lu = 0.
     - id_utilisateur permet à l'IHM de filtrer sur l'utilisateur connecté
   --------------------------------------------------------- */

CREATE OR REPLACE VIEW v_notifications_non_lues AS
SELECT r.id_utilisateur,
       n.id_notification,
       n.message,
       n.date_envoi
FROM RECEVOIR r
JOIN NOTIFICATION n ON n.id_notification = r.id_notification
WHERE r.est_lu = 0;

/* ---------------------------------------------------------
   Commande P4 (PROCÉDURE STOCKÉE) : ps_s_inscrire
   Objectif :
     Permettre à un participant de s'inscrire à une expérimentation
     en protégeant l'intégrité des données
   Fonctionnement :
     1. L'utilisateur doit exister, avoir un compte actif et le rôle
        "Participant"
     2. Son profil doit être complet : date de naissance, genre, lunettes
     3. L'expérimentation doit exister et être "ouverte"
     4. Le consentement doit être donné
     5. Un enseignant-chercheur ne peut pas s'inscrire à sa propre
        expérimentation
     5 bis. Le participant doit respecter les restrictions de
        l'expérimentation (genre, lunettes, langue ; NULL = pas de restriction)
     6. Pas de double inscription à la même expérimentation
     7. Le nombre d'inscriptions en cours (en attente / validée sur des
        expérimentations ouvertes) ne doit pas dépasser le paramètre
        "nb_max_inscriptions_simultanees"
     8. Dans une transaction : enregistre l'inscription (statut "en attente"
        par défaut, date de consentement = maintenant), prévient le
        responsable par une notification, et renvoie l'identifiant
   Paramètres :
     p_id_utilisateur, p_id_experimentation, p_consentement (1 = accepté)
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_s_inscrire;
DELIMITER $$
CREATE PROCEDURE ps_s_inscrire(IN p_id_utilisateur INT,
                               IN p_id_experimentation INT,
                               IN p_consentement TINYINT)
BEGIN
    DECLARE v_statut_compte VARCHAR(20);
    DECLARE v_statut_exp VARCHAR(20);
    DECLARE v_id_responsable INT;
    DECLARE v_titre VARCHAR(150);
    DECLARE v_genre_requis VARCHAR(20);
    DECLARE v_lunettes_requises TINYINT(1);
    DECLARE v_id_langue_requise INT;
    DECLARE v_genre VARCHAR(20);
    DECLARE v_lunettes TINYINT(1);
    DECLARE v_nom_participant VARCHAR(101);
    DECLARE v_valeur VARCHAR(255);
    DECLARE v_nb_max INT;
    DECLARE v_nb_en_cours INT;
    DECLARE v_id_inscription INT;
    DECLARE v_id_notification INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT statut_compte, genre, porte_lunettes, CONCAT(prenom, ' ', nom)
    INTO v_statut_compte, v_genre, v_lunettes, v_nom_participant
    FROM UTILISATEUR
    WHERE id_utilisateur = p_id_utilisateur;

    IF v_statut_compte IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inexistant.';
    END IF;

    IF v_statut_compte <> 'actif' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le compte utilisateur est désactivé.';
    END IF;

    IF NOT EXISTS (SELECT 1
                   FROM POSSEDER p
                   JOIN ROLE r ON r.id_role = p.id_role
                   WHERE p.id_utilisateur = p_id_utilisateur
                     AND r.libelle_role = 'Participant') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cet utilisateur n''a pas le rôle Participant.';
    END IF;

    IF EXISTS (SELECT 1 FROM UTILISATEUR
               WHERE id_utilisateur = p_id_utilisateur
                 AND (date_naissance IS NULL OR genre IS NULL OR porte_lunettes IS NULL)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le profil doit être complété (date de naissance, genre, lunettes).';
    END IF;

    SELECT statut_experimentation, id_utilisateur, titre,
           genre_requis, lunettes_requises, id_langue_requise
    INTO v_statut_exp, v_id_responsable, v_titre,
         v_genre_requis, v_lunettes_requises, v_id_langue_requise
    FROM EXPERIMENTATION
    WHERE id_experimentation = p_id_experimentation;

    IF v_statut_exp IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Expérimentation inexistante.';
    END IF;

    IF v_statut_exp <> 'ouverte' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Les inscriptions ne sont pas ouvertes pour cette expérimentation.';
    END IF;

    IF p_consentement IS NULL OR p_consentement = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le consentement est obligatoire pour s''inscrire.';
    END IF;

    IF v_id_responsable = p_id_utilisateur THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un responsable ne peut pas s''inscrire à sa propre expérimentation.';
    END IF;

    -- restrictions fixées par l'enseignant (NULL = pas de restriction)
    IF v_genre_requis IS NOT NULL AND v_genre <> v_genre_requis THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vous ne correspondez pas aux critères de cette expérimentation (genre).';
    END IF;

    IF v_lunettes_requises IS NOT NULL AND v_lunettes <> v_lunettes_requises THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vous ne correspondez pas aux critères de cette expérimentation (lunettes).';
    END IF;

    IF v_id_langue_requise IS NOT NULL
       AND NOT EXISTS (SELECT 1 FROM PARLER
                       WHERE id_utilisateur = p_id_utilisateur
                         AND id_langue = v_id_langue_requise) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vous ne correspondez pas aux critères de cette expérimentation (langue).';
    END IF;

    IF EXISTS (SELECT 1 FROM INSCRIPTION
               WHERE id_utilisateur = p_id_utilisateur
                 AND id_experimentation = p_id_experimentation) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vous êtes déjà inscrit à cette expérimentation.';
    END IF;

    SELECT valeur INTO v_valeur
    FROM PARAMETRE
    WHERE cle = 'nb_max_inscriptions_simultanees';

    IF v_valeur REGEXP '^[0-9]+$' THEN
        SET v_nb_max = CAST(v_valeur AS UNSIGNED);
    END IF;

    SELECT COUNT(*) INTO v_nb_en_cours
    FROM INSCRIPTION i
    JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
    WHERE i.id_utilisateur = p_id_utilisateur
      AND i.statut_inscription IN ('en attente', 'validée')
      AND e.statut_experimentation = 'ouverte';

    IF v_nb_max IS NOT NULL AND v_nb_en_cours >= v_nb_max THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le nombre maximal d''inscriptions simultanées est atteint.';
    END IF;

    START TRANSACTION;

        INSERT INTO INSCRIPTION (date_consentement, id_experimentation, id_utilisateur)
        VALUES (NOW(), p_id_experimentation, p_id_utilisateur);

        SET v_id_inscription = LAST_INSERT_ID();

        -- le responsable est prévenu qu'une demande attend sa validation
        INSERT INTO NOTIFICATION (message)
        VALUES (CONCAT('Nouvelle demande d''inscription de ', v_nom_participant, ' à "', v_titre, '".'));

        SET v_id_notification = LAST_INSERT_ID();

        INSERT INTO RECEVOIR (id_utilisateur, id_notification, est_lu)
        VALUES (v_id_responsable, v_id_notification, 0);

    COMMIT;

    SELECT v_id_inscription AS id_inscription,
           'Inscription enregistrée (en attente de validation).' AS message;
END$$
DELIMITER ;

/* ---------------------------------------------------------
   Commande P5 (PROCÉDURE STOCKÉE) : ps_choisir_creneau
   Objectif :
     Permettre à un participant de choisir un créneau d'une
     expérimentation à laquelle il est inscrit, en protégeant
     l'intégrité des données
   Fonctionnement :
     1. Récupère l'inscription : elle doit exister et être "validée"
     2. L'expérimentation doit être "ouverte"
     3. Récupère le créneau : il doit exister et appartenir à la même
        expérimentation que l'inscription
     4. Refuse un créneau déjà commencé ou passé
     5. Refuse si le participant a déjà ce créneau (sauf s'il l'avait
        annulé : il peut alors le reprendre)
     6. Refuse si le participant a déjà réservé autant de créneaux que
        le nombre de sessions de l'expérimentation
        (choix comptés : choisi, validé, présent, absent)
     7. Refuse si la capacité maximale du créneau est atteinte
     8. Refuse si le créneau chevauche un autre créneau déjà choisi
        par le même participant, même dans une autre expérimentation
        Deux créneaux se chevauchent si l'un commence avant la fin de l'autre :
        debut_existant < fin_nouveau ET fin_existant > debut_nouveau
        Seuls les choix encore actifs (choisi, validé, présent) sont comptés
     9. Enregistre le choix avec le statut "choisi" : nouvelle ligne,
        ou mise à jour de la ligne "annulé" si le créneau est repris
        (PART_CRENEAU n'accepte qu'une ligne par inscription et par créneau)
   Paramètres :
     p_id_inscription : inscription du participant
     p_id_creneau : créneau souhaité
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_choisir_creneau;
DELIMITER $$
CREATE PROCEDURE ps_choisir_creneau(IN p_id_inscription INT,
                                    IN p_id_creneau INT)
BEGIN
    DECLARE v_id_utilisateur INT;
    DECLARE v_id_exp_inscription INT;
    DECLARE v_statut_inscription VARCHAR(20);
    DECLARE v_statut_exp VARCHAR(20);
    DECLARE v_nombre_sessions INT;
    DECLARE v_id_exp_creneau INT;
    DECLARE v_debut DATETIME;
    DECLARE v_fin DATETIME;
    DECLARE v_capacite INT;
    DECLARE v_statut_existant VARCHAR(20);

    SELECT i.id_utilisateur, i.id_experimentation, i.statut_inscription,
           e.statut_experimentation, e.nombre_sessions
    INTO v_id_utilisateur, v_id_exp_inscription, v_statut_inscription,
         v_statut_exp, v_nombre_sessions
    FROM INSCRIPTION i
    JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
    WHERE i.id_inscription = p_id_inscription;

    IF v_id_utilisateur IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inscription inexistante.';
    END IF;

    IF v_statut_inscription <> 'validée' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''inscription doit être validée pour choisir un créneau.';
    END IF;

    IF v_statut_exp <> 'ouverte' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette expérimentation n''est plus ouverte.';
    END IF;

    SELECT id_experimentation, date_heure_debut, date_heure_fin, capacite_maximale
    INTO v_id_exp_creneau, v_debut, v_fin, v_capacite
    FROM CRENEAU
    WHERE id_creneau = p_id_creneau;

    IF v_id_exp_creneau IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Créneau inexistant.';
    END IF;

    IF v_id_exp_creneau <> v_id_exp_inscription THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce créneau n''appartient pas à l''expérimentation de l''inscription.';
    END IF;

    IF v_debut <= NOW() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce créneau est déjà passé.';
    END IF;

    SELECT statut_choix INTO v_statut_existant
    FROM PART_CRENEAU
    WHERE id_inscription = p_id_inscription AND id_creneau = p_id_creneau;

    IF v_statut_existant IS NOT NULL AND v_statut_existant <> 'annulé' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce créneau a déjà été choisi.';
    END IF;

    IF (SELECT COUNT(*) FROM PART_CRENEAU
        WHERE id_inscription = p_id_inscription
          AND statut_choix IN ('choisi', 'validé', 'présent', 'absent')) >= v_nombre_sessions THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vous avez déjà réservé toutes les séances de cette expérimentation.';
    END IF;

    IF (SELECT COUNT(*) FROM PART_CRENEAU
        WHERE id_creneau = p_id_creneau
          AND statut_choix IN ('choisi', 'validé', 'présent')) >= v_capacite THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La capacité maximale de ce créneau est atteinte.';
    END IF;

    IF EXISTS (SELECT 1
               FROM PART_CRENEAU pc
               JOIN INSCRIPTION i ON i.id_inscription = pc.id_inscription
               JOIN CRENEAU c ON c.id_creneau = pc.id_creneau
               WHERE i.id_utilisateur = v_id_utilisateur
                 AND pc.statut_choix IN ('choisi', 'validé', 'présent')
                 AND c.date_heure_debut < v_fin
                 AND c.date_heure_fin > v_debut) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce créneau chevauche un autre créneau déjà choisi par le participant.';
    END IF;

    IF v_statut_existant = 'annulé' THEN
        UPDATE PART_CRENEAU
        SET statut_choix = 'choisi'
        WHERE id_inscription = p_id_inscription
          AND id_creneau = p_id_creneau;
    ELSE
        INSERT INTO PART_CRENEAU (statut_choix, id_creneau, id_inscription)
        VALUES ('choisi', p_id_creneau, p_id_inscription);
    END IF;

    SELECT 'Créneau choisi avec succès.' AS message;
END$$
DELIMITER ;

/* ---------------------------------------------------------
   Commande P6 (PROCÉDURE STOCKÉE) : ps_annuler_creneau
   Objectif :
     Permettre à un participant d'annuler un de ses créneaux, tant que
     le délai d'annulation fixé par l'administrateur est respecté
   Fonctionnement :
     1. Le choix (inscription + créneau) doit exister ET appartenir
        à l'utilisateur qui demande l'annulation
     2. Seuls les choix "choisi" ou "validé" peuvent être annulés
        (pas un créneau déjà passé : présent / absent, ni déjà annulé)
     3. Le créneau doit commencer dans plus de X heures, X étant le
        paramètre "delai_annulation_heures" (24h si absent)
     4. Passe le statut du choix à "annulé" : la place est libérée car
        les comptages de capacité ignorent les choix annulés
   Paramètres :
     p_id_utilisateur, p_id_inscription, p_id_creneau
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_annuler_creneau;
DELIMITER $$
CREATE PROCEDURE ps_annuler_creneau(IN p_id_utilisateur INT,
                                    IN p_id_inscription INT,
                                    IN p_id_creneau INT)
BEGIN
    DECLARE v_statut_choix VARCHAR(20);
    DECLARE v_debut DATETIME;
    DECLARE v_delai_heures INT;
    DECLARE v_valeur VARCHAR(255);

    SELECT pc.statut_choix, c.date_heure_debut
    INTO v_statut_choix, v_debut
    FROM PART_CRENEAU pc
    JOIN INSCRIPTION i ON i.id_inscription = pc.id_inscription
    JOIN CRENEAU c ON c.id_creneau = pc.id_creneau
    WHERE pc.id_inscription = p_id_inscription
      AND pc.id_creneau = p_id_creneau
      AND i.id_utilisateur = p_id_utilisateur;

    IF v_statut_choix IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Choix de créneau inexistant ou n''appartenant pas à ce participant.';
    END IF;

    IF v_statut_choix NOT IN ('choisi', 'validé') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul un créneau "choisi" ou "validé" peut être annulé.';
    END IF;

    SELECT valeur INTO v_valeur
    FROM PARAMETRE
    WHERE cle = 'delai_annulation_heures';

    IF v_valeur REGEXP '^[0-9]+$' THEN
        SET v_delai_heures = CAST(v_valeur AS UNSIGNED);
    ELSE
        SET v_delai_heures = 24;
    END IF;

    IF TIMESTAMPDIFF(MINUTE, NOW(), v_debut) < v_delai_heures * 60 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le délai d''annulation est dépassé pour ce créneau.';
    END IF;

    UPDATE PART_CRENEAU
    SET statut_choix = 'annulé'
    WHERE id_inscription = p_id_inscription
      AND id_creneau = p_id_creneau;

    SELECT 'Créneau annulé avec succès.' AS message;
END$$
DELIMITER ;

/* -----------------
   TESTS PARTICIPANT
   ----------------- */
-- P1 : expérimentations ouvertes


-- P4 OK : Hugo (14) s'inscrit à l'expérimentation 5 (renvoie l'id de l'inscription)

-- P4 KO : double inscription
-- CALL ps_s_inscrire(14, 5, 1);
--   Erreur attendue : Vous êtes déjà inscrit à cette expérimentation.
-- P4 KO : l'enseignant-chercheur 5 est responsable de l'expérimentation 2
-- CALL ps_s_inscrire(5, 2, 1);
--   Erreur attendue : Un responsable ne peut pas s'inscrire à sa propre expérimentation.
-- P4 KO : sans consentement
-- CALL ps_s_inscrire(15, 3, 0);
--   Erreur attendue : Le consentement est obligatoire pour s'inscrire.

-- P5 OK : l'inscription 2 (validée, exp. 1) choisit le créneau 3

-- P5 KO : créneau déjà choisi
-- CALL ps_choisir_creneau(2, 3);
--   Erreur attendue : Ce créneau a déjà été choisi.
-- P5 KO : inscription non validée (inscription 4 en attente)
-- CALL ps_choisir_creneau(4, 6);
--   Erreur attendue : L'inscription doit être validée pour choisir un créneau.
-- P5 KO : créneau déjà passé (créneau 8 du 05/10/2026, inscription 5)
-- CALL ps_choisir_creneau(5, 8);
--   Erreur attendue : Ce créneau est déjà passé.

-- P6 OK : annulation du créneau 3 (le 04/11/2026 est à plus de 24 h)

-- P6 KO : ce choix n'appartient pas à l'utilisateur 15
-- CALL ps_annuler_creneau(15, 2, 3);
--   Erreur attendue : Choix de créneau inexistant ou n'appartenant pas à ce participant.

-- P2 et P3






/* ##################### RÔLE : ENSEIGNANT-CHERCHEUR ################### */

/* ---------------------------------------------------------
   Commande E1 (VUE) : v_inscriptions_experimentation
   Objectif :
     Afficher au responsable les inscrits à ses expérimentations : statut,
     consentement, questionnaire et profil utile à l'étude
     (âge, genre, lunettes, langues parlées)
   Fonctionnement :
     - id_responsable permet à l'IHM de filtrer :
       WHERE id_responsable = <enseignant connecté>
     - L'âge est calculé à partir de la date de naissance (TIMESTAMPDIFF
       tient compte de l'anniversaire) ; les langues sont regroupées
       avec GROUP_CONCAT
     - Les comptes anonymisés apparaissent comme "Anonyme"
   --------------------------------------------------------- */
CREATE OR REPLACE VIEW v_inscriptions_experimentation AS
SELECT e.id_utilisateur AS id_responsable,
       e.id_experimentation,
       e.titre,
       i.id_inscription,
       i.date_inscription,
       i.statut_inscription,
       i.date_consentement,
       i.date_completion_questionnaire,
       u.id_utilisateur AS id_participant,
       u.nom,
       u.prenom,
       TIMESTAMPDIFF(YEAR, u.date_naissance, CURDATE()) AS age,
       u.genre,
       u.porte_lunettes,
       (SELECT GROUP_CONCAT(l.libelle_langue SEPARATOR ', ')
        FROM PARLER p
        JOIN LANGUE l ON l.id_langue = p.id_langue
        WHERE p.id_utilisateur = u.id_utilisateur) AS langues
FROM EXPERIMENTATION e
JOIN INSCRIPTION i ON i.id_experimentation = e.id_experimentation
JOIN UTILISATEUR u ON u.id_utilisateur = i.id_utilisateur;

/* ---------------------------------------------------------
   Commande E2 (VUE) : v_remplissage_creneaux
   Objectif :
     Afficher au responsable le planning de ses expérimentations avec,
     pour chaque créneau, le nombre de participants et les places restantes
   Fonctionnement :
     - LEFT JOIN sur PART_CRENEAU : un créneau vide est affiché (0 participant)
     - Seuls les choix actifs (choisi, validé, présent) sont comptés,
       comme dans ps_choisir_creneau
     - id_responsable permet à l'IHM de filtrer
   --------------------------------------------------------- */
CREATE OR REPLACE VIEW v_remplissage_creneaux AS
SELECT e.id_utilisateur AS id_responsable,
       e.id_experimentation,
       e.titre,
       c.id_creneau,
       c.date_heure_debut,
       c.date_heure_fin,
       c.capacite_maximale,
       COUNT(CASE WHEN pc.statut_choix IN ('choisi', 'validé', 'présent') THEN 1 END) AS nb_participants,
       c.capacite_maximale
         - COUNT(CASE WHEN pc.statut_choix IN ('choisi', 'validé', 'présent') THEN 1 END) AS places_restantes
FROM EXPERIMENTATION e
JOIN CRENEAU c ON c.id_experimentation = e.id_experimentation
LEFT JOIN PART_CRENEAU pc ON pc.id_creneau = c.id_creneau
GROUP BY e.id_utilisateur, e.id_experimentation, e.titre,
         c.id_creneau, c.date_heure_debut, c.date_heure_fin, c.capacite_maximale;

/* ---------------------------------------------------------
   Commande E3 (VUE) : v_suivi_presences
   Objectif :
     Permettre au responsable de suivre la participation effective à ses
     expérimentations : nombre de présents, d'absents et taux de présence
   Fonctionnement :
     - LEFT JOIN : une expérimentation sans participation apparaît avec 0
     - Le taux = présents / (présents + absents) ; NULLIF évite la division
       par zéro quand aucune session n'a encore eu lieu (taux NULL)
     - id_responsable permet à l'IHM de filtrer
   --------------------------------------------------------- */
CREATE OR REPLACE VIEW v_suivi_presences AS
SELECT e.id_utilisateur AS id_responsable,
       e.id_experimentation,
       e.titre,
       e.statut_experimentation,
       COUNT(CASE WHEN pc.statut_choix = 'présent' THEN 1 END) AS nb_presents,
       COUNT(CASE WHEN pc.statut_choix = 'absent' THEN 1 END) AS nb_absents,
       CAST(100.0 * COUNT(CASE WHEN pc.statut_choix = 'présent' THEN 1 END)
            / NULLIF(COUNT(CASE WHEN pc.statut_choix IN ('présent', 'absent') THEN 1 END), 0)
            AS DECIMAL(5,1)) AS taux_presence
FROM EXPERIMENTATION e
LEFT JOIN INSCRIPTION i ON i.id_experimentation = e.id_experimentation
LEFT JOIN PART_CRENEAU pc ON pc.id_inscription = i.id_inscription
GROUP BY e.id_utilisateur, e.id_experimentation, e.titre, e.statut_experimentation;

/* ---------------------------------------------------------
   Commande E4 (PROCÉDURE STOCKÉE) : ps_creer_experimentation
   Objectif :
     Permettre à un enseignant-chercheur de créer une expérimentation
     (statut "brouillon" automatique)
   Fonctionnement :
     1. L'utilisateur doit être un enseignant-chercheur au compte actif
     2. Il doit appartenir à l'équipe de rattachement
     3. Titre non vide ; dates cohérentes ; durée et nombre de sessions
        strictement positifs
     4. Le type de rétribution doit exister
     5. Si un modèle est fourni, il doit exister et être soit global,
        soit personnel ET créé par cet enseignant-chercheur
     6. Crée l'expérimentation et renvoie son identifiant (le
        statut "brouillon" et la date de création sont les valeurs
        par défaut de la table)
   Paramètres :
     p_id_utilisateur (responsable), p_id_equipe, p_titre, p_description,
     p_date_debut, p_date_fin, p_duree_session (min), p_nombre_sessions,
     p_id_type_retrib, p_id_modele (NULL si aucun modèle)
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_creer_experimentation;
DELIMITER $$
CREATE PROCEDURE ps_creer_experimentation(IN p_id_utilisateur INT,
                                          IN p_id_equipe INT,
                                          IN p_titre VARCHAR(150),
                                          IN p_description TEXT,
                                          IN p_date_debut DATE,
                                          IN p_date_fin DATE,
                                          IN p_duree_session INT,
                                          IN p_nombre_sessions INT,
                                          IN p_id_type_retrib INT,
                                          IN p_id_modele INT)
BEGIN
    DECLARE v_statut_compte VARCHAR(20);
    DECLARE v_type_modele VARCHAR(20);
    DECLARE v_createur_modele INT;

    SELECT statut_compte INTO v_statut_compte
    FROM UTILISATEUR
    WHERE id_utilisateur = p_id_utilisateur;

    IF v_statut_compte IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inexistant.';
    END IF;

    IF v_statut_compte <> 'actif' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le compte utilisateur est désactivé.';
    END IF;

    IF NOT EXISTS (SELECT 1
                   FROM POSSEDER p
                   JOIN ROLE r ON r.id_role = p.id_role
                   WHERE p.id_utilisateur = p_id_utilisateur
                     AND r.libelle_role = 'Enseignant-chercheur') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul un enseignant-chercheur peut créer une expérimentation.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM FAIRE_PARTIE
                   WHERE id_utilisateur = p_id_utilisateur AND id_equipe = p_id_equipe) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vous n''appartenez pas à l''équipe de rattachement indiquée.';
    END IF;

    IF p_titre IS NULL OR TRIM(p_titre) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le titre est obligatoire.';
    END IF;

    IF p_date_fin < p_date_debut THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La date de fin doit être postérieure ou égale à la date de début.';
    END IF;

    IF p_duree_session <= 0 OR p_nombre_sessions <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La durée et le nombre de sessions doivent être strictement positifs.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM TYPE_RETRIBUTION WHERE id_type_retrib = p_id_type_retrib) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Type de rétribution inexistant.';
    END IF;

    IF p_id_modele IS NOT NULL THEN
        SELECT type_modele, id_utilisateur
        INTO v_type_modele, v_createur_modele
        FROM MODELE
        WHERE id_modele = p_id_modele;

        IF v_type_modele IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Modèle inexistant.';
        END IF;

        IF v_type_modele = 'personnel' AND v_createur_modele <> p_id_utilisateur THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce modèle personnel appartient à un autre enseignant-chercheur.';
        END IF;
    END IF;

    INSERT INTO EXPERIMENTATION (titre, description_experimentation, date_debut, date_fin,
                                 duree_session, nombre_sessions, id_type_retrib,
                                 id_modele, id_equipe, id_utilisateur)
    VALUES (p_titre, p_description, p_date_debut, p_date_fin,
            p_duree_session, p_nombre_sessions, p_id_type_retrib,
            p_id_modele, p_id_equipe, p_id_utilisateur);

    SELECT LAST_INSERT_ID() AS id_experimentation,
           'Expérimentation créée au statut "brouillon".' AS message;
END$$
DELIMITER ;

/* ---------------------------------------------------------
   Commande E5 (PROCÉDURE STOCKÉE) : ps_ajouter_creneau
   Objectif :
     Permettre au responsable d'une expérimentation d'y ajouter un créneau
     cohérent avec la configuration de l'expérimentation
   Fonctionnement :
     1. L'expérimentation doit exister et l'utilisateur en être le responsable
     2. Elle doit être en "brouillon" ou "ouverte" (pas clôturée/archivée)
     3. La capacité doit être strictement positive
     4. L'heure de fin est calculée automatiquement :
        début + durée de session de l'expérimentation
     5. Le créneau doit être compris dans la période de l'expérimentation
        (date de début <= jour du créneau <= date de fin)
     6. Refuse un doublon (même heure de début dans la même expérimentation)
     7. Insère le créneau et renvoie son identifiant
   Paramètres :
     p_id_utilisateur, p_id_experimentation, p_date_heure_debut, p_capacite
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_ajouter_creneau;
DELIMITER $$
CREATE PROCEDURE ps_ajouter_creneau(IN p_id_utilisateur INT,
                                    IN p_id_experimentation INT,
                                    IN p_date_heure_debut DATETIME,
                                    IN p_capacite INT)
BEGIN
    DECLARE v_id_responsable INT;
    DECLARE v_statut VARCHAR(20);
    DECLARE v_duree INT;
    DECLARE v_date_debut DATE;
    DECLARE v_date_fin DATE;
    DECLARE v_date_heure_fin DATETIME;

    SELECT id_utilisateur, statut_experimentation, duree_session, date_debut, date_fin
    INTO v_id_responsable, v_statut, v_duree, v_date_debut, v_date_fin
    FROM EXPERIMENTATION
    WHERE id_experimentation = p_id_experimentation;

    IF v_id_responsable IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Expérimentation inexistante.';
    END IF;

    IF v_id_responsable <> p_id_utilisateur THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul le responsable de l''expérimentation peut ajouter un créneau.';
    END IF;

    IF v_statut NOT IN ('brouillon', 'ouverte') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Impossible d''ajouter un créneau à une expérimentation clôturée ou archivée.';
    END IF;

    IF p_capacite IS NULL OR p_capacite <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La capacité doit être strictement positive.';
    END IF;

    SET v_date_heure_fin = DATE_ADD(p_date_heure_debut, INTERVAL v_duree MINUTE);

    IF DATE(p_date_heure_debut) < v_date_debut
       OR DATE(v_date_heure_fin) > v_date_fin THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le créneau doit être compris dans la période de l''expérimentation.';
    END IF;

    IF EXISTS (SELECT 1 FROM CRENEAU
               WHERE id_experimentation = p_id_experimentation
                 AND date_heure_debut = p_date_heure_debut) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un créneau existe déjà à cette heure pour cette expérimentation.';
    END IF;

    INSERT INTO CRENEAU (date_heure_debut, date_heure_fin, capacite_maximale, id_experimentation)
    VALUES (p_date_heure_debut, v_date_heure_fin, p_capacite, p_id_experimentation);

    -- Retourne l'identifiant (ID auto-incrémenté) du créneau qui vient d'être inséré
    SELECT LAST_INSERT_ID() AS id_creneau, 'Créneau ajouté avec succès.' AS message;
END$$
DELIMITER ;

/* ---------------------------------------------------------
   Commande E6 (PROCÉDURE STOCKÉE) : ps_valider_inscription
   Objectif :
     Permettre au responsable d'une expérimentation de valider ou refuser
     une inscription en attente, et de prévenir le participant
   Fonctionnement :
     1. L'inscription doit exister et concerner une expérimentation dont
        l'utilisateur est le responsable.
     2. La décision doit être "validée" ou "refusée"
     3. L'inscription doit être "en attente" (une décision n'est pas
        modifiable).
     4. Dans UNE transaction (tout ou rien) :
          - met à jour le statut de l'inscription ;
          - crée une notification ;
          - l'envoie au participant (RECEVOIR, non lue).
        En cas d'erreur SQL, le gestionnaire (HANDLER) annule la
        transaction (ROLLBACK) puis renvoie l'erreur (RESIGNAL)
   Paramètres :
     p_id_inscription, p_id_utilisateur (responsable), p_decision
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_valider_inscription;
DELIMITER $$
CREATE PROCEDURE ps_valider_inscription(IN p_id_inscription INT,
                                        IN p_id_utilisateur INT,
                                        IN p_decision VARCHAR(20))
BEGIN
    DECLARE v_statut VARCHAR(20);
    DECLARE v_id_participant INT;
    DECLARE v_id_responsable INT;
    DECLARE v_titre VARCHAR(150);
    DECLARE v_id_notification INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT i.statut_inscription, i.id_utilisateur, e.id_utilisateur, e.titre
    INTO v_statut, v_id_participant, v_id_responsable, v_titre
    FROM INSCRIPTION i
    JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
    WHERE i.id_inscription = p_id_inscription;

    IF v_id_participant IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inscription inexistante.';
    END IF;

    IF v_id_responsable <> p_id_utilisateur THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul le responsable de l''expérimentation peut traiter cette inscription.';
    END IF;

    IF p_decision NOT IN ('validée', 'refusée') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La décision doit être "validée" ou "refusée".';
    END IF;

    IF v_statut <> 'en attente' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette inscription a déjà été traitée.';
    END IF;

    START TRANSACTION;

        UPDATE INSCRIPTION
        SET statut_inscription = p_decision
        WHERE id_inscription = p_id_inscription;

        INSERT INTO NOTIFICATION (message)
        VALUES (CONCAT('Votre inscription à "', v_titre, '" a été ', p_decision, '.'));

        SET v_id_notification = LAST_INSERT_ID();

        INSERT INTO RECEVOIR (id_utilisateur, id_notification, est_lu)
        VALUES (v_id_participant, v_id_notification, 0);

    COMMIT;

    SELECT 'Inscription traitée et participant notifié.' AS message;
END$$
DELIMITER ;

/*--------------------------
TESTS ENSEIGNANT-CHERCHEUR
-------------------------- */
-- E1, E2 et E3 : vues filtrées par responsable




-- E4 OK : Julien Perrin (4, équipe 1) crée une expérimentation à partir du modèle global 1

-- E4 KO : l'utilisateur 3 n'est pas membre de l'équipe 5
-- CALL ps_creer_experimentation(3, 5, 'Essai', NULL, '2027-02-01', '2027-02-26', 30, 1, 1, NULL);
--   Erreur attendue : Vous n'appartenez pas à l'équipe de rattachement indiquée.
-- E4 KO : modèle personnel d'un autre enseignant (modèle 6 créé par l'utilisateur 6)
-- CALL ps_creer_experimentation(3, 1, 'Essai', NULL, '2027-02-01', '2027-02-26', 30, 1, 1, 6);
--   Erreur attendue : Ce modèle personnel appartient à un autre enseignant-chercheur.

-- E5 OK : l'utilisateur 3 ajoute un créneau à l'expérimentation 1 (fin = 09:45)

-- E5 KO : l'utilisateur 4 n'est pas responsable de l'expérimentation 1
-- CALL ps_ajouter_creneau(4, 1, '2026-11-06 10:00:00', 4);
--   Erreur attendue : Seul le responsable de l'expérimentation peut ajouter un créneau.
-- E5 KO : hors période de l'expérimentation
-- CALL ps_ajouter_creneau(3, 1, '2026-12-20 10:00:00', 4);
--   Erreur attendue : Le créneau doit être compris dans la période de l'expérimentation.

-- E6 OK : le responsable 6 valide l'inscription 4 (en attente, expérimentation 3)

-- E6 KO : déjà traitée
-- CALL ps_valider_inscription(4, 6, 'refusée');
--   Erreur attendue : Cette inscription a déjà été traitée.
-- E6 KO : l'utilisateur 3 n'est pas le responsable
-- CALL ps_valider_inscription(4, 3, 'validée');
--   Erreur attendue : Seul le responsable de l'expérimentation peut traiter cette inscription.




/* ##################### RÔLE : ADMINISTRATEUR ######################### */

/* ---------------------------------------------------------
   Commande A1 : v_journal_connexions
   Objectif :
     Afficher le journal d'activité lisible par l'administrateur :
     utilisateur, IP, durée de session, erreur et état de la connexion,
     pour détecter les tentatives suspectes
   Fonctionnement :
     - LEFT JOIN : une tentative échouée avant identification
       (utilisateur NULL) reste visible comme "Inconnu"
     - État : "échec" si une erreur est enregistrée, "en cours" si
       pas de date de fin, sinon "terminée"
     - Usage : SELECT * FROM v_journal_connexions
               ORDER BY date_debut_connexion DESC;
   --------------------------------------------------------- */
CREATE OR REPLACE VIEW v_journal_connexions AS
SELECT j.id_log,
       j.adresse_ip,
       j.date_debut_connexion,
       j.date_fin_connexion,
       TIMESTAMPDIFF(MINUTE, j.date_debut_connexion, j.date_fin_connexion) AS duree_minutes,
       j.erreurs_connexion,
       j.id_utilisateur,
       COALESCE(CONCAT(u.prenom, ' ', u.nom), 'Inconnu') AS utilisateur,
       CASE WHEN j.erreurs_connexion IS NOT NULL THEN 'échec'
            WHEN j.date_fin_connexion IS NULL THEN 'en cours'
            ELSE 'terminée' END AS etat
FROM JOURNAL j
LEFT JOIN UTILISATEUR u ON u.id_utilisateur = j.id_utilisateur;

/* ---------------------------------------------------------
   Commande A2 : v_demandes_suppression_en_attente
   Objectif :
     Donner à l'administrateur la liste des demandes de suppression de
     données à traiter (RGPD), avec le temps d'attente et le contexte
     du demandeur (rôles, nombre d'inscriptions conservées)
   Fonctionnement :
     - Ne retient que les demandes "en attente"
     - Sous-requêtes : rôles du demandeur (GROUP_CONCAT) et nombre de ses
       inscriptions, qui seront conservées après anonymisation
   --------------------------------------------------------- */
CREATE OR REPLACE VIEW v_demandes_suppression_en_attente AS
SELECT d.id_demande,
       d.date_demande,
       DATEDIFF(NOW(), d.date_demande) AS jours_attente,
       u.id_utilisateur,
       u.nom,
       u.prenom,
       u.email,
       (SELECT GROUP_CONCAT(r.libelle_role SEPARATOR ', ')
        FROM POSSEDER p
        JOIN ROLE r ON r.id_role = p.id_role
        WHERE p.id_utilisateur = u.id_utilisateur) AS roles,
       (SELECT COUNT(*)
        FROM INSCRIPTION i
        WHERE i.id_utilisateur = u.id_utilisateur) AS nb_inscriptions
FROM DEMANDE_SUPPRESSION d
JOIN UTILISATEUR u ON u.id_utilisateur = d.id_utilisateur_demandeur
WHERE d.statut_demande = 'en attente';

/* ---------------------------------------------------------
   Commande A3 : v_utilisateurs_roles
   Objectif :
     Donner à l'administrateur une vue d'ensemble des comptes : rôles,
     état du compte, anonymisation (RGPD) et dernière connexion réussie
   Fonctionnement :
     - Sous-requête GROUP_CONCAT : tous les rôles d'un utilisateur sur une ligne
     - Dernière connexion = connexion la plus récente du journal sans erreur
   --------------------------------------------------------- */
CREATE OR REPLACE VIEW v_utilisateurs_roles AS
SELECT u.id_utilisateur,
       u.nom,
       u.prenom,
       u.email,
       u.statut_compte,
       CASE WHEN u.date_anonymisation IS NULL THEN 'non' ELSE 'oui' END AS anonymise,
       (SELECT GROUP_CONCAT(r.libelle_role SEPARATOR ', ')
        FROM POSSEDER p
        JOIN ROLE r ON r.id_role = p.id_role
        WHERE p.id_utilisateur = u.id_utilisateur) AS roles,
       (SELECT MAX(j.date_debut_connexion)
        FROM JOURNAL j
        WHERE j.id_utilisateur = u.id_utilisateur
          AND j.erreurs_connexion IS NULL) AS derniere_connexion
FROM UTILISATEUR u;

/* ---------------------------------------------------------
   Commande A4 (PROCÉDURE STOCKÉE) : ps_traiter_demande_suppression
   Objectif :
     Permettre à un administrateur de traiter une demande de suppression
     de données (RGPD) : l'accepter (anonymisation) ou la rejeter
   Fonctionnement :
     1. La demande doit exister et être "en attente"
     2. Le traitant doit être un administrateur actif, différent du
        demandeur
     3. La décision doit être "traitée" ou "rejetée"
     4. Dans UNE transaction (tout ou rien) :
          - enregistre la décision et l'administrateur qui l'a traitée ;
          - si "traitée" : anonymise le compte (nom, prénom, e-mail,
            mot de passe rendu inutilisable, données de profil effacées,
            compte désactivé, date d'anonymisation enregistrée) et
            supprime ses langues. Les inscriptions et participations sont
            conservées.
        En cas d'erreur SQL, le gestionnaire (HANDLER) annule la
        transaction (ROLLBACK) puis renvoie l'erreur (RESIGNAL)
   Paramètres :
     p_id_demande, p_id_administrateur, p_decision
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_traiter_demande_suppression;
DELIMITER $$
CREATE PROCEDURE ps_traiter_demande_suppression(IN p_id_demande INT,
                                                IN p_id_administrateur INT,
                                                IN p_decision VARCHAR(20))
BEGIN
    DECLARE v_statut_demande VARCHAR(20);
    DECLARE v_id_demandeur INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT statut_demande, id_utilisateur_demandeur
    INTO v_statut_demande, v_id_demandeur
    FROM DEMANDE_SUPPRESSION
    WHERE id_demande = p_id_demande;

    IF v_id_demandeur IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Demande de suppression inexistante.';
    END IF;

    IF NOT EXISTS (SELECT 1
                   FROM UTILISATEUR u
                   JOIN POSSEDER p ON p.id_utilisateur = u.id_utilisateur
                   JOIN ROLE r ON r.id_role = p.id_role
                   WHERE u.id_utilisateur = p_id_administrateur
                     AND u.statut_compte = 'actif'
                     AND r.libelle_role = 'Administrateur') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul un administrateur actif peut traiter une demande.';
    END IF;

    IF p_decision NOT IN ('traitée', 'rejetée') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La décision doit être "traitée" ou "rejetée".';
    END IF;

    IF v_statut_demande <> 'en attente' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette demande a déjà été traitée.';
    END IF;

    IF p_id_administrateur = v_id_demandeur THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un administrateur ne peut pas traiter sa propre demande.';
    END IF;

    START TRANSACTION;

        UPDATE DEMANDE_SUPPRESSION
        SET statut_demande = p_decision,
            id_utilisateur_administrateur = p_id_administrateur
        WHERE id_demande = p_id_demande;

        IF p_decision = 'traitée' THEN
            UPDATE UTILISATEUR
            SET nom = 'Anonyme',
                prenom = 'Anonyme',
                email = CONCAT('anonyme', v_id_demandeur, '@supprime.invalid'),
                mot_de_passe = SHA2(UUID(), 256),
                statut_compte = 'désactivé',
                date_anonymisation = NOW(),
                date_naissance = NULL,
                genre = NULL,
                porte_lunettes = NULL
            WHERE id_utilisateur = v_id_demandeur;

            DELETE FROM PARLER WHERE id_utilisateur = v_id_demandeur;
        END IF;

    COMMIT;

    SELECT 'Demande de suppression traitée.' AS message;
END$$
DELIMITER ;

/* ---------------------------------------------------------
   Commande A5 (PROCÉDURE STOCKÉE) : ps_gerer_role
   Objectif :
     Permettre à un administrateur d'ajouter ou retirer un rôle à un
     utilisateur tout en gardant des données cohérentes
   Fonctionnement :
     1. Le demandeur doit être un administrateur actif
     2. L'utilisateur cible doit exister et ne pas être anonymisé ;
        le rôle doit exister ; l'action est "ajouter" ou "retirer"
     3. Ajout : refusé si l'utilisateur a déjà ce rôle
     4. Retrait : refusé si l'utilisateur n'a pas ce rôle, si c'est son
        seul rôle (un utilisateur a au moins un rôle), ou si c'est le
        dernier administrateur actif de la plateforme
   Paramètres :
     p_id_administrateur, p_id_utilisateur, p_id_role, p_action
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_gerer_role;
DELIMITER $$
CREATE PROCEDURE ps_gerer_role(IN p_id_administrateur INT,
                               IN p_id_utilisateur INT,
                               IN p_id_role INT,
                               IN p_action VARCHAR(10))
BEGIN
    DECLARE v_libelle_role VARCHAR(50);
    DECLARE v_date_anonymisation DATETIME;
    DECLARE v_existe INT;

    IF NOT EXISTS (SELECT 1
                   FROM UTILISATEUR u
                   JOIN POSSEDER p ON p.id_utilisateur = u.id_utilisateur
                   JOIN ROLE r ON r.id_role = p.id_role
                   WHERE u.id_utilisateur = p_id_administrateur
                     AND u.statut_compte = 'actif'
                     AND r.libelle_role = 'Administrateur') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul un administrateur actif peut gérer les rôles.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM UTILISATEUR WHERE id_utilisateur = p_id_utilisateur) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Utilisateur inexistant.';
    END IF;

    SELECT date_anonymisation INTO v_date_anonymisation
    FROM UTILISATEUR
    WHERE id_utilisateur = p_id_utilisateur;

    IF v_date_anonymisation IS NOT NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Impossible de modifier les rôles d''un compte anonymisé.';
    END IF;

    SELECT libelle_role INTO v_libelle_role FROM ROLE WHERE id_role = p_id_role;

    IF v_libelle_role IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rôle inexistant.';
    END IF;

    IF p_action NOT IN ('ajouter', 'retirer') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''action doit être "ajouter" ou "retirer".';
    END IF;

    SELECT COUNT(*) INTO v_existe
    FROM POSSEDER
    WHERE id_utilisateur = p_id_utilisateur AND id_role = p_id_role;

    IF p_action = 'ajouter' THEN
        IF v_existe = 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''utilisateur possède déjà ce rôle.';
        END IF;

        INSERT INTO POSSEDER (id_utilisateur, id_role) VALUES (p_id_utilisateur, p_id_role);
        SELECT 'Rôle ajouté.' AS message;
    ELSE
        IF v_existe = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''utilisateur ne possède pas ce rôle.';
        END IF;

        IF (SELECT COUNT(*) FROM POSSEDER WHERE id_utilisateur = p_id_utilisateur) = 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un utilisateur doit conserver au moins un rôle.';
        END IF;

        IF v_libelle_role = 'Administrateur'
           AND (SELECT COUNT(*)
                FROM POSSEDER p
                JOIN UTILISATEUR u ON u.id_utilisateur = p.id_utilisateur
                WHERE p.id_role = p_id_role AND u.statut_compte = 'actif') <= 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Impossible de retirer le dernier administrateur actif.';
        END IF;

        DELETE FROM POSSEDER WHERE id_utilisateur = p_id_utilisateur AND id_role = p_id_role;
        SELECT 'Rôle retiré.' AS message;
    END IF;
END$$
DELIMITER ;

/* ---------------------------------------------------------
   Commande A6 (PROCÉDURE STOCKÉE) : ps_modifier_parametre
   Objectif :
     Permettre à un administrateur de modifier la valeur d'un paramètre
     de l'application en vérifiant qu'elle est valide
   Fonctionnement :
     1. Le demandeur doit être un administrateur actif
     2. Le paramètre (clé) doit exister et la valeur ne doit pas être vide
     3. Les paramètres numériques (délais, nombres, durées, tailles)
        doivent recevoir un entier strictement positif (vérifié par
        l'expression régulière '^[0-9]+$') ;
        "validation_inscription_defaut" n'accepte que 0 ou 1
     4. Met à jour la valeur
   Paramètres :
     p_id_administrateur, p_cle, p_valeur
   --------------------------------------------------------- */
DROP PROCEDURE IF EXISTS ps_modifier_parametre;
DELIMITER $$
CREATE PROCEDURE ps_modifier_parametre(IN p_id_administrateur INT,
                                       IN p_cle VARCHAR(50),
                                       IN p_valeur VARCHAR(255))
BEGIN
    IF NOT EXISTS (SELECT 1
                   FROM UTILISATEUR u
                   JOIN POSSEDER p ON p.id_utilisateur = u.id_utilisateur
                   JOIN ROLE r ON r.id_role = p.id_role
                   WHERE u.id_utilisateur = p_id_administrateur
                     AND u.statut_compte = 'actif'
                     AND r.libelle_role = 'Administrateur') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul un administrateur actif peut modifier un paramètre.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM PARAMETRE WHERE cle = p_cle) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Paramètre inexistant.';
    END IF;

    IF p_valeur IS NULL OR TRIM(p_valeur) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La valeur ne peut pas être vide.';
    END IF;

    IF p_cle IN ('delai_annulation_heures', 'nb_max_inscriptions_simultanees',
                 'duree_session_defaut_minutes', 'taille_max_document_mo',
                 'duree_conservation_journal_jours')
       AND (p_valeur NOT REGEXP '^[0-9]+$' OR CAST(p_valeur AS UNSIGNED) = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce paramètre doit être un entier strictement positif.';
    END IF;

    IF p_cle = 'validation_inscription_defaut' AND p_valeur NOT IN ('0', '1') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ce paramètre doit valoir 0 ou 1.';
    END IF;

    UPDATE PARAMETRE
    SET valeur = p_valeur
    WHERE cle = p_cle;

    SELECT 'Paramètre mis à jour.' AS message;
END$$
DELIMITER ;

/* -----------
TESTS ADMIN
----------- */
-- A1, A2 et A3 : vues




-- A4 OK : rejet de la demande 4 par l'administrateur 2

-- A4 KO : demande déjà traitée
-- CALL ps_traiter_demande_suppression(4, 2, 'traitée');
--   Erreur attendue : Cette demande a déjà été traitée.
-- A4 KO : un enseignant (3) n'est pas administrateur
-- CALL ps_traiter_demande_suppression(2, 3, 'traitée');
--   Erreur attendue : Seul un administrateur actif peut traiter une demande.
-- A4 OK (anonymisation, modifie définitivement l'utilisateur 16 : à lancer seul)
-- CALL ps_traiter_demande_suppression(2, 1, 'traitée');
-- SELECT id_utilisateur, nom, prenom, email, statut_compte, date_anonymisation
-- FROM UTILISATEUR WHERE id_utilisateur = 16; -- doit apparaître anonymisé
-- SELECT COUNT(*) AS inscriptions_conservees FROM INSCRIPTION WHERE id_utilisateur = 16;

-- A5 OK : l'utilisateur 4 reçoit le rôle Participant (3), puis on le lui retire


-- A5 KO : retirer l'unique rôle de l'administrateur 1
-- CALL ps_gerer_role(1, 1, 1, 'retirer');
--   Erreur attendue : Un utilisateur doit conserver au moins un rôle.

-- A6 OK : passage du délai d'annulation à 48 h, puis remise à 24 h


-- A6 KO : valeur non numérique
-- CALL ps_modifier_parametre(1, 'delai_annulation_heures', 'abc');
--   Erreur attendue : Ce paramètre doit être un entier strictement positif.
-- A6 KO : l'utilisateur 3 n'est pas administrateur
-- CALL ps_modifier_parametre(3, 'langue_defaut', 'en');
--   Erreur attendue : Seul un administrateur actif peut modifier un paramètre.
