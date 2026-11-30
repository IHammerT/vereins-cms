<?php

/**
 * Anmeldeformular fuer den Newsletter.
 *
 * Aufruf:
 *   newsletter-subscribe.php              -> oeffentliche Liste
 *   newsletter-subscribe.php?list=internal -> interne Mitgliederliste
 */

declare(strict_types=1);

require_once __DIR__ . '/newsletter_functions.php';
require_once __DIR__ . '/partials/layout.php';

$listType = normalizeListType(trim($_GET['list'] ?? 'public'));

$status  = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']     ?? '');
    $honeypot = trim($_POST['website']   ?? '');
    $consent  = ($_POST['consent']       ?? '') === '1';
    $listType = normalizeListType(trim($_POST['list_type'] ?? 'public'));

    if ($honeypot !== '') {
        // Bot hat das unsichtbare Feld ausgefuellt.
        // Wir tun so, als waere alles gut, und verschicken nichts.
        $status = 'ok';
    } elseif (!$consent) {
        $status  = 'error';
        $message = 'Bitte bestaetige die Einwilligung.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $status  = 'error';
        $message = 'Bitte gib eine gueltige E-Mail-Adresse ein.';
    } else {
        $isInternal    = $listType === 'internal';
        $consentText   = consentWording($listType);
        $consentSource = $isInternal ? 'subscribe_page_internal' : 'subscribe_page_public';

        try {
            $result  = subscribeToNewsletter($email, $consentSource, $consentText, $listType);
            $status  = $result['ok'] ? 'ok' : 'error';
            $message = $result['message'];
        } catch (Throwable $e) {
            error_log('Newsletter subscribe error: ' . $e->getMessage());
            $status  = 'error';
            $message = 'Technischer Fehler. Bitte versuche es spaeter erneut.';
        }
    }
}

$isInternal = $listType === 'internal';

$heading = $isInternal ? 'Interne Mitglieder-Mailingliste' : 'Newsletter';
$intro   = $isInternal
    ? 'Fuer Mitglieder: interne Nachrichten und Ankuendigungen.'
    : 'Bleib auf dem Laufenden ueber Termine, Projekte und Neuigkeiten.';

/**
 * Wortlaut der Einwilligung. Wird mit abgespeichert,
 * damit spaeter nachweisbar ist, wem genau zugestimmt wurde.
 */
function consentWording(string $listType): string
{
    $genitive = SITE_NAME_GENITIVE;

    $what = $listType === 'internal'
        ? "die interne Mitglieder-Mailingliste {$genitive} abonnieren"
        : "den Newsletter {$genitive} erhalten";

    return "Ich moechte {$what} und bin damit einverstanden, dass meine "
         . 'E-Mail-Adresse gespeichert und fuer diesen Zweck verwendet wird. '
         . 'Die Abmeldung ist jederzeit moeglich.';
}

// ── Ausgabe zusammenbauen ────────────────────────────────────

ob_start();

if ($status === 'ok') {
    echo renderNotice(
        SUCCESS_COLOR,
        'Du erhaeltst gleich eine Bestaetigungsmail. Bitte klicke auf den Link darin, '
        . 'um deine Anmeldung abzuschliessen.',
        'You will receive a confirmation email shortly. Please click the link in that '
        . 'email to complete your subscription.',
        'Fast geschafft!'
    );
} else {
    if ($status === 'error') {
        echo '<div style="background:' . h(BRAND_COLOR) . ';color:#fff;padding:1rem;'
           . 'border-radius:8px;margin-bottom:1.25rem;">' . h($message) . '</div>';
    }
    ?>
    <form method="post" action="newsletter-subscribe.php" class="newsletter-form" novalidate>

      <div class="hp-field" aria-hidden="true"
           style="position:absolute;left:-9999px;" tabindex="-1">
        <label for="website">Website</label>
        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
      </div>

      <input type="hidden" name="list_type" value="<?= h($listType) ?>">

      <div class="form-group">
        <label for="email">E-Mail-Adresse<span aria-hidden="true"> *</span></label>
        <input type="email" id="email" name="email" required aria-required="true"
               autocomplete="email" inputmode="email">
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="consent" value="1" required>
          <span><?= h(consentWording($listType)) ?></span>
        </label>
      </div>

      <div class="form-group">
        <button type="submit" class="btn">Jetzt anmelden</button>
      </div>
    </form>

    <p style="font-size:.9rem;color:#666;margin-top:1rem;">
      DSGVO-konforme Verarbeitung &middot;
      <a href="datenschutz.html">Datenschutzerklaerung</a>
    </p>
    <?php
}

$body = (string) ob_get_clean();

renderPage(
    $heading . ' – ' . SITE_NAME,
    $heading,
    $intro,
    $body
);
