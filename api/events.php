<?php
// ═════════════════════════════════════════════════════════════════════════
// ✅ IMPLÉMENTATION — searchEvents() AVEC FILTRES DYNAMIQUES ET PAGINATION
// ═════════════════════════════════════════════════════════════════════════

/**
 * Recherche des événements avec filtres combinables et pagination intégrée.
 */
function searchEvents(
    PDO    $pdo,
    string $keyword   = '',
    string $category  = '',
    string $dateFrom  = '',
    string $dateTo    = '',
    bool   $hasPlaces = false,
    int    $page      = 1,
    int    $perPage   = 6
): array {

    // Requête principale fournie récupérant les calculs métiers requis par le barème
    $baseSelect = "SELECT e.id,
                          e.title,
                          e.description,
                          e.event_date,
                          e.location,
                          e.capacity,
                          e.category,
                          e.organizer_email,
                          COUNT(r.id)                                  AS registered_count,
                          (e.capacity - COUNT(r.id))                   AS available_places,
                          ROUND(COUNT(r.id) / e.capacity * 100)        AS fill_percentage
                   FROM   events e
                   LEFT JOIN registrations r ON r.event_id = e.id";

    $conditions = [];
    $bindings   = [];

    // 1. Filtre textuel : recherche par mot-clé dans le titre ou la description
    if ($keyword !== '') {
        $conditions[] = '(e.title LIKE :keyword OR e.description LIKE :keyword)';
        $bindings[':keyword'] = '%' . $keyword . '%';
    }

    // 2. Filtre catégoriel exact
    if ($category !== '') {
        $conditions[] = 'e.category = :category';
        $bindings[':category'] = $category;
    }

    // 3. Filtre de date minimale
    if ($dateFrom !== '') {
        $conditions[] = 'e.event_date >= :dateFrom';
        $bindings[':dateFrom'] = $dateFrom . ' 00:00:00';
    }

    // 4. Filtre de date maximale
    if ($dateTo !== '') {
        $conditions[] = 'e.event_date <= :dateTo';
        $bindings[':dateTo'] = $dateTo . ' 23:59:59';
    }

    // 5. Filtre de disponibilité : pour exclure les événements pleins, on applique une clause 
    // de filtrage via une sous-requête rapide pour isoler les capacités supérieures aux inscriptions.
    if ($hasPlaces) {
        $conditions[] = 'e.capacity > (SELECT COUNT(*) FROM registrations r2 WHERE r2.event_id = e.id)';
    }

    // Assemblage de la clause WHERE si des filtres sont actifs
    $whereClause = '';
    if (!empty($conditions)) {
        $whereClause = ' WHERE ' . implode(' AND ', $conditions);
    }

    // --- REQUÊTE DE COMPTAGE (TOTAL) POUR LA PAGINATION ---
    // Pour renvoyer le total réel sans subir le LIMIT, on lance un décompte rapide en amont.
    $countSql = "SELECT COUNT(DISTINCT e.id) FROM events e" . $whereClause;
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($bindings);
    $total = (int)$countStmt->fetchColumn();

    // --- CONSTRUCTION DE LA REQUÊTE FINALE AVEC PAGINATION ---
    $sql = $baseSelect . $whereClause . ' GROUP BY e.id ORDER BY e.event_date ASC';

    // Calcul de la position de départ (Offset)
    $offset = ($page - 1) * $perPage;
    $sql .= " LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);

    // Liaison manuelle des paramètres de filtrage
    foreach ($bindings as $param => $value) {
        $stmt->bindValue($param, $value);
    }
    
    // PHP force le typage string par défaut sur le execute(). Pour LIMIT et OFFSET,
    // on doit forcer le type PARAM_INT pour éviter une anomalie de syntaxe MySQL.
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return ['events' => $events, 'total' => $total];
}