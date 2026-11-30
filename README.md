# Vereins-CMS

Schlanke Website-Bausteine für kleine Vereine und Initiativen, die
keine WordPress-Installation pflegen wollen oder können.

Reines PHP 8, kein Framework, keine Composer-Abhängigkeiten. Läuft auf
jedem Shared Hosting mit PHP und MySQL. Wer die Dateien hochlädt und
eine `config.php` ausfüllt, hat ein funktionierendes System — und kann
es in fünf Jahren noch warten, ohne vorher ein Upgrade-Protokoll
abzuarbeiten.

## Warum das existiert

Die Bausteine stammen aus einer produktiv laufenden Vereinswebsite.
Der Verein hat rund 160 Mitglieder, zwei ehrenamtliche Admins und kein
IT-Budget. Jede Abhängigkeit, die irgendwann ein Update braucht, ist
dort ein Problem — nicht sofort, sondern in zwei Jahren, wenn niemand
mehr weiß, wie das System funktioniert.

Deshalb die bewusste Entscheidung gegen Frameworks: der gesamte Code
ist in einem Nachmittag lesbar.

## Status

Dieses Repository wird schrittweise aus dem laufenden System heraus
veröffentlicht. Jeder Baustein wird vor der Veröffentlichung von
organisationsspezifischen Daten befreit und einzeln getestet.

- [x] **Newsletter mit Double-Opt-In** — Anmeldung, Bestätigung,
      Abmeldung, DSGVO-konforme Einwilligungsprotokollierung,
      optionale Anbindung an Majordomo
- [ ] Termin- und Konzertverwaltung mit iCal-Anbindung
- [ ] Adminpanel (Login, Inhaltsverwaltung, Medien-Upload)
- [ ] Mehrsprachigkeit inklusive RTL
- [ ] Cookie-freie Einbettung externer Inhalte mit Einwilligung

## Newsletter-Modul

Was es kann:

- **Double-Opt-In** mit selbst gestalteter, zweisprachiger
  Bestätigungsmail statt der technischen Standardmail der
  Mailinglisten-Software
- **Nachweis der Einwilligung** nach DSGVO Art. 7 Abs. 1: Wortlaut,
  Quelle und Zeitpunkt werden mitgespeichert
- **Ablaufende Bestätigungslinks** — Standard 72 Stunden, einstellbar
- **Zwei getrennte Listen**: offener Newsletter und interner
  Mitgliederverteiler
- **Honeypot** gegen Formular-Bots, ohne Captcha und ohne externe
  Dienste
- **Optionale Majordomo-Anbindung** — ohne sie werden Abonnenten nur
  in der Datenbank geführt

Was es bewusst nicht kann: Newsletter versenden. Dafür ist die
Mailinglisten-Software des Hosters zuständig. Dieses Modul verwaltet
ausschließlich Anmeldung, Einwilligung und Abmeldung.

### Dateien

| Datei | Zweck |
|---|---|
| `newsletter_functions.php` | Kernlogik: Anmeldung, Bestätigung, Abmeldung |
| `newsletter-subscribe.php` | Anmeldeformular |
| `newsletter-confirm.php` | Zielseite des Bestätigungslinks |
| `newsletter-unsubscribe.php` | Abmeldeformular |
| `partials/layout.php` | Minimale Seitenvorlage, austauschbar |
| `config.example.php` | Konfigurationsvorlage |
| `schema.sql` | Datenbankschema |

## Einrichtung

Kurzfassung:

```bash
cp config.example.php config.php
# config.php ausfüllen
mysql -u BENUTZER -p DATENBANK < schema.sql
```

Die ausführliche Anleitung steht in [docs/SETUP.md](docs/SETUP.md),
inklusive Majordomo-Konfiguration und dem Test des kompletten
Anmeldewegs.

## Anforderungen

- PHP 8.1 oder neuer, mit `mbstring` und `pdo_mysql`
- MySQL 5.7 / MariaDB 10.3 oder neuer
- Eine funktionierende `mail()`-Konfiguration
- Optional: Majordomo mit `subscribe_policy = open`

## Lizenz

[AGPL-3.0](LICENSE).

Die AGPL verlangt in § 13, dass Nutzer, die über ein Netzwerk mit der
Software interagieren, Zugang zum Quellcode bekommen. Wer dieses Modul
auf einer öffentlichen Website einsetzt, setzt deshalb einen Hinweis
mit Link zum Quellcode ins Impressum oder in den Seitenfuß.
