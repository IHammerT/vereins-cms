<?php

/**
 * Zielseite des Bestaetigungslinks aus der Double-Opt-In-Mail.
 *
 * Aufruf: newsletter-confirm.php?token=...&list=public
 */

declare(strict_types=1);

require_once __DIR__ . '/newsletter_functions.php';
require_once __DIR__ . '/partials/layout.php';

$token    = trim($_GET['token'] ?? '');
$listType = normalizeListType(trim($_GET['list'] ?? 'public'));

$success   = false;
$messageDe = 'Ungueltiger oder abgelaufener Bestaetigungslink.';
$messageEn = 'Invalid or expired confirmation link.';

if ($token !== '') {
    try {
        $result = confirmSubscription($token);

        if ($result['ok']) {
            $success   = true;
            $listType  = $result['list_type'];

            $messageDe = $listType === 'internal'
                ? 'Du stehst jetzt auf der internen Mitglieder-Mailingliste. Willkommen!'
                : 'Deine Newsletter-Anmeldung wurde bestaetigt. Willkommen!';
            $messageEn = $listType === 'internal'
                ? 'You have been added to the internal member mailing list. Welcome!'
                : 'Your newsletter subscription has been confirmed. Welcome!';
        } else {
            $messageDe = $result['message'] ?? $messageDe;
        }
    } catch (Throwable $e) {
        error_log('Newsletter confirm error: ' . $e->getMessage());
        $messageDe = 'Technischer Fehler. Bitte versuche es spaeter erneut.';
        $messageEn = 'A technical error occurred. Please try again later.';
    }
}

$isInternal = $listType === 'internal';

$body = renderNotice(
    $success ? SUCCESS_COLOR : BRAND_COLOR,
    $messageDe,
    $messageEn,
    $success ? '✓' : '✗'
);

renderPage(
    'Anmeldung bestaetigen – ' . SITE_NAME,
    $isInternal ? 'Mitglieder-Mailingliste' : 'Newsletter',
    $success ? 'Willkommen!' : 'Bestaetigung',
    $body
);
