<?php
// ════════════════════════════════════════════════════════════════════
    // ✅ PARTIE 2.1 — Insérer l'inscription
    // ════════════════════════════════════════════════════════════════════
    // Démarrage d'une transaction pour garantir la cohérence des écritures et des alertes
    $pdo->beginTransaction();

    // Génération d'un jeton unique hautement sécurisé
    $token = bin2hex(random_bytes(32));

    $stmt = $pdo->prepare(
        'INSERT INTO registrations (event_id, name, email, token, registered_at) 
         VALUES (:event_id, :name, :email, :token, NOW())'
    );
    $stmt->execute([
        ':event_id' => $eventId,
        ':name'     => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        ':email'    => $email,
        ':token'    => $token
    ]);

    $registrationId = (int)$pdo->lastInsertId();

    // ════════════════════════════════════════════════════════════════════
    // ✅ PARTIE 2.1 — Envoyer l'email de confirmation
    // ════════════════════════════════════════════════════════════════════
    // On charge les classes d'envoi de mail nécessaires
    require_once __DIR__ . '/../mail/SendConfirmation.php';
    require_once __DIR__ . '/../mail/AlertMailer.php';

    $mailSent = false;
    try {
        // Envoi effectif de l'email de confirmation au participant
        $mailSent = SendConfirmation::send($pdo, $event, $name, $email, $token);
    } catch (Exception $e) {
        // Log de l'anomalie dans mail_logs via une fonction dédiée ou un log système
        error_log("[EventHub Mail Error] Échec de l'envoi à {$email} : " . $e->getMessage());
    }

    // ════════════════════════════════════════════════════════════════════
    // ✅ PARTIE 2.2 — Détecter le seuil 80% et envoyer l'alerte organisateur
    // ════════════════════════════════════════════════════════════════════
    $newCount = (int)$event['registered_count'] + 1;
    $pct      = ($newCount / (int)$event['capacity']) * 100;
    $alertSent = false;

    // RÈGLE ET CONCEPTION ANTI-DOUBLON :
    // Pour empêcher l'envoi répétitif de l'alerte des 80% à chaque nouvel inscrit subséquent,
    // on évalue si le pourcentage requis est franchi ET si le drapeau `alert_sent` est toujours à 0.
    // Dès que le seuil est validé, on bascule immédiatement `alert_sent` à 1 en BDD dans la transaction.
    if ($pct >= 80 && (int)$event['alert_sent'] === 0) {
        
        // 1. Passage du flag à 1 immédiatement pour couper court aux requêtes concurrentes simultanées
        $updateAlert = $pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id');
        $updateAlert->execute([':id' => $eventId]);

        // 2. Inclusion dynamique du script de génération de rapport PDF (instancie ou génère le fichier physique)
        // Note : Le script pdf/report.php doit générer un fichier temporaire sur le serveur.
        $pdfPath = __DIR__ . '/../uploads/reports/rapport_event_' . $eventId . '.pdf';
        
        // Création du dossier temporaire s'il n'existe pas
        if (!is_dir(dirname($pdfPath))) {
            mkdir(dirname($pdfPath), 0777, true);
        }

        // On définit temporairement des variables globales ou d'environnement pour le script externe pdf/report.php
        $_GET['event_id'] = $eventId; 
        $_GET['output_mode'] = 'F'; // Mode F = Écriture sur le disque (File)
        $_GET['file_path'] = $pdfPath;
        
        try {
            // Inclusion du générateur PDF qui intercepte l'identifiant pour assembler le fichier physique
            if (file_exists(__DIR__ . '/../pdf/report.php')) {
                include __DIR__ . '/../pdf/report.php';
            }
            
            // Envoi de l'alerte email avec la pièce jointe PDF à l'adresse organisateur fournie
            $alertSent = AlertMailer::sendCapacityAlert($pdo, $event, $pdfPath);
        } catch (Exception $e) {
            error_log("[EventHub Alert Error] Erreur lors de la chaîne d'alerte des 80% : " . $e->getMessage());
        }
    }

    // Validation définitive des opérations en base de données
    $pdo->commit();

    // ════════════════════════════════════════════════════════════════════
    // ✅ PARTIE 4.1 — Retourner la réponse JSON finale attendue
    // ════════════════════════════════════════════════════════════════════
    echo json_encode([
        'success'         => true,
        'registration_id' => $registrationId,
        'token'           => $token,
        'capacity_pct'    => round($pct),
        'is_full'         => ($newCount >= (int)$event['capacity']),
        'alert_sent'      => $alertSent
    ]);

} catch (PDOException $e) {
    // Annulation immédiate en cas de crash SQL pour préserver l'intégrité de la BDD
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[EventHub] register.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Erreur serveur interne lors de l\'inscription.']);
}
