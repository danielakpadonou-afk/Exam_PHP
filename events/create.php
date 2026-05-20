<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║   EventHub Pro — events/create.php                           ║
 * ║   Création d'un événement                                    ║
 * ║   ENSA Marrakech — Examen PHP Avancé                          ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : ✅ Complété — Partie 1.2
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../config/db.php';

// ── Point d'entrée ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée.']);
    exit;
}

// Lecture du body JSON
$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Données JSON invalides.']);
    exit;
}

// CORRECTION 1.2 : Validation des champs obligatoires et assainissement (Sanitization)
$required = ['title', 'description', 'date', 'location', 'capacity', 'category', 'organizer_email'];
$errors = [];

foreach ($required as $field) {
    if (empty($data[$field]) || trim((string)$data[$field]) === '') {
        $errors[] = "Le champ '{$field}' est obligatoire.";
    }
}

// Validation spécifique de l'email et de la capacité
if (isset($data['organizer_email']) && !filter_var($data['organizer_email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "L'adresse email de l'organisateur n'est pas valide.";
}
if (isset($data['capacity']) && (int)$data['capacity'] <= 0) {
    $errors[] = "La capacité doit être un entier supérieur à zéro.";
}

if (!empty($errors)) {
    http_response_code(420); // Code personnalisé ou 400 pour marquer l'erreur de validation
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    $pdo    = getDB();
    $eventId = createEvent($pdo, $data);

    echo json_encode([
        'success'  => true,
        'event_id' => $eventId,
        'message'  => 'Événement créé avec succès.'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// ═════════════════════════════════════════════════════════════════════════
// FONCTION PRINCIPALE — CORRIGÉE ET SÉCURISÉE (Partie 1.2)
// ═════════════════════════════════════════════════════════════════════════

/**
 * Insère un nouvel événement en base de données de manière sécurisée.
 *
 * @param  PDO   $pdo
 * @param  array $data  Données issues et nettoyées du formulaire
 * @return int          Retourne l'ID de la ligne insérée en BDD
 * @throws Exception    En cas d'échec de l'exécution SQL
 */
function createEvent(PDO $pdo, array $data): int
{
    // CORRECTION BUG 1 : Remplacement de la concaténation de chaînes par des marqueurs nommés (:nom).
    // Cela isole complètement l'ordre SQL des valeurs entrantes pour éradiquer tout risque d'injection SQL.
    $sql = "INSERT INTO events (title, description, event_date, location, capacity, category, organizer_email, created_at)
            VALUES (:title, :description, :event_date, :location, :capacity, :category, :organizer_email, NOW())";

    // CORRECTION BUG 2 : Passage obligatoire par prepare() au lieu de query(). 
    // Le pilote compile la structure, et les paramètres seront envoyés séparément de manière étanche.
    $stmt = $pdo->prepare($sql);

    // Nettoyage XSS minimal avant persistance et typage explicite de la capacité en int
    $result = $stmt->execute([
        ':title'           => htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'),
        ':description'     => htmlspecialchars(trim($data['description']), ENT_QUOTES, 'UTF-8'),
        ':event_date'      => $data['date'],
        ':location'        => htmlspecialchars(trim($data['location']), ENT_QUOTES, 'UTF-8'),
        ':capacity'        => (int)$data['capacity'],
        ':category'        => trim($data['category']),
        ':organizer_email' => trim($data['organizer_email'])
    ]);

    // CORRECTION BUG 3 : Au lieu d'un 'return true' arbitraire qui masque les pannes,
    // on vérifie le succès de execute() et on renvoie dynamiquement le dernier identifiant généré.
    if ($result) {
        return (int)$pdo->lastInsertId();
    } else {
        throw new Exception("L'exécution de la requête d'insertion a échoué.");
    }
}