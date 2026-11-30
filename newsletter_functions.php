<?php

/**
 * Newsletter mit Double-Opt-In
 *
 * Ablauf:
 *   1. Person traegt ihre Adresse ein  -> subscribeToNewsletter()
 *      Die Einwilligung wird mit Wortlaut, Quelle und Zeitpunkt
 *      in der Datenbank protokolliert (Nachweispflicht nach DSGVO).
 *   2. Person klickt den Link in der Bestaetigungsmail
 *      -> confirmSubscription()
 *      Erst jetzt wird die Adresse an die Mailinglisten-Software
 *      uebergeben und als bestaetigt gefuehrt.
 *
 * Die Bestaetigungsmail wird bewusst selbst verschickt und nicht der
 * Mailinglisten-Software ueberlassen: deren Standardmails sind
 * technisch formuliert und schrecken Abonnenten ab. Majordomo laeuft
 * deshalb mit subscribe_policy = open und traegt direkt ein.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Schritt 1: Anmeldung entgegennehmen, protokollieren,
 * Bestaetigungsmail verschicken.
 *
 * @param string $email         Adresse aus dem Formular
 * @param string $consentSource Woher die Einwilligung stammt (z. B. 'subscribe_page_public')
 * @param string $consentText   Wortlaut, dem zugestimmt wurde
 * @param string $listType      'public' oder 'internal'
 *
 * @return array{ok: bool, message: string}
 */
function subscribeToNewsletter(
    string $email,
    string $consentSource,
    string $consentText,
    string $listType = 'public'
): array {
    $email    = mb_strtolower(trim($email));
    $listType = normalizeListType($listType);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Ungueltige E-Mail-Adresse.'];
    }

    $token = randomToken();

    logSubscription($email, $listType, $consentSource, $consentText, $token);

    $sent = sendOwnConfirmationMail($email, $token, $listType);

    return [
        'ok'      => $sent,
        'message' => $sent
            ? 'Fast geschafft! Bitte bestaetige deine Anmeldung per E-Mail.'
            : 'Technischer Fehler. Bitte versuche es spaeter erneut.',
    ];
}

/**
 * Schritt 2: Bestaetigungslink wurde angeklickt.
 *
 * Prueft den Token samt Gueltigkeitsdauer, traegt die Adresse bei der
 * Mailinglisten-Software ein und markiert den Eintrag als bestaetigt.
 *
 * @return array{ok: bool, message?: string, list_type?: string}
 */
function confirmSubscription(string $token): array
{
    if ($token === '') {
        return ['ok' => false, 'message' => 'Kein Bestaetigungstoken angegeben.'];
    }

    $pdo = db();

    /*
     * Die Gueltigkeitsdauer wird bewusst in SQL berechnet und nicht in
     * PHP: auf Shared Hosting laufen PHP und MySQL regelmaessig in
     * verschiedenen Zeitzonen. Ein Vergleich von time() mit einem per
     * NOW() geschriebenen Zeitstempel verschiebt die Gueltigkeit dann
     * um genau die Differenz der beiden Zonen.
     *
     * Die Stundenzahl stammt aus der Konfiguration und wird als
     * Ganzzahl eingesetzt, weil INTERVAL keinen Platzhalter zulaesst.
     */
    $lifetimeHours = (int) DOI_TOKEN_LIFETIME_HOURS;

    $stmt = $pdo->prepare(
        "SELECT id, email, list_type,
                (created_at < DATE_SUB(NOW(), INTERVAL {$lifetimeHours} HOUR)) AS is_expired
           FROM newsletter_subscribers
          WHERE subscribe_token = :token
            AND status = :status
          LIMIT 1"
    );
    $stmt->execute(['token' => $token, 'status' => 'pending']);
    $row = $stmt->fetch();

    if (!$row) {
        return ['ok' => false, 'message' => 'Ungueltiger oder bereits benutzter Bestaetigungslink.'];
    }

    if ((int) $row['is_expired'] === 1) {
        // Abgelaufene Anmeldung aufraeumen, damit der Token nicht liegen bleibt
        $pdo->prepare(
            'UPDATE newsletter_subscribers
                SET status = :status, subscribe_token = NULL
              WHERE id = :id'
        )->execute(['status' => 'expired', 'id' => $row['id']]);

        return ['ok' => false, 'message' => 'Der Bestaetigungslink ist abgelaufen. Bitte melde dich erneut an.'];
    }

    $listName = listNameFor($row['list_type']);

    if ($listName !== '') {
        sendMajordomoSubscribe($row['email'], $listName);
    }

    $pdo->prepare(
        'UPDATE newsletter_subscribers
            SET status = :status, confirmed_at = NOW(), subscribe_token = NULL
          WHERE id = :id'
    )->execute(['status' => 'active', 'id' => $row['id']]);

    return ['ok' => true, 'list_type' => $row['list_type']];
}

/**
 * Verschickt die zweisprachige Bestaetigungsmail (Double Opt-In).
 */
function sendOwnConfirmationMail(string $email, string $token, string $listType): bool
{
    $confirmUrl = baseUrl(
        'newsletter-confirm.php?token=' . urlencode($token) . '&list=' . urlencode($listType)
    );

    $texts     = confirmationTexts($listType);
    $subject   = $texts['subjectDe'] . ' / ' . $texts['subjectEn'];
    $brand     = BRAND_COLOR;
    $bg        = MAIL_BACKGROUND;
    $siteName  = SITE_NAME;
    $logoUrl   = SITE_LOGO_URL;
    $siteUrl   = SITE_URL;
    $introDe   = $texts['introDe'];
    $introEn   = $texts['introEn'];
    $btnDe     = $texts['btnDe'];
    $btnEn     = $texts['btnEn'];

    $html = <<<HTML
<!DOCTYPE html>
<html lang="de">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:{$bg};font-family:Arial,Helvetica,sans-serif;color:#1f1f1f;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:{$bg};padding:32px 0;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0"
             style="background:#fff;border-top:6px solid {$brand};border-radius:4px;">
        <tr><td style="padding:28px 32px 20px;text-align:center;border-bottom:3px solid {$brand};">
          <img src="{$logoUrl}" alt="{$siteName}"
               style="max-width:160px;height:auto;display:block;margin:0 auto;">
        </td></tr>
        <tr><td style="padding:28px 32px;">
          <h2 style="margin:0 0 6px;color:{$brand};font-size:18px;">Deutsch</h2>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Hallo,</p>
          <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">{$introDe}</p>
          <p style="text-align:center;margin:0 0 24px;">
            <a href="{$confirmUrl}"
               style="display:inline-block;background:{$brand};color:#fff;text-decoration:none;
                      padding:12px 28px;border-radius:6px;font-weight:bold;font-size:15px;">
              {$btnDe}
            </a>
          </p>
          <p style="margin:0 0 24px;font-size:13px;color:#666;">
            Wenn du dich nicht angemeldet hast, kannst du diese Mail ignorieren.
          </p>
          <hr style="border:none;border-top:1px solid #ddd;margin:0 0 24px;">
          <h2 style="margin:0 0 6px;color:{$brand};font-size:18px;">English</h2>
          <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Hello,</p>
          <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">{$introEn}</p>
          <p style="text-align:center;margin:0 0 24px;">
            <a href="{$confirmUrl}"
               style="display:inline-block;background:{$brand};color:#fff;text-decoration:none;
                      padding:12px 28px;border-radius:6px;font-weight:bold;font-size:15px;">
              {$btnEn}
            </a>
          </p>
          <p style="margin:0;font-size:13px;color:#666;">
            If you did not subscribe, you can simply ignore this email.
          </p>
        </td></tr>
        <tr><td style="padding:16px 32px;background:#f9f9f9;border-top:1px solid #eee;
                        font-size:12px;color:#999;text-align:center;">
          &copy; {$siteName} &nbsp;&middot;&nbsp;
          <a href="{$siteUrl}" style="color:#0087cc;">{$siteUrl}</a>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    $text = "Hallo,\n\n{$texts['subjectDe']}:\n{$confirmUrl}\n\n"
          . "Wenn du dich nicht angemeldet hast, kannst du diese Mail ignorieren.\n\n---\n\n"
          . "Hello,\n\n{$texts['subjectEn']}:\n{$confirmUrl}\n\n"
          . "If you did not subscribe, you can ignore this email.";

    return sendHtmlMail($email, $subject, $html, $text);
}

/**
 * Liefert die Textbausteine der Bestaetigungsmail je nach Listentyp.
 *
 * @return array<string, string>
 */
function confirmationTexts(string $listType): array
{
    $name     = SITE_NAME;
    $genitive = SITE_NAME_GENITIVE;

    if ($listType === 'internal') {
        return [
            'subjectDe' => 'Bitte bestaetige deine Anmeldung zur internen Mitglieder-Mailingliste',
            'subjectEn' => 'Please confirm your subscription to the internal member mailing list',
            'introDe'   => "bitte bestaetige deine Anmeldung zur <strong>internen Mitglieder-Mailingliste</strong> {$genitive}:",
            'introEn'   => "please confirm your subscription to the <strong>internal member mailing list</strong> of {$name}:",
            'btnDe'     => 'Anmeldung bestaetigen',
            'btnEn'     => 'Confirm subscription',
        ];
    }

    return [
        'subjectDe' => 'Bitte bestaetige deine Newsletter-Anmeldung',
        'subjectEn' => 'Please confirm your newsletter subscription',
        'introDe'   => "bitte bestaetige deine Anmeldung zum <strong>Newsletter</strong> {$genitive}:",
        'introEn'   => "please confirm your subscription to the <strong>{$name} newsletter</strong>:",
        'btnDe'     => 'Newsletter-Anmeldung bestaetigen',
        'btnEn'     => 'Confirm newsletter subscription',
    ];
}

/**
 * Schickt einen subscribe-Befehl an die Mailinglisten-Software.
 *
 * Mit subscribe_policy = open traegt Majordomo direkt ein und
 * verschickt keine eigene Bestaetigungsmail.
 */
function sendMajordomoSubscribe(string $email, string $listName): bool
{
    return sendMajordomoCommand("subscribe {$listName} {$email}", 'subscribe');
}

/**
 * Schickt einen unsubscribe-Befehl und markiert den Eintrag
 * in der Datenbank als abgemeldet.
 */
function sendMajordomoUnsubscribe(string $email, string $listType = 'public'): bool
{
    $listType = normalizeListType($listType);
    $listName = listNameFor($listType);

    try {
        db()->prepare(
            'UPDATE newsletter_subscribers
                SET status = :s, unsubscribed_at = NOW()
              WHERE email = :e AND list_type = :l'
        )->execute(['s' => 'unsubscribed', 'e' => $email, 'l' => $listType]);
    } catch (Throwable $e) {
        error_log('Unsubscribe DB error: ' . $e->getMessage());
    }

    if ($listName === '') {
        // Keine Mailinglisten-Software angebunden: Datenbankeintrag genuegt.
        return true;
    }

    return sendMajordomoCommand("unsubscribe {$listName} {$email}", 'unsubscribe');
}

/**
 * Gemeinsamer Versandweg fuer Majordomo-Befehle.
 */
function sendMajordomoCommand(string $body, string $subject): bool
{
    if (MAJORDOMO_EMAIL === '') {
        return true;
    }

    $headers   = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $headers[] = 'From: ' . NEWSLETTER_FROM_NAME . ' <' . NEWSLETTER_FROM_EMAIL . '>';

    return mail(MAJORDOMO_EMAIL, $subject, $body, implode("\r\n", $headers));
}

/**
 * Protokolliert die Anmeldung samt Einwilligung.
 *
 * Meldet sich dieselbe Adresse erneut an, wird der bestehende
 * Eintrag zurueckgesetzt statt ein zweiter angelegt.
 */
function logSubscription(
    string $email,
    string $listType,
    string $consentSource,
    string $consentText,
    string $token
): void {
    try {
        $pdo = db();

        $existing = $pdo->prepare(
            'SELECT id FROM newsletter_subscribers
              WHERE email = :e AND list_type = :l LIMIT 1'
        );
        $existing->execute(['e' => $email, 'l' => $listType]);

        if ($existing->fetch()) {
            $pdo->prepare(
                'UPDATE newsletter_subscribers
                    SET status = :s, subscribe_token = :t, consent_text = :ct,
                        consent_source = :cs, created_at = NOW(),
                        confirmed_at = NULL, unsubscribed_at = NULL
                  WHERE email = :e AND list_type = :l'
            )->execute([
                's'  => 'pending', 't' => $token, 'ct' => $consentText,
                'cs' => $consentSource, 'e' => $email, 'l' => $listType,
            ]);

            return;
        }

        $pdo->prepare(
            'INSERT INTO newsletter_subscribers
                 (email, list_type, status, subscribe_token, consent_text, consent_source)
             VALUES (:e, :l, :s, :t, :ct, :cs)'
        )->execute([
            'e'  => $email, 'l' => $listType, 's' => 'pending',
            't'  => $token, 'ct' => $consentText, 'cs' => $consentSource,
        ]);
    } catch (Throwable $e) {
        error_log('Newsletter DB log error: ' . $e->getMessage());
    }
}

/**
 * Faengt unbekannte Listentypen ab.
 */
function normalizeListType(string $listType): string
{
    return in_array($listType, ['public', 'internal'], true) ? $listType : 'public';
}

/**
 * Uebersetzt den Listentyp in den Listennamen aus der config.php.
 * Leerer Rueckgabewert bedeutet: fuer diesen Typ ist keine Liste eingerichtet.
 */
function listNameFor(string $listType): string
{
    return $listType === 'internal' ? LIST_INTERNAL : LIST_PUBLIC;
}

/**
 * Sagt, ob eine interne Liste ueberhaupt eingerichtet ist.
 */
function hasInternalList(): bool
{
    return LIST_INTERNAL !== '';
}
