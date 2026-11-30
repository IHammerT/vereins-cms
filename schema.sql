-- ---------------------------------------------------------------
--  Newsletter mit Double-Opt-In – Datenbankschema
--
--  Einspielen z. B. ueber phpMyAdmin oder:
--      mysql -u BENUTZER -p DATENBANK < schema.sql
-- ---------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (

    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,

    `email`           VARCHAR(254)  NOT NULL
                      COMMENT 'Maximale Laenge einer E-Mail-Adresse nach RFC 5321',

    `list_type`       ENUM('public', 'internal') NOT NULL DEFAULT 'public'
                      COMMENT 'public = offener Newsletter, internal = nur Mitglieder',

    `status`          ENUM('pending', 'active', 'unsubscribed', 'expired') NOT NULL DEFAULT 'pending'
                      COMMENT 'pending = Bestaetigung ausstehend, active = bestaetigt',

    `subscribe_token` CHAR(64) DEFAULT NULL
                      COMMENT 'Token des Bestaetigungslinks; nach Bestaetigung NULL',

    -- Nachweis der Einwilligung (DSGVO Art. 7 Abs. 1)
    `consent_text`    TEXT         NOT NULL
                      COMMENT 'Wortlaut, dem zugestimmt wurde',
    `consent_source`  VARCHAR(64)  NOT NULL
                      COMMENT 'Wo die Einwilligung erteilt wurde, z. B. subscribe_page_public',

    `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                      COMMENT 'Zeitpunkt der Anmeldung; bestimmt die Gueltigkeit des Tokens',
    `confirmed_at`    DATETIME     DEFAULT NULL,
    `unsubscribed_at` DATETIME     DEFAULT NULL,

    PRIMARY KEY (`id`),

    -- Eine Adresse darf pro Liste nur einmal vorkommen.
    UNIQUE KEY `uniq_email_list` (`email`, `list_type`),

    -- Der Bestaetigungslink schlaegt ueber diesen Index nach.
    KEY `idx_token` (`subscribe_token`),

    KEY `idx_status_list` (`status`, `list_type`)

) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
