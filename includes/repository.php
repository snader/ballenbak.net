<?php
declare(strict_types=1);

/**
 * Repository laag: combineert historische Ballenbak.net tabellen zonder destructieve wijzigingen.
 * - archief_nieuws (ID <= 3237, 2001–apr 2003) + nieuws (ID >= 3238, mei 2003–2006)
 * - archief_reacties + reacties
 * - frontpage (huishoudelijke mededelingen / columns)
 * - krachttermen, onderschriftfoto + onderschriften, recencies, poll, linkies, faq, teksten, gebruikers
 */

/**
 * Laatste X nieuwsberichten (voor voorpagina of linker zijbalk).
 */
function get_latest_news(int $limit = 10, int $offset = 0): array
{
    $limit = max(1, min($limit, 100));
    $offset = max(0, $offset);

    $icoonSelect = news_icoon_column_exists() ? 'icoon' : 'NULL AS icoon';

    $sql = "
        SELECT n.ID, n.kop, n.datum, n.schrijverID, n.Bron, n.BronURL, n.reacties, n.icoon,
               n.bron_tabel, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM (
            SELECT ID, kop, datum, schrijverID, Bron, BronURL, reacties, {$icoonSelect}, 'nieuws' AS bron_tabel FROM nieuws
            UNION ALL
            SELECT ID, kop, datum, schrijverID, Bron, BronURL, reacties, {$icoonSelect}, 'archief' AS bron_tabel FROM archief_nieuws
        ) n
        LEFT JOIN gebruikers g ON g.ID = n.schrijverID
        ORDER BY n.datum DESC, n.ID DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    return attach_reaction_counts('n', db()->query($sql)->fetchAll());
}

/**
 * Totaal aantal nieuwsberichten + filter opties voor het archief.
 */
function get_news_archive(array $filters, int $limit, int $offset): array
{
    $where = [];
    $params = [];

    if (!empty($filters['year'])) {
        $where[] = 'YEAR(n.datum) = ?';
        $params[] = (int) $filters['year'];
    }
    if (!empty($filters['month'])) {
        $where[] = 'MONTH(n.datum) = ?';
        $params[] = (int) $filters['month'];
    }
    if (!empty($filters['source']) && in_array($filters['source'], ['nieuws', 'archief'], true)) {
        $where[] = 'n.bron_tabel = ?';
        $params[] = $filters['source'];
    }
    if (!empty($filters['author_id'])) {
        $where[] = 'n.schrijverID = ?';
        $params[] = (int) $filters['author_id'];
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $icoonSelect = news_icoon_column_exists() ? 'icoon' : 'NULL AS icoon';

    $baseUnion = "
        SELECT ID, kop, datum, schrijverID, Bron, BronURL, reacties, {$icoonSelect}, 'nieuws' AS bron_tabel FROM nieuws
        UNION ALL
        SELECT ID, kop, datum, schrijverID, Bron, BronURL, reacties, {$icoonSelect}, 'archief' AS bron_tabel FROM archief_nieuws
    ";

    $countStmt = db()->prepare("SELECT COUNT(*) FROM ({$baseUnion}) n {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = "
        SELECT n.*, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM ({$baseUnion}) n
        LEFT JOIN gebruikers g ON g.ID = n.schrijverID
        {$whereSql}
        ORDER BY n.datum DESC, n.ID DESC
        LIMIT " . max(1, (int) $limit) . ' OFFSET ' . max(0, (int) $offset);
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return ['total' => $total, 'items' => attach_reaction_counts('n', $stmt->fetchAll())];
}

/**
 * Beschikbare jaren en aantallen voor de archieffilter.
 */
function get_news_years(): array
{
    $sql = "
        SELECT YEAR(datum) AS jaar, COUNT(*) AS aantal
        FROM (
            SELECT datum FROM nieuws
            UNION ALL
            SELECT datum FROM archief_nieuws
        ) t
        WHERE datum > '1999-01-01'
        GROUP BY YEAR(datum)
        ORDER BY jaar DESC
    ";
    return db()->query($sql)->fetchAll();
}

/**
 * Haal één nieuwsbericht op (zoekt in zowel nieuws als archief_nieuws).
 */
function get_news_by_id(int $id): ?array
{
    $sql = "
        SELECT n.*, 'nieuws' AS bron_tabel, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM nieuws n
        LEFT JOIN gebruikers g ON g.ID = n.schrijverID
        WHERE n.ID = ?
        LIMIT 1
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        return $row;
    }

    $sqlArchief = "
        SELECT n.*, 'archief' AS bron_tabel, NULL AS afb, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM archief_nieuws n
        LEFT JOIN gebruikers g ON g.ID = n.schrijverID
        WHERE n.ID = ?
        LIMIT 1
    ";
    $stmt = db()->prepare($sqlArchief);
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Haal vorig/volgend nieuwsbericht op voor prettig doorbladeren.
 */
function get_adjacent_news(int $id, string $datum): array
{
    $baseUnion = "
        SELECT ID, kop, datum FROM nieuws
        UNION ALL
        SELECT ID, kop, datum FROM archief_nieuws
    ";
    $prevStmt = db()->prepare("
        SELECT ID, kop, datum FROM ({$baseUnion}) t
        WHERE (datum < ? OR (datum = ? AND ID < ?))
        ORDER BY datum DESC, ID DESC LIMIT 1
    ");
    $prevStmt->execute([$datum, $datum, $id]);

    $nextStmt = db()->prepare("
        SELECT ID, kop, datum FROM ({$baseUnion}) t
        WHERE (datum > ? OR (datum = ? AND ID > ?))
        ORDER BY datum ASC, ID ASC LIMIT 1
    ");
    $nextStmt->execute([$datum, $datum, $id]);

    return [
        'prev' => $prevStmt->fetch() ?: null,
        'next' => $nextStmt->fetch() ?: null,
    ];
}

/**
 * Haal reacties op voor een item ('n', 'k', 'g', 'r').
 * Combineert voor nieuws zowel reacties als archief_reacties zodat niets verloren gaat.
 */
function get_reactions(string $onderdeel, int $onderdeelId): array
{
    if ($onderdeel === 'n') {
        $sql = "
            SELECT r.ID, r.reactie, r.onderdeel, r.onderdeelID, r.schrijver, r.schrijverID,
                   r.datum, r.tijd, r.bron_tabel, COALESCE(r.ballen, 1) AS ballen,
                   g.nickname AS user_nickname, g.rang AS user_rang
            FROM (
                SELECT ID, reactie, onderdeel, onderdeelID, schrijver, schrijverID, datum, tijd, ballen, 'reacties' AS bron_tabel
                FROM reacties WHERE onderdeel = 'n' AND onderdeelID = ?
                UNION ALL
                SELECT ID, reactie, onderdeel, onderdeelID, schrijver, schrijverID, datum, tijd, ballen, 'archief_reacties' AS bron_tabel
                FROM archief_reacties WHERE onderdeel = 'n' AND onderdeelID = ?
            ) r
            LEFT JOIN gebruikers g ON g.ID = r.schrijverID
            ORDER BY r.datum ASC, r.tijd ASC, r.ID ASC
        ";
        $stmt = db()->prepare($sql);
        $stmt->execute([$onderdeelId, $onderdeelId]);
        return $stmt->fetchAll();
    }

    $sql = "
        SELECT r.ID, r.reactie, r.onderdeel, r.onderdeelID, r.schrijver, r.schrijverID,
               r.datum, r.tijd, r.ballen, 'reacties' AS bron_tabel, g.nickname AS user_nickname, g.rang AS user_rang
        FROM reacties r
        LEFT JOIN gebruikers g ON g.ID = r.schrijverID
        WHERE r.onderdeel = ? AND r.onderdeelID = ?
        ORDER BY r.datum ASC, r.tijd ASC, r.ID ASC
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute([$onderdeel, $onderdeelId]);
    return $stmt->fetchAll();
}

/**
 * Vul overzichtsrijen aan met het werkelijke aantal reacties uit de reactietabellen,
 * zodat de getoonde aantallen overeenkomen met de detailpagina's (inclusief oude
 * archiefberichten waarvan de opgeslagen teller in `archief_nieuws` op 0 staat).
 */
function attach_reaction_counts(string $onderdeel, array $rows): array
{
    if (empty($rows)) {
        return $rows;
    }

    $ids = [];
    foreach ($rows as $row) {
        $id = (int) ($row['ID'] ?? 0);
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    if (empty($ids)) {
        return $rows;
    }

    $idList = array_values($ids);
    $placeholders = implode(',', array_fill(0, count($idList), '?'));
    $params = array_merge([$onderdeel], $idList);

    $counts = [];
    $pdo = db();

    $stmt = $pdo->prepare("
        SELECT onderdeelID, COUNT(*) AS aantal
        FROM reacties
        WHERE onderdeel = ? AND onderdeelID IN ({$placeholders})
        GROUP BY onderdeelID
    ");
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $countRow) {
        $cid = (int) $countRow['onderdeelID'];
        $counts[$cid] = ($counts[$cid] ?? 0) + (int) $countRow['aantal'];
    }

    if ($onderdeel === 'n') {
        $stmt = $pdo->prepare("
            SELECT onderdeelID, COUNT(*) AS aantal
            FROM archief_reacties
            WHERE onderdeel = ? AND onderdeelID IN ({$placeholders})
            GROUP BY onderdeelID
        ");
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $countRow) {
            $cid = (int) $countRow['onderdeelID'];
            $counts[$cid] = ($counts[$cid] ?? 0) + (int) $countRow['aantal'];
        }
    }

    foreach ($rows as &$row) {
        $id = (int) ($row['ID'] ?? 0);
        $row['reacties'] = $counts[$id] ?? 0;
    }
    unset($row);

    return $rows;
}

/**
 * Laatste X reacties voor de linker zijbalk (zoals in screenshots: "00:41 Iraakse ex-minister...").
 */
function get_latest_reactions(int $limit = 20): array
{
    $limit = max(1, min($limit, 50));
    $sql = "
        SELECT r.ID, r.reactie, r.onderdeel, r.onderdeelID, r.schrijver, r.datum, r.tijd
        FROM reacties r
        WHERE r.onderdeel IN ('n', 'k', 'g', 'r')
        ORDER BY r.datum DESC, r.tijd DESC, r.ID DESC
        LIMIT {$limit}
    ";
    return db()->query($sql)->fetchAll();
}

/**
 * Voeg een reactie toe en werk de reactieteller bij in de brontabel.
 */
function add_reaction(string $onderdeel, int $onderdeelId, string $body, string $authorName, ?int $authorId, string $email = ''): array
{
    $allowed = ['n', 'k', 'g', 'r'];
    if (!in_array($onderdeel, $allowed, true)) {
        return ['ok' => false, 'error' => 'Ongeldig onderdeel.'];
    }
    $body = trim($body);
    if (mb_strlen($body, 'UTF-8') < 2) {
        return ['ok' => false, 'error' => 'Typ eerst een echte reactie!'];
    }
    if (mb_strlen($body, 'UTF-8') > 5000) {
        return ['ok' => false, 'error' => 'Je reactie is te lang (maximaal 5000 tekens).'];
    }

    $datum = date('Y-m-d');
    $tijd = date('H:i');
    $authorName = mb_substr(trim($authorName) !== '' ? trim($authorName) : 'Anoniem', 0, 50, 'UTF-8');

    $pdo = db();

    // Controleer of reageren op dit item nog is toegestaan (2026- & 2-maanden/14-dagen regel)
    $parentDatum = null;
    if ($onderdeel === 'n') {
        $parent = get_news_by_id($onderdeelId);
        $parentDatum = $parent ? (string) ($parent['datum'] ?? '') : null;
    } elseif ($onderdeel === 'k') {
        $parent = get_krachtterm_by_id($onderdeelId);
        $parentDatum = $parent ? (string) ($parent['datum'] ?? '') : null;
    } elseif ($onderdeel === 'g') {
        $parent = get_mededeling_by_id($onderdeelId);
        $parentDatum = $parent ? (string) ($parent['datum'] ?? '') : null;
    } elseif ($onderdeel === 'r') {
        $parent = get_recensie_by_id($onderdeelId);
        $parentDatum = $parent ? (string) ($parent['datum'] ?? '') : null;
    }

    if ($parentDatum === null) {
        return ['ok' => false, 'error' => 'Dit bericht bestaat niet (meer).'];
    }

    $existingReactions = get_reactions($onderdeel, $onderdeelId);
    $commentStatus = check_comments_open($parentDatum, $existingReactions, 'reactie', 'reacties');
    if (!$commentStatus['open']) {
        return ['ok' => false, 'error' => $commentStatus['reason']];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO reacties (reactie, onderdeel, onderdeelID, schrijver, schrijverID, datum, email, tijd, ballen)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $stmt->execute([$body, $onderdeel, $onderdeelId, $authorName, $authorId, $datum, mb_substr($email, 0, 150, 'UTF-8'), $tijd]);
    $newId = (int) $pdo->lastInsertId();

    // Update teller in de juiste doeltabel
    if ($onderdeel === 'n') {
        $u1 = $pdo->prepare('UPDATE nieuws SET reacties = reacties + 1 WHERE ID = ?');
        $u1->execute([$onderdeelId]);
        if ($u1->rowCount() === 0) {
            $u2 = $pdo->prepare('UPDATE archief_nieuws SET reacties = reacties + 1 WHERE ID = ?');
            $u2->execute([$onderdeelId]);
        }
    } elseif ($onderdeel === 'k') {
        $pdo->prepare('UPDATE krachttermen SET reacties = reacties + 1 WHERE ID = ?')->execute([$onderdeelId]);
    } elseif ($onderdeel === 'g') {
        $pdo->prepare('UPDATE frontpage SET reacties = reacties + 1 WHERE ID = ?')->execute([$onderdeelId]);
    } elseif ($onderdeel === 'r') {
        $pdo->prepare('UPDATE recencies SET reacties = reacties + 1 WHERE ID = ?')->execute([$onderdeelId]);
    }

    if ($authorId !== null && $authorId > 0) {
        $pdo->prepare('UPDATE gebruikers SET totaal = totaal + 1 WHERE ID = ?')->execute([$authorId]);
    }

    return [
        'ok' => true,
        'reaction' => [
            'ID' => $newId,
            'reactie' => $body,
            'onderdeel' => $onderdeel,
            'onderdeelID' => $onderdeelId,
            'schrijver' => $authorName,
            'schrijverID' => $authorId,
            'datum' => $datum,
            'tijd' => $tijd,
        ],
    ];
}

/**
 * Verwijder een reactie (alleen voor admins; caller moet is_admin() en CSRF controleren).
 * Werkt zowel de reactieteller in het bovenliggende item als gebruikers.totaal veilig bij.
 */
function delete_reaction(int $id, string $sourceTable = 'reacties'): array
{
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Ongeldige reactie-ID.'];
    }
    if (!in_array($sourceTable, ['reacties', 'archief_reacties'], true)) {
        return ['ok' => false, 'error' => 'Ongeldige brontabel.'];
    }

    $pdo = db();
    $stmt = $pdo->prepare("SELECT ID, onderdeel, onderdeelID, schrijverID FROM {$sourceTable} WHERE ID = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['ok' => false, 'error' => 'Reactie niet gevonden (mogelijk al verwijderd).'];
    }

    $pdo->beginTransaction();
    try {
        $del = $pdo->prepare("DELETE FROM {$sourceTable} WHERE ID = ? LIMIT 1");
        $del->execute([$id]);

        $onderdeel = (string) $row['onderdeel'];
        $onderdeelId = (int) $row['onderdeelID'];
        if ($onderdeel === 'n') {
            $u1 = $pdo->prepare('UPDATE nieuws SET reacties = GREATEST(reacties - 1, 0) WHERE ID = ?');
            $u1->execute([$onderdeelId]);
            if ($u1->rowCount() === 0) {
                $u2 = $pdo->prepare('UPDATE archief_nieuws SET reacties = GREATEST(reacties - 1, 0) WHERE ID = ?');
                $u2->execute([$onderdeelId]);
            }
        } elseif ($onderdeel === 'k') {
            $pdo->prepare('UPDATE krachttermen SET reacties = GREATEST(reacties - 1, 0) WHERE ID = ?')->execute([$onderdeelId]);
        } elseif ($onderdeel === 'g') {
            $pdo->prepare('UPDATE frontpage SET reacties = GREATEST(reacties - 1, 0) WHERE ID = ?')->execute([$onderdeelId]);
        } elseif ($onderdeel === 'r') {
            $pdo->prepare('UPDATE recencies SET reacties = GREATEST(reacties - 1, 0) WHERE ID = ?')->execute([$onderdeelId]);
        }

        $authorId = isset($row['schrijverID']) && $row['schrijverID'] !== null ? (int) $row['schrijverID'] : 0;
        if ($authorId > 0) {
            $pdo->prepare('UPDATE gebruikers SET totaal = GREATEST(totaal - 1, 0) WHERE ID = ?')->execute([$authorId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => 'Verwijderen mislukt.'];
    }

    return [
        'ok' => true,
        'onderdeel' => $onderdeel,
        'onderdeelID' => $onderdeelId,
        'message' => 'Reactie verwijderd.',
    ];
}

/**
 * Verwijder een onderschrift (alleen voor admins; caller moet is_admin() en CSRF controleren).
 */
function delete_onderschrift(int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'Ongeldig onderschrift-ID.'];
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT ID, onderdeelID FROM onderschriften WHERE ID = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['ok' => false, 'error' => 'Onderschrift niet gevonden (mogelijk al verwijderd).'];
    }

    $pdo->prepare('DELETE FROM onderschriften WHERE ID = ? LIMIT 1')->execute([$id]);
    $fotoId = (int) $row['onderdeelID'];

    return [
        'ok' => true,
        'foto_id' => $fotoId,
        'message' => 'Onderschrift verwijderd.',
    ];
}

/**
 * URL naar het item waarop gereageerd is.
 */
function reaction_target_url(string $onderdeel, int $onderdeelId): string
{
    return match ($onderdeel) {
        'n' => url('nieuws.php', ['id' => $onderdeelId]),
        'k' => url('krachttermen.php', ['id' => $onderdeelId]),
        'g' => url('mededelingen.php', ['id' => $onderdeelId]),
        'r' => url('recensies.php', ['id' => $onderdeelId]),
        default => url('index.php'),
    };
}

/**
 * Krachttermen.
 */
function get_latest_krachttermen(int $limit = 10): array
{
    $limit = max(1, min($limit, 500));
    $sql = "
        SELECT k.ID, k.krachtterm, k.omschrijving, k.schrijverID, k.datum, k.reacties,
               COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM krachttermen k
        LEFT JOIN gebruikers g ON g.ID = k.schrijverID
        ORDER BY k.datum DESC, k.ID DESC
        LIMIT {$limit}
    ";
    return attach_reaction_counts('k', db()->query($sql)->fetchAll());
}

function get_krachtterm_by_id(int $id): ?array
{
    $stmt = db()->prepare("
        SELECT k.*, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM krachttermen k
        LEFT JOIN gebruikers g ON g.ID = k.schrijverID
        WHERE k.ID = ? LIMIT 1
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Frontpage / Huishoudelijke mededelingen.
 */
function get_latest_mededelingen(int $limit = 10, ?int $status = null): array
{
    $limit = max(1, min($limit, 200));
    $where = $status !== null ? 'WHERE f.status = ?' : '';
    $sql = "
        SELECT f.ID, f.kop, f.nieuws, f.datum, f.status, f.schrijverID, f.Bron, f.BronURL, f.reacties,
               COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM frontpage f
        LEFT JOIN gebruikers g ON g.ID = f.schrijverID
        {$where}
        ORDER BY f.datum DESC, f.ID DESC
        LIMIT {$limit}
    ";
    $stmt = db()->prepare($sql);
    $stmt->execute($status !== null ? [$status] : []);
    return attach_reaction_counts('g', $stmt->fetchAll());
}

function get_mededeling_by_id(int $id): ?array
{
    $stmt = db()->prepare("
        SELECT f.*, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM frontpage f
        LEFT JOIN gebruikers g ON g.ID = f.schrijverID
        WHERE f.ID = ? LIMIT 1
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * "Dit was geen nieuws / schrijf het onderschrift".
 */
function get_latest_onderschrift_foto(): ?array
{
    $stmt = db()->query("
        SELECT f.*,
               (SELECT COUNT(*) FROM onderschriften o WHERE o.onderdeelID = f.ID) AS aantal_onderschriften,
               (SELECT o.reactie FROM onderschriften o WHERE o.onderdeelID = f.ID ORDER BY o.ID DESC LIMIT 1) AS laatste_onderschrift,
               (SELECT o.schrijver FROM onderschriften o WHERE o.onderdeelID = f.ID ORDER BY o.ID DESC LIMIT 1) AS laatste_schrijver
        FROM onderschriftfoto f
        ORDER BY f.datum DESC, f.ID DESC
        LIMIT 1
    ");
    return $stmt->fetch() ?: null;
}

function get_onderschrift_fotos(int $limit = 100): array
{
    $limit = max(1, min($limit, 200));
    $sql = "
        SELECT f.*,
               (SELECT COUNT(*) FROM onderschriften o WHERE o.onderdeelID = f.ID) AS aantal_onderschriften,
               (SELECT o.reactie FROM onderschriften o WHERE o.onderdeelID = f.ID ORDER BY o.ID DESC LIMIT 1) AS laatste_onderschrift
        FROM onderschriftfoto f
        ORDER BY f.datum DESC, f.ID DESC
        LIMIT {$limit}
    ";
    return db()->query($sql)->fetchAll();
}

function get_onderschrift_foto_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM onderschriftfoto WHERE ID = ? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function get_onderschriften_for_foto(int $fotoId): array
{
    $stmt = db()->prepare('SELECT ID, reactie, onderdeelID, schrijver, datum, tijd FROM onderschriften WHERE onderdeelID = ? ORDER BY datum DESC, tijd DESC, ID DESC');
    $stmt->execute([$fotoId]);
    return $stmt->fetchAll();
}

function add_onderschrift(int $fotoId, string $tekst, string $authorName, string $email = ''): array
{
    $tekst = trim($tekst);
    if (mb_strlen($tekst, 'UTF-8') < 2 || mb_strlen($tekst, 'UTF-8') > 500) {
        return ['ok' => false, 'error' => 'Onderschrift moet tussen 2 en 500 tekens zijn.'];
    }
    $foto = get_onderschrift_foto_by_id($fotoId);
    if (!$foto) {
        return ['ok' => false, 'error' => 'Foto niet gevonden.'];
    }

    $existing = get_onderschriften_for_foto($fotoId);
    $commentStatus = check_comments_open((string) ($foto['datum'] ?? ''), $existing, 'onderschrift', 'onderschriften');
    if (!$commentStatus['open']) {
        return ['ok' => false, 'error' => $commentStatus['reason']];
    }

    $datum = date('Y-m-d');
    $tijd = date('H:i');
    $authorName = mb_substr(trim($authorName) !== '' ? trim($authorName) : 'Anoniem', 0, 50, 'UTF-8');

    $stmt = db()->prepare(
        'INSERT INTO onderschriften (reactie, onderdeelID, schrijver, datum, email, tijd)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$tekst, $fotoId, $authorName, $datum, mb_substr($email, 0, 150, 'UTF-8'), $tijd]);
    return [
        'ok' => true,
        'onderschrift' => [
            'ID' => (int) db()->lastInsertId(),
            'reactie' => $tekst,
            'schrijver' => $authorName,
            'datum' => $datum,
            'tijd' => $tijd,
        ],
    ];
}

/**
 * Recensies (tabel `recencies`).
 */
function get_recensies(): array
{
    $rows = db()->query("
        SELECT r.*, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM recencies r
        LEFT JOIN gebruikers g ON g.ID = r.schrijverID
        ORDER BY r.datum DESC, r.ID DESC
    ")->fetchAll();
    return attach_reaction_counts('r', $rows);
}

function get_recensie_by_id(int $id): ?array
{
    $stmt = db()->prepare("
        SELECT r.*, COALESCE(g.nickname, 'Redactie') AS schrijver
        FROM recencies r
        LEFT JOIN gebruikers g ON g.ID = r.schrijverID
        WHERE r.ID = ? LIMIT 1
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Actieve peiling.
 */
function get_active_poll(): ?array
{
    $poll = db()->query('SELECT * FROM poll ORDER BY ID DESC LIMIT 1')->fetch();
    if (!$poll) {
        return null;
    }
    $choices = [];
    $total = 0;
    for ($i = 1; $i <= 5; $i++) {
        $label = trim((string) ($poll["choice{$i}_name"] ?? ''));
        if ($label !== '') {
            $votes = (int) ($poll["choice{$i}"] ?? 0);
            $total += $votes;
            $choices[] = [
                'index' => $i,
                'label' => $label,
                'long_label' => trim((string) ($poll["choice{$i}_name_long"] ?? '')),
                'votes' => $votes,
            ];
        }
    }
    $poll['choices'] = $choices;
    $poll['totaal_berekend'] = $total;
    return $poll;
}

function vote_poll(int $pollId, int $choiceIndex): array
{
    if ($choiceIndex < 1 || $choiceIndex > 5) {
        return ['ok' => false, 'error' => 'Kies een geldige optie.'];
    }
    $poll = get_active_poll();
    if (!$poll || (int) $poll['ID'] !== $pollId) {
        return ['ok' => false, 'error' => 'Deze peiling bestaat niet meer.'];
    }
    $valid = false;
    foreach ($poll['choices'] as $c) {
        if ($c['index'] === $choiceIndex) {
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        return ['ok' => false, 'error' => 'Ongeldige keuze voor deze peiling.'];
    }

    // Check sessie-cookie zodat er niet per ongeluk dubbel wordt gestemd
    if (!empty($_SESSION['_voted_polls'][$pollId])) {
        return ['ok' => false, 'error' => 'Je hebt al gestemd op deze peiling!'];
    }

    $col = "choice{$choiceIndex}";
    $stmt = db()->prepare("UPDATE poll SET {$col} = {$col} + 1, totaal = totaal + 1 WHERE ID = ?");
    $stmt->execute([$pollId]);

    try {
        $uid = is_logged_in() ? (int) current_user()['ID'] : 0;
        db()->prepare('INSERT INTO poll_stemmen (gebruikersID, time, waarde) VALUES (?, ?, ?)')->execute([$uid, time(), $choiceIndex]);
    } catch (Throwable) {
        // Negeer als tabelstructuur nog niet is uitgebreid
    }

    $_SESSION['_voted_polls'][$pollId] = true;

    return ['ok' => true, 'poll' => get_active_poll()];
}

/**
 * Linke linkies.
 */
function get_linkies(): array
{
    return db()->query('SELECT ID, itemID, linknaam, link, newbrowser, linksort FROM linkies ORDER BY linksort ASC, ID ASC')->fetchAll();
}

/**
 * FAQ en groepen.
 */
function get_faq_grouped(): array
{
    $groups = db()->query('SELECT ID, groep, sort FROM faq_groepen ORDER BY sort DESC, ID ASC')->fetchAll();
    $items = db()->query("SELECT ID, groepID, vraag, antwoord, sort, active FROM faq WHERE active = 'y' ORDER BY sort DESC, ID ASC")->fetchAll();
    $allItems = empty($items)
        ? db()->query('SELECT ID, groepID, vraag, antwoord, sort, active FROM faq ORDER BY sort DESC, ID ASC')->fetchAll()
        : $items;

    $grouped = [];
    foreach ($groups as $g) {
        $grouped[(int) $g['ID']] = [
            'groep' => $g['groep'],
            'items' => [],
        ];
    }
    $grouped[0] = ['groep' => 'Overige vragen', 'items' => []];

    foreach ($allItems as $item) {
        $gid = (int) $item['groepID'];
        if (!isset($grouped[$gid])) {
            $gid = 0;
        }
        $grouped[$gid]['items'][] = $item;
    }

    return array_filter($grouped, static fn(array $g): bool => !empty($g['items']));
}

/**
 * Systeemteksten (`teksten` tabel).
 */
function get_tekst(string $item): ?array
{
    $stmt = db()->prepare('SELECT ID, item, titel, tekst FROM teksten WHERE item = ? LIMIT 1');
    $stmt->execute([$item]);
    return $stmt->fetch() ?: null;
}

/**
 * Publieke gebruikerslijst (zonder e-mail, wachtwoord, IP of checkcode!).
 */
function get_public_users(int $limit = 200): array
{
    $limit = max(1, min($limit, 500));
    $sql = "
        SELECT g.ID, g.nickname, g.zichtbaar, g.actief, g.rang, g.woonplaats,
               g.homepage, g.geboortejaar, g.geslacht, g.opmerking, g.totaal, g.stemmen,
               (
                 (SELECT COUNT(*) FROM nieuws n WHERE n.schrijverID = g.ID) +
                 (SELECT COUNT(*) FROM archief_nieuws an WHERE an.schrijverID = g.ID)
               ) AS aantal_nieuws,
               (SELECT COUNT(*) FROM krachttermen k WHERE k.schrijverID = g.ID) AS aantal_krachttermen
        FROM gebruikers g
        ORDER BY (g.rang = 'a') DESC, (g.rang = 'u') DESC, g.actief DESC, g.totaal DESC, g.nickname ASC
        LIMIT {$limit}
    ";
    return db()->query($sql)->fetchAll();
}

function get_public_user_by_id(int $id): ?array
{
    $stmt = db()->prepare("
        SELECT g.ID, g.nickname, g.zichtbaar, g.actief, g.rang, g.woonplaats,
               g.homepage, g.geboortejaar, g.geslacht, g.eetvoorkeur, g.opmerking, g.totaal, g.stemmen,
               COALESCE(g.ballen, 1) AS ballen,
               (
                 (SELECT COUNT(*) FROM nieuws n WHERE n.schrijverID = g.ID) +
                 (SELECT COUNT(*) FROM archief_nieuws an WHERE an.schrijverID = g.ID)
               ) AS aantal_nieuws,
               (SELECT COUNT(*) FROM krachttermen k WHERE k.schrijverID = g.ID) AS aantal_krachttermen
        FROM gebruikers g
        WHERE g.ID = ? LIMIT 1
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Zoeken in publieke site-inhoud. Reactietabellen worden bewust niet doorzocht.
 */
function search_ballenbak(string $query, string $scope = 'alles', int $limit = 40): array
{
    $q = trim($query);
    if (mb_strlen($q, 'UTF-8') < 2) {
        return search_empty_results();
    }
    $like = '%' . $q . '%';
    $limit = max(1, min($limit, 100));
    $out = search_empty_results();

    if ($scope === 'alles' || $scope === 'nieuws') {
        $icoonSelect = news_icoon_column_exists() ? 'icoon' : 'NULL AS icoon';
        $stmt = db()->prepare("
            SELECT n.ID, n.kop, n.datum, n.reacties, n.icoon, n.bron_tabel, COALESCE(g.nickname, 'Redactie') AS schrijver
            FROM (
                SELECT ID, kop, nieuws, datum, schrijverID, reacties, {$icoonSelect}, 'nieuws' AS bron_tabel FROM nieuws
                UNION ALL
                SELECT ID, kop, nieuws, datum, schrijverID, reacties, {$icoonSelect}, 'archief' AS bron_tabel FROM archief_nieuws
            ) n
            LEFT JOIN gebruikers g ON g.ID = n.schrijverID
            WHERE n.kop LIKE ? OR n.nieuws LIKE ?
            ORDER BY n.datum DESC, n.ID DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like]);
        $out['nieuws'] = attach_reaction_counts('n', $stmt->fetchAll());
    }

    if ($scope === 'alles' || $scope === 'krachttermen') {
        $stmt = db()->prepare("
            SELECT k.ID, k.krachtterm, k.omschrijving, k.datum, k.reacties
            FROM krachttermen k
            WHERE k.krachtterm LIKE ? OR k.omschrijving LIKE ?
            ORDER BY k.datum DESC, k.ID DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like]);
        $out['krachttermen'] = $stmt->fetchAll();
    }

    if ($scope === 'alles' || $scope === 'mededelingen') {
        $stmt = db()->prepare("
            SELECT f.ID, f.kop, f.datum, f.status, f.reacties
            FROM frontpage f
            WHERE f.kop LIKE ? OR f.nieuws LIKE ?
            ORDER BY f.datum DESC, f.ID DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like]);
        $out['mededelingen'] = $stmt->fetchAll();
    }

    if ($scope === 'alles' || $scope === 'onderschriften') {
        $stmt = db()->prepare("
            SELECT f.ID, f.foto, f.datum, f.bron
            FROM onderschriftfoto f
            WHERE f.foto LIKE ? OR f.bron LIKE ?
            ORDER BY f.datum DESC, f.ID DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like]);
        $out['onderschriften'] = $stmt->fetchAll();
    }

    if ($scope === 'alles' || $scope === 'recensies') {
        $stmt = db()->prepare("
            SELECT r.ID, r.kop, r.nieuws, r.datum, COALESCE(g.nickname, 'Redactie') AS schrijver
            FROM recencies r
            LEFT JOIN gebruikers g ON g.ID = r.schrijverID
            WHERE r.kop LIKE ? OR r.nieuws LIKE ?
            ORDER BY r.datum DESC, r.ID DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like]);
        $out['recensies'] = $stmt->fetchAll();
    }

    if ($scope === 'alles' || $scope === 'linkies') {
        $stmt = db()->prepare("
            SELECT l.ID, l.linknaam, l.link
            FROM linkies l
            WHERE l.linknaam LIKE ? OR l.link LIKE ?
            ORDER BY l.linksort ASC, l.ID ASC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like]);
        $out['linkies'] = $stmt->fetchAll();
    }

    if ($scope === 'alles' || $scope === 'faq') {
        $stmt = db()->prepare("
            SELECT q.ID, q.vraag, q.antwoord
            FROM faq q
            WHERE q.active = 'y' AND (q.vraag LIKE ? OR q.antwoord LIKE ?)
            ORDER BY q.sort DESC, q.ID ASC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like]);
        $out['faq'] = $stmt->fetchAll();
    }

    if ($scope === 'alles' || $scope === 'teksten') {
        $stmt = db()->prepare("
            SELECT t.ID, t.item, t.titel, t.tekst
            FROM teksten t
            WHERE t.item LIKE ? OR t.titel LIKE ? OR t.tekst LIKE ?
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like, $like]);
        $out['teksten'] = $stmt->fetchAll();
    }

    if ($scope === 'alles' || $scope === 'gebruikers') {
        $stmt = db()->prepare("
            SELECT g.ID, g.nickname, g.woonplaats, g.opmerking
            FROM gebruikers g
            WHERE g.zichtbaar = 'y' AND (g.nickname LIKE ? OR g.woonplaats LIKE ? OR g.opmerking LIKE ?)
            ORDER BY g.nickname ASC
            LIMIT {$limit}
        ");
        $stmt->execute([$like, $like, $like]);
        $out['gebruikers'] = $stmt->fetchAll();
    }

    return $out;
}

function search_empty_results(): array
{
    return [
        'nieuws' => [],
        'krachttermen' => [],
        'mededelingen' => [],
        'onderschriften' => [],
        'recensies' => [],
        'linkies' => [],
        'faq' => [],
        'teksten' => [],
        'gebruikers' => [],
    ];
}

/**
 * Kerncijfers voor de archief/statistiek-balk.
 */
function get_site_stats(): array
{
    static $stats = null;
    if ($stats !== null) {
        return $stats;
    }
    $pdo = db();
    $stats = [
        'nieuws' => (int) $pdo->query('SELECT (SELECT COUNT(*) FROM nieuws) + (SELECT COUNT(*) FROM archief_nieuws)')->fetchColumn(),
        'reacties' => (int) $pdo->query('SELECT (SELECT COUNT(*) FROM reacties) + (SELECT COUNT(*) FROM archief_reacties)')->fetchColumn(),
        'krachttermen' => (int) $pdo->query('SELECT COUNT(*) FROM krachttermen')->fetchColumn(),
        'users' => (int) $pdo->query('SELECT COUNT(*) FROM gebruikers')->fetchColumn(),
        'active_users' => (int) $pdo->query('SELECT COUNT(*) FROM gebruikers WHERE actief = 1')->fetchColumn(),
        'fotos' => (int) $pdo->query('SELECT COUNT(*) FROM onderschriftfoto')->fetchColumn(),
        'onderschriften' => (int) $pdo->query('SELECT COUNT(*) FROM onderschriften')->fetchColumn(),
    ];
    return $stats;
}

/**
 * Meellijst aanmelding opslaan (gebruikt moderne tabel `meellijst`).
 */
function subscribe_meellijst(string $email): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Vul een geldig e-mailadres in.'];
    }
    try {
        $stmt = db()->prepare(
            'INSERT INTO meellijst (email, ip, actief) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE actief = 1'
        );
        $stmt->execute([$email, client_ip()]);
        return ['ok' => true, 'message' => 'Je staat weer op de Ballenbak meellijst!'];
    } catch (Throwable) {
        return ['ok' => false, 'error' => 'Meellijst-tabel is nog niet aangemaakt. Voer sql/upgrade_modern.sql uit.'];
    }
}
