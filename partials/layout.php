<?php

/**
 * Minimale Seitenvorlage fuer die Newsletter-Seiten.
 *
 * Die Navigation, der Seitenfuss und der Organisationsname kommen
 * aus der config.php. So laesst sich das Modul ohne Aenderung am
 * Code in eine bestehende Website einsetzen.
 *
 * Wer ein eigenes Layout hat, ersetzt diese Datei – die drei
 * Newsletter-Seiten rufen ausschliesslich renderPage() auf.
 */

declare(strict_types=1);

/**
 * Gibt eine vollstaendige HTML-Seite aus.
 *
 * @param string $title    Inhalt des <title>-Elements
 * @param string $heading  Ueberschrift im Kopfbereich
 * @param string $intro    Zeile unter der Ueberschrift
 * @param string $bodyHtml Bereits fertiges HTML fuer den Inhaltsbereich
 */
function renderPage(string $title, string $heading, string $intro, string $bodyHtml): void
{
    $year = date('Y');
    ?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body class="page--newsletter">

  <header>
    <div class="header-inner">
      <div class="logo-container">
        <a href="index.html">
          <img src="<?= h(SITE_LOGO_PATH) ?>" alt="<?= h(SITE_NAME) ?>" class="site-logo">
        </a>
      </div>
      <nav>
        <ul id="nav-list">
          <?php foreach (NAV_ITEMS as $href => $label): ?>
            <li><a href="<?= h($href) ?>"><?= h($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </header>

  <section class="hero">
    <div class="hero-content">
      <h1><?= h($heading) ?></h1>
      <p><?= h($intro) ?></p>
    </div>
  </section>

  <main>
    <div class="layout-wrapper">
      <div class="main-content">
        <section class="newsletter-section">
          <?= $bodyHtml ?>
          <p style="margin-top:1.5rem;">
            <a href="index.html" class="btn">&larr; Zurueck zur Startseite</a>
          </p>
        </section>
      </div>
    </div>
  </main>

  <footer>
    <p>&copy; <?= h($year) ?> <?= h(SITE_NAME) ?> &ndash;
      <a href="mailto:<?= h(CONTACT_EMAIL) ?>"><?= h(CONTACT_EMAIL) ?></a></p>
    <div class="footer-links">
      <?php foreach (FOOTER_LINKS as $href => $label): ?>
        <a href="<?= h($href) ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </div>
  </footer>

</body>
</html>
    <?php
}

/**
 * Baut einen farbigen Hinweiskasten.
 */
function renderNotice(string $color, string $textDe, string $textEn, string $prefix = ''): string
{
    $out  = '<div style="background:' . h($color) . ';color:#fff;padding:1.25rem;'
          . 'border-radius:8px;line-height:1.7;font-size:1.05rem;">';

    if ($prefix !== '') {
        $out .= '<strong>' . h($prefix) . '</strong> ';
    }

    $out .= h($textDe) . '<br><br><em>' . h($textEn) . '</em>';
    $out .= '</div>';

    return $out;
}
