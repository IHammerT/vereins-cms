<?php

/**
 * Konfiguration – Vorlage
 *
 * Diese Datei nach `config.php` kopieren und ausfuellen:
 *
 *     cp config.example.php config.php
 *
 * `config.php` enthaelt Zugangsdaten und gehoert NICHT ins Repository.
 * Sie ist in der .gitignore bereits ausgeschlossen.
 */

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
//  Datenbank
// ─────────────────────────────────────────────────────────────

const DB_HOST = 'localhost';
const DB_NAME = 'meine_datenbank';
const DB_USER = 'mein_benutzer';
const DB_PASS = 'mein_passwort';

// ─────────────────────────────────────────────────────────────
//  Organisation
// ─────────────────────────────────────────────────────────────

/** Name der Organisation. Erscheint in Seitentiteln und E-Mails. */
const SITE_NAME = 'Mein Verein';

/** Basis-URL ohne abschliessenden Schraegstrich. */
const SITE_URL = 'https://example.org';

/**
 * Genitivform des Namens, fuer Saetze wie
 * "den Newsletter DES MEINEN VEREINS erhalten".
 * Im Deutschen laesst sich das nicht zuverlaessig automatisch bilden,
 * deshalb hier explizit.
 */
const SITE_NAME_GENITIVE = 'des Meinen Vereins';

/** Absolute URL zum Logo. Wird in E-Mails eingebunden. */
const SITE_LOGO_URL = SITE_URL . '/assets/img/logo.png';

/** Pfad zum Logo innerhalb der Website (relativ zum Dokumentenstamm). */
const SITE_LOGO_PATH = 'assets/img/logo.png';

/** Allgemeine Kontaktadresse. Erscheint als Reply-To und im Seitenrand. */
const CONTACT_EMAIL = 'kontakt@example.org';

// ─────────────────────────────────────────────────────────────
//  Newsletter-Versand
// ─────────────────────────────────────────────────────────────

const NEWSLETTER_FROM_EMAIL = 'newsletter@example.org';
const NEWSLETTER_FROM_NAME  = 'Mein Verein';

/**
 * Gueltigkeitsdauer des Double-Opt-In-Bestaetigungslinks in Stunden.
 * Nach Ablauf muss sich die Person erneut anmelden.
 */
const DOI_TOKEN_LIFETIME_HOURS = 72;

// ─────────────────────────────────────────────────────────────
//  Mailinglisten-Software (Majordomo)
// ─────────────────────────────────────────────────────────────

/**
 * Adresse, an die Majordomo-Befehle geschickt werden.
 * Leer lassen, wenn keine Mailinglisten-Software angebunden ist –
 * dann werden Abonnenten nur in der Datenbank gefuehrt.
 */
const MAJORDOMO_EMAIL = 'majordomo@example.org';

/** Name der oeffentlichen Liste bei Majordomo. */
const LIST_PUBLIC = 'newsletter-example-org';

/**
 * Name der internen Liste (nur Mitglieder).
 * Leer lassen, wenn nur eine Liste gebraucht wird.
 */
const LIST_INTERNAL = 'mitglieder-example-org';

// ─────────────────────────────────────────────────────────────
//  Darstellung
// ─────────────────────────────────────────────────────────────

/** Akzentfarbe fuer Buttons und Ueberschriften in den E-Mails. */
const BRAND_COLOR = '#e7302a';

/** Farbe fuer Erfolgsmeldungen. */
const SUCCESS_COLOR = '#0eaa8b';

/** Hintergrundfarbe der E-Mail-Vorlage. */
const MAIL_BACKGROUND = '#f6f3ee';

/**
 * Navigationspunkte der Website.
 * Format: 'datei.html' => 'Beschriftung'
 */
const NAV_ITEMS = [
    'index.html'   => 'Start',
    'about.html'   => 'Ueber uns',
    'contact.html' => 'Kontakt',
];

/**
 * Links im Seitenfuss.
 * Impressum und Datenschutzerklaerung sind in Deutschland Pflicht.
 */
const FOOTER_LINKS = [
    'impressum.html'  => 'Impressum',
    'datenschutz.html' => 'Datenschutzerklaerung',
];

// ─────────────────────────────────────────────────────────────
//  Gemeinsame Hilfsfunktionen
// ─────────────────────────────────────────────────────────────

/**
 * Liefert die gemeinsam genutzte PDO-Verbindung.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/**
 * Escaped einen Wert fuer die Ausgabe in HTML.
 */
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Baut eine absolute URL aus SITE_URL und einem Pfad.
 */
function baseUrl(string $path): string
{
    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Erzeugt einen kryptographisch sicheren Zufallstoken.
 */
function randomToken(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/**
 * Verschickt eine E-Mail mit HTML- und Textteil (multipart/alternative).
 *
 * Der Betreff wird nach RFC 2047 kodiert, damit Umlaute in allen
 * Mailprogrammen korrekt ankommen.
 */
function sendHtmlMail(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool
{
    $boundary = 'b1_' . bin2hex(random_bytes(16));

    $headers   = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'From: ' . mb_encode_mimeheader(NEWSLETTER_FROM_NAME, 'UTF-8')
               . ' <' . NEWSLETTER_FROM_EMAIL . '>';
    $headers[] = 'Reply-To: ' . CONTACT_EMAIL;
    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';

    $textBody ??= strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));

    $message  = "--{$boundary}\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $message .= $textBody . "\r\n\r\n";

    $message .= "--{$boundary}\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $message .= $htmlBody . "\r\n\r\n";

    $message .= "--{$boundary}--";

    return mail(
        $to,
        mb_encode_mimeheader($subject, 'UTF-8'),
        $message,
        implode("\r\n", $headers)
    );
}
