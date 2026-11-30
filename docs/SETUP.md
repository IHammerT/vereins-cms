# Einrichtung

Diese Anleitung führt durch die Installation des Newsletter-Moduls auf
einem gewöhnlichen Shared Hosting.

## 1. Voraussetzungen prüfen

Lege eine Datei `check.php` im Webverzeichnis an:

```php
<?php
echo 'PHP: ' . PHP_VERSION . "\n";
echo 'mbstring: '  . (extension_loaded('mbstring')  ? 'ok' : 'FEHLT') . "\n";
echo 'pdo_mysql: ' . (extension_loaded('pdo_mysql') ? 'ok' : 'FEHLT') . "\n";
echo 'mail(): '    . (function_exists('mail')       ? 'ok' : 'FEHLT') . "\n";
```

Im Browser aufrufen. Erwartet wird PHP 8.1 oder neuer und dreimal
`ok`. **Datei danach löschen.**

## 2. Dateien hochladen

Alle Dateien ins Webverzeichnis kopieren. Die Verzeichnisstruktur
muss erhalten bleiben, insbesondere `partials/`.

## 3. Datenbank einrichten

Tabelle anlegen:

```bash
mysql -u BENUTZER -p DATENBANK < schema.sql
```

Ohne Shell-Zugang: den Inhalt von `schema.sql` in phpMyAdmin unter
"SQL" einfügen und ausführen.

## 4. Konfiguration

```bash
cp config.example.php config.php
```

`config.php` öffnen und ausfüllen. Die wichtigsten Werte:

| Konstante | Bedeutung |
|---|---|
| `DB_*` | Zugangsdaten der Datenbank |
| `SITE_NAME` | Name der Organisation |
| `SITE_NAME_GENITIVE` | Genitivform, z. B. `des Turnvereins` |
| `SITE_URL` | Basis-URL ohne Schrägstrich am Ende |
| `NEWSLETTER_FROM_EMAIL` | Absenderadresse der Bestätigungsmails |
| `CONTACT_EMAIL` | Erscheint als Reply-To |
| `MAJORDOMO_EMAIL` | Leer lassen, wenn nicht vorhanden |
| `LIST_PUBLIC` / `LIST_INTERNAL` | Listennamen bei Majordomo |

Zur Genitivform: im Deutschen lässt sie sich nicht zuverlässig
automatisch bilden — "des Vereins", aber "der Initiative". Deshalb
wird sie getrennt eingetragen.

**`config.php` gehört nicht ins Repository.** Die `.gitignore`
schließt sie bereits aus.

### Absenderadresse

Die Adresse in `NEWSLETTER_FROM_EMAIL` sollte zur Domain gehören, von
der aus verschickt wird. Andernfalls landen die Bestätigungsmails
häufig im Spam. Sind SPF- und DKIM-Einträge für die Domain gesetzt,
verbessert das die Zustellung deutlich.

## 5. Majordomo anbinden (optional)

Ohne Mailinglisten-Software überspringe diesen Schritt und lass
`MAJORDOMO_EMAIL` leer. Anmeldungen werden dann nur in der Datenbank
geführt.

Mit Majordomo ist eine Einstellung entscheidend:

```
subscribe_policy = open
```

Steht dort `auto` oder `closed`, verschickt Majordomo eine **eigene**
Bestätigungsmail. Abonnenten bekommen dann zwei Mails und müssen
zweimal bestätigen — die meisten brechen an dieser Stelle ab.

Mit `open` trägt Majordomo direkt ein. Die Bestätigung übernimmt
dieses Modul mit seiner eigenen, verständlicheren Mail.

Das ist unbedenklich, weil eine Adresse Majordomo erst dann erreicht,
wenn der Double-Opt-In hier bereits durchlaufen ist.

## 6. Test des gesamten Wegs

1. `newsletter-subscribe.php` aufrufen
2. Eine echte Adresse eintragen, Einwilligung ankreuzen, absenden
3. Die Bestätigungsmail muss ankommen — kommt sie nicht, zuerst im
   Spam-Ordner nachsehen, dann das Fehlerprotokoll des Servers prüfen
4. Auf den Link klicken
5. In der Datenbank nachsehen:

```sql
SELECT email, status, confirmed_at, consent_source
  FROM newsletter_subscribers
 ORDER BY id DESC LIMIT 5;
```

`status` muss auf `active` stehen und `confirmed_at` gefüllt sein.

6. `newsletter-unsubscribe.php` aufrufen und abmelden. `status`
   wechselt auf `unsubscribed`.

### Ablauf des Bestätigungslinks testen

Der Link gilt standardmäßig 72 Stunden. Zum Testen den Wert in
`config.php` vorübergehend auf `0` setzen, eine Anmeldung durchführen
und den Link aufrufen — es muss die Meldung über den abgelaufenen Link
erscheinen, und `status` steht auf `expired`.

Wert danach zurücksetzen.

## 7. Abmeldelink in den Newsletter aufnehmen

In jede versendete Nachricht gehört ein Abmeldelink:

```
https://example.org/newsletter-unsubscribe.php?list=public
```

Für den internen Verteiler `list=internal`.

## Fehlersuche

**Bestätigungsmail kommt nicht an.** Zuerst prüfen, ob `mail()` auf
dem Server überhaupt funktioniert. Viele Hoster verlangen, dass die
Absenderadresse auf dem Server existiert. Danach SPF und DKIM prüfen.

**Umlaute im Betreff sind verstümmelt.** Dann fehlt `mbstring`. Die
Betreffzeile wird nach RFC 2047 kodiert, dafür wird die Erweiterung
gebraucht.

**"Ungültiger oder bereits benutzter Bestätigungslink"** erscheint
auch, wenn der Link ein zweites Mal aufgerufen wird. Das ist so
gewollt: nach erfolgreicher Bestätigung wird der Token gelöscht.

**Fehler erscheinen nicht im Browser.** Das ist beabsichtigt — alle
Fehler gehen ins Protokoll des Servers (`error_log`), damit keine
internen Details nach außen dringen.
