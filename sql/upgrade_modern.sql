-- Ballenbak.net moderne upgrade-migratie
-- Voer dit script uit NA het importeren van ballenbak.sql.
-- Alle oorspronkelijke tabellen en data blijven volledig intact!

-- 1. Vergroot wachtwoordkolom zodat moderne password_hash() (bcrypt/argon2) past.
--    Oude 4/5-teken codes en MD5 hashes blijven bewaard en worden transparant geüpgraded bij login.
ALTER TABLE `gebruikers`
    MODIFY COLUMN `wachtwoord` VARCHAR(255) NOT NULL DEFAULT '',
    MODIFY COLUMN `antwoord` VARCHAR(255) NOT NULL DEFAULT '',
    MODIFY COLUMN `ip` VARCHAR(45) NOT NULL DEFAULT '';

-- Moderatiesysteem: gebruikersballetjes en dagelijkse toekenningen.
ALTER TABLE `gebruikers`
    ADD COLUMN IF NOT EXISTS `ballen` INT(11) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `laatste_ballen_toekenning` INT(11) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `eetvoorkeur` VARCHAR(32) NOT NULL DEFAULT '' AFTER `geslacht`;
UPDATE `gebruikers` SET `ballen` = 1 WHERE `ballen` = 0;

-- Reacties beginnen met 1 balletje. Moderatiepunten worden cumulatief opgeslagen.
ALTER TABLE `reacties`
    ADD COLUMN IF NOT EXISTS `ballen` INT(11) NOT NULL DEFAULT 1;
ALTER TABLE `archief_reacties`
    ADD COLUMN IF NOT EXISTS `ballen` INT(11) NOT NULL DEFAULT 1;
UPDATE `reacties` SET `ballen` = 1 WHERE `ballen` IS NULL;
UPDATE `archief_reacties` SET `ballen` = 1 WHERE `ballen` IS NULL;

CREATE TABLE IF NOT EXISTS `reactie_moderaties` (
    `bron` VARCHAR(20) NOT NULL,
    `reactieID` INT(11) NOT NULL,
    `moderatorID` INT(11) NOT NULL,
    `punten` TINYINT NOT NULL,
    `gewijzigd_op` INT(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (`bron`, `reactieID`, `moderatorID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Voeg IP-kolom en pollID toe aan poll_stemmen voor betere herhalingscontrole (anoniem of ingelogd).
ALTER TABLE `poll_stemmen`
    ADD COLUMN IF NOT EXISTS `pollID` INT(11) NOT NULL DEFAULT 0 AFTER `id`,
    ADD COLUMN IF NOT EXISTS `ip` VARCHAR(45) NOT NULL DEFAULT '' AFTER `gebruikersID`;

-- 3. Moderne meellijst-tabel voor nieuwsbriefaanmeldingen vanaf de voorpagina.
CREATE TABLE IF NOT EXISTS `meellijst` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(190) NOT NULL,
    `ip` VARCHAR(45) NOT NULL DEFAULT '',
    `actief` TINYINT(1) NOT NULL DEFAULT 1,
    `aangemeld_op` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_meellijst_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Onderwerp-icoon kolom (max. 30 vaste categorieën) voor snelle O(1) weergave op homepage/archief.
--    Vul deze kolom via: php scripts/classify_icons.php of sql/update_nieuws_icoon.sql
ALTER TABLE `nieuws`
    ADD COLUMN IF NOT EXISTS `icoon` VARCHAR(24) NULL DEFAULT NULL;
ALTER TABLE `archief_nieuws`
    ADD COLUMN IF NOT EXISTS `icoon` VARCHAR(24) NULL DEFAULT NULL;

-- 5. Handige datum- en onderdeel-indexen voor snelle sortering/filtering op 40.000+ reacties.
CREATE INDEX IF NOT EXISTS `idx_nieuws_datum` ON `nieuws` (`datum`, `ID`);
CREATE INDEX IF NOT EXISTS `idx_archief_nieuws_datum` ON `archief_nieuws` (`datum`, `ID`);
CREATE INDEX IF NOT EXISTS `idx_reacties_onderdeel_lookup` ON `reacties` (`onderdeel`, `onderdeelID`, `ID`);
CREATE INDEX IF NOT EXISTS `idx_reacties_datum_tijd` ON `reacties` (`datum`, `tijd`, `ID`);
CREATE INDEX IF NOT EXISTS `idx_archief_reacties_lookup` ON `archief_reacties` (`onderdeel`, `onderdeelID`, `ID`);
CREATE INDEX IF NOT EXISTS `idx_krachttermen_datum` ON `krachttermen` (`datum`, `ID`);
CREATE INDEX IF NOT EXISTS `idx_frontpage_datum` ON `frontpage` (`datum`, `ID`);
CREATE INDEX IF NOT EXISTS `idx_onderschriften_foto` ON `onderschriften` (`onderdeelID`, `ID`);

-- 5. Bijgewerkte Ballenbak.net disclaimer (tijdcapsule t/m 2026 + verlengsnoer in de regen).
UPDATE `teksten`
SET `titel` = 'Disclaimer',
    `tekst` = 'Ballenbak.net is een open gemeenschap en bestaat uitsluitend uit informatie gegenereerd door diezelfde open gemeenschap. Het is dan ook onmogelijk voor Ballenbak.net om alle informatie te controleren en indien nodig te filteren. Eventuele serieuze verzoeken tot het wijzigen of verwijderen van informatie zullen dan ook gehonoreerd worden.\n\n[b]Tijdcapsule & oude meuk:[/b] Alles wat hier staat met een datum van vóór 2027 (teruggaand tot 2001) is afkomstig uit een ander internettijdperk. Grappen, uitspraken en wereldbeelden uit die periode reflecteren niet per se de huidige mening van de oorspronkelijke plaatsers, laat staan die van de beheerders. We laten dit bewust online staan voor geschiedkundige doeleinden (en een gezonde dosis plaatsvervangende schaamte).\n\n[b]Niet onze mening:[/b] Het (automatisch) plaatsen van nieuws, krachttermen, citaten, reacties en opmerkingen wil niet zeggen dat Ballenbak.net de mening van de schrijver of poneerder deelt.\n\n[b]Geen aansprakelijkheid:[/b] Ballenbak.net is niet aansprakelijk voor schade als gevolg van onjuistheden, problemen veroorzaakt door, of inherent aan het verspreiden van de informatie via Ballenbak.net.\n\n[b]Zelfregulering:[/b] Ballenbak.net behoudt zich het recht voor in te grijpen waar nodig. Tevens wordt van Ballenbak.net-bezoekers verwacht dat zij enige controle uitoefenen op medegebruikers; zo kunnen we als gemeenschap Ballenbak.net schoon, leuk en actueel houden.\n\n[b]Krachttermen:[/b] De woorden in de krachttermenlijst van Ballenbak.net zijn voor iedereen beschikbaar en mogen dan ook door iedereen gebruikt en gekopieerd worden. Ingezonden krachttermen worden slechts geplaatst indien ze duidelijk in het geheel van de krachttermenlijst passen.\n\n[b]Geen winstoogmerk:[/b] Ballenbak.net is geen commerciële website en streeft geen commerciële doeleinden na. Eventuele inkomsten die via de pagina\'s verkregen worden, vloeien automatisch terug in de gemeenschap in de vorm van gemaakte kosten en bijvoorbeeld festiviteiten.\n\n[b]Risicovolle omgevingen:[/b] Het is mogelijk dat de verzameling ponaties informatie biedt voor personen die direct verbonden zijn aan het gebodene. Deze ponaties, alsmede de overige informatie, zijn niet foutloos en zijn nadrukkelijk niet onderworpen, geschreven of bedoeld voor gebruik als handleiding in risicovolle omgevingen waar een foutloze werking essentieel is—zoals bij gebruik in nucleaire faciliteiten, vliegtuignavigatie of -communicatie, luchtverkeersleiding, medische apparatuur met levensinstandhoudende functies, of wapensystemen—waarbij een storing als gevolg van de informatie op deze website lichamelijk letsel, overlijden of ernstige schade aan het milieu zou kunnen veroorzaken. In het verlengde daarvan: gebruik dit verlengsnoer ook niet in de regen.'
WHERE `item` = 'disclaimer';

-- 6. Bijgewerkte Ballenbak.net voorwaarden (Huisregels & Moderatie).
UPDATE `teksten`
SET `titel` = 'Huisregels & Moderatie – Ballenbak.net',
    `tekst` = 'Ballenbak.net eist dat zijn bezoekers zich gedragen naar algemeen geaccepteerde maatstaven. Aangezien "algemeen geaccepteerd" op het internet soms een rekbaar begrip is, heeft Ballenbak.net sinds 2007 een moderatiesysteem in gebruik genomen om eventueel wangedrag te bestraffen (en heel soms iets te belonen).\n\n[b]De bezem erdoor:[/b] Ballenbak.net behoudt zich het recht voor niet-kuise, kwetsende, aanstootgevende of commerciële advertenties en berichten te weigeren of zonder pardon te verwijderen. We behouden ons verder het recht voor om bezoekers zonder opgaaf van reden uit te sluiten van elk gebruik van de website indien in strijd wordt gehandeld met de wet, de openbare orde, de goede zeden, deze voorwaarden of het goede humeur van de beheerder.\n\n[b]Balletjes sparen voor de braafste:[/b] Via het moderatiesysteem kan een geregistreerde bezoeker bij exceptioneel goed en vooral gewenst gedrag Balletjes verzamelen. Deze leiden uiteindelijk tot meer mogelijkheden op de website—al zijn ze uiteraard niet inwisselbaar tegen contanten, eeuwig leven of een bos bloemen. En nee, ze mogen ook niet mee naar huis.\n\n[b]De stekker eruit (geen garanties):[/b] Ballenbak.net draait op onzin met een verlengsnoer en kan daarom op geen enkele wijze het foutloos en continu functioneren van de website garanderen. Iedere verdere aansprakelijkheid van Ballenbak.net voor gevolgschade is uitgesloten. Onder gevolgschade wordt in dit verband in ieder geval verstaan:\na. winstderving en gemiste besparingen (mocht je hier je bedrijfsmodel op gebaseerd hebben);\nb. verliezen (financieel, emotioneel of je zelfrespect);\nc. kosten gemaakt ter voorkoming of vaststelling van gevolgschade; en\nd. vermissing, verwisseling of beschadiging van elektronische gegevens en/of schade door vertraging in het transport van het dataverkeer.\n\n[b]Exit Ballenbak:[/b] Elke bezoeker riskeert door wangedrag volledig en zonder pardon uitgesloten te worden van Ballenbak.net. Dat betekent niet alleen een digitale deur in je gezicht, maar ook dat je weer naar buiten moet.\n\n[b]Handtekening:[/b] Door te registreren gaat de bezoeker automatisch akkoord met alle voorwaarden zoals in de punten hierboven genoemd. Zonder te lezen, zoals dat hoort op het internet.'
WHERE `item` = 'voorwaarden';
