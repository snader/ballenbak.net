# Ballenbak.net (herbouw in PHP 8.4 + MariaDB + jQuery)

Moderne, responsive herbouw van de originele **Ballenbak.net** website (2001–2007), gebaseerd op `ballenbak.sql` en de Wayback Machine screenshots.

## Wat zit erin?
- **Volledige historische data ontsloten** zonder destructieve wijzigingen aan de originele tabellen:
  - Nieuws (`nieuws` + `archief_nieuws`, 2001–2006)
  - Reacties (`reacties` + `archief_reacties`, 40.000+ reacties)
  - Krachttermen (`krachttermen` + reacties)
  - "Dit was geen nieuws / schrijf het onderschrift" (`onderschriftfoto` + `onderschriften`)
  - Huishoudelijke mededelingen & columns (`frontpage` + reacties)
  - Ballenrecensies (`recencies` + reacties)
  - Actieve peiling (`poll` + `poll_stemmen`)
  - Linke linkies (`linkies`), FAQ (`faq` + `faq_groepen`), systeemteksten (`teksten`)
  - Gebruikers / Ballen (`gebruikers`, incl. openbare ballenkaarten zonder e-mail/wachtwoord te lekken)
- **Authentieke Ballenbak-stijl** met paarse gradient headers, 3-koloms portal-layout, dag-gegroepeerde headlines en klikbare retro inline-SVG smilies (`c(*`, `b(*`, `d(*`, `x+`, `y+`, `b++`, `d#`, etc.) + veilige BBCode parser (`[q]`, `[quote]`, `[b]`, `[i]`, `[u]`, `[s]`, `[url]`, `[img]`, `[act]`, etc.).
- **Volledig responsive** (desktop 3-koloms, tablet 2-koloms, mobiel 1-koloms met inklapbaar menu).
- **Oude gebruikers opnieuw actief maken**:
  - Inloggen via `login.php` werkt voor zowel moderne `password_hash()` (bcrypt) als legacy MD5 en oude 4/5-teken codes — en upgrade automatisch naar bcrypt + zet `actief = 1`.
  - Via `activeer.php` kunnen oude gebruikers hun account verifiëren met e-mailadres + beveiligingsvraag/checkcode en een nieuw wachtwoord instellen.
  - Nieuwe bezoekers kunnen registreren via `register.php`.
- **Legacy URL-ondersteuning**: oude links zoals `index.php?onfo=nieuwspart&bericht=3309` en `index.php?onfo=krachttermenpart&bericht=210` worden automatisch omgezet en doorgestuurd.

## Installatie (lokaal met DDEV)
```bash
ddev start
ddev import-db --file=ballenbak.sql
ddev mysql < sql/upgrade_modern.sql
ddev launch
```

> `sql/upgrade_modern.sql` laat alle bestaande tabellen en data intact, vergroot alleen `gebruikers.wachtwoord` naar `VARCHAR(255)` voor `password_hash()`, voegt de `meellijst`-tabel toe, en maakt handige indexen aan voor snelle queries op 40.000+ reacties.

## Productieconfiguratie
Kopieer `config/config.local.example.php` naar `config/config.local.php` en vul je eigen databasegegevens in.

## Originele archiefafbeeldingen
Alle opgeschoonde bestanden uit `sources/` (zonder `Thumbs.db` en `:Zone.Identifier`) zijn gekopieerd naar:
- `assets/fotos/` — 67 historische nieuws-/reactiefoto's (referenties `[img]fotos/...[/img]` en oude `ballenbak.net`/`ballenbak.f2s.com` URL's worden automatisch case-insensitief opgelost).
- `assets/images/` — 106 originele GIF-smilies, iconen en logo's (smilie-codes renderen nu de echte originele `.gif` smilies met inline-SVG fallback).
- `assets/images/c/` — 22 categorie-afbeeldingen voor `nieuws.afb` en `recencies.afb`.
- `assets/images/onderschriften/` — 96 onderschriftfoto's (72/72 uit `onderschriftfoto` gematcht!).

## Volgende stap (later)
- CMS voor beheer van nieuws, krachttermen, mededelingen, onderschriftfoto's, peilingen, linkies, FAQ en gebruikersbeheer (incl. handmatige wachtwoordresets voor slapende accounts zonder beveiligingsvraag).
