-- Évolutions de la base pour l'espace enseignant-chercheur
-- A lancer UNE SEULE FOIS sur une base déjà créée avec l'ancien sae.sql
-- (le nouveau sae.sql contient déjà tout ça)
SET NAMES utf8mb4;
USE sae;

/* ---------------------------------------------------------
   1. Restrictions de participation d'une expérimentation
   NULL = pas de restriction
   - genre_requis : 'femme' ou 'homme'
   - lunettes_requises : 1 = porte des lunettes, 0 = n'en porte pas
   - id_langue_requise : langue que le participant doit parler (table PARLER)
   On compare avec le profil du participant (UTILISATEUR et PARLER)
   --------------------------------------------------------- */
ALTER TABLE EXPERIMENTATION
    ADD genre_requis VARCHAR(20) NULL,
    ADD lunettes_requises TINYINT(1) NULL,
    ADD id_langue_requise INT NULL,
    ADD FOREIGN KEY (id_langue_requise) REFERENCES LANGUE(id_langue),
    ADD CHECK (genre_requis IS NULL OR genre_requis IN ('femme', 'homme'));

/* ---------------------------------------------------------
   2. Rétribution : date à laquelle l'enseignant l'a déclenchée
   NULL = pas encore envoyée
   --------------------------------------------------------- */
ALTER TABLE INSCRIPTION
    ADD date_retribution DATETIME NULL;

/* ---------------------------------------------------------
   3. ps_s_inscrire : même procédure qu'avant, avec en plus
     - le refus si le participant ne respecte pas les restrictions
     - une notification envoyée au responsable de l'expérimentation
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
