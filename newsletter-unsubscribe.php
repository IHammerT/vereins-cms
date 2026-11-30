<?php

/**
 * Abmeldung von der Liste.
 *
 * Der Link gehoert in jeden Newsletter:
 *   https://example.org/newsletter-unsubscribe.php?list=public
 */

declare(strict_types=1);

require_once __DIR__ . '/newsletter_functions.php';
require_once __DIR__ . '/partials/layout.php';

$email    = trim($_GET['email'] ?? '');
$listType = normalizeListType(trim($_GET['list'] ?? 'public'));

$hasEmail  = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
$success   = false;
$messageDe = '';
$messageEn = '';

if ($hasEmail) {
    try {
        $sent = sendMajordomoUnsubscribe($email, $listType);
    } catch (Throwable $e) {
        error_log('Newsletter unsubscribe error: ' . $e->getMessage());
        $sent = false;
    }

    if ($sent) {
        $success   = true;
        $messageDe = 'Deine Abmeldung wurde entgegengenommen. '
                   . 'Du erhaeltst in Kuerze keine weiteren Nachrichten.';
        $messageEn = 'Your unsubscribe request has been processed. '
                   . 'You will not receive further messages.';
    } else {
        $messageDe = 'Es gab einen technischen Fehler. Bitte schreib uns direkt: ' . CONTACT_EMAIL;
        $messageEn = 'A technical error occurred. Please contact us directly: ' . CONTACT_EMAIL;
    }
}

$isInternal = $listType === 'internal';

ob_start();

if ($hasEmail) {
    echo renderNotice($success ? SUCCESS_COLOR : BRAND_COLOR, $messageDe, $messageEn);
} else {
    ?>
    <p class="intro">
      Gib deine E-Mail-Adresse ein, um dich abzumelden.
    </p>

    <form method="get" action="newsletter-unsubscribe.php" class="newsletter-form" novalidate>
      <input type="hidden" name="list" value="<?= h($listType) ?>">

      <div class="form-group">
        <label for="email">E-Mail-Adresse<span aria-hidden="true"> *</span></label>
        <input type="email" id="email" name="email" required aria-required="true"
               autocomplete="email" inputmode="email">
      </div>

      <div class="form-group">
        <button type="submit" class="btn">Abmelden</button>
      </div>
    </form>

    <p style="font-size:.9rem;color:#666;margin-top:1rem;">
      Oder schreib uns direkt:
      <a href="mailto:<?= h(CONTACT_EMAIL) ?>"><?= h(CONTACT_EMAIL) ?></a>
    </p>
    <?php
}

$body = (string) ob_get_clean();

renderPage(
    'Abmeldung – ' . SITE_NAME,
    $isInternal ? 'Interne Mailingliste' : 'Newsletter',
    'Abmeldung',
    $body
);
