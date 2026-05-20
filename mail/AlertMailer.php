<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║   EventHub Pro — mail/AlertMailer.php                        ║
 * ║   Email d'alerte organisateur (seuil 80%)                    ║
 * ║   ENSA Marrakech — Examen PHP Avancé                          ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : ✅ Implémenté — Partie 2.2
 */

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/db.php';

class AlertMailer
{
    /**
     * Envoie l'email d'alerte de capacité à l'organisateur.
     *
     * @param  PDO    $pdo
     * @param  array  $event   Données complètes de l'événement
     * @param  string|null $providedPdfPath Chemin physique optionnel passé depuis le contrôleur
     * @return bool
     */
    public static function sendCapacityAlert(PDO $pdo, array $event, ?string $providedPdfPath = null): bool
    {
        $eventId = (int)$event['id'];

        // ════════════════════════════════════════════════════════════════
        // ✅ PARTIE 2.2.A — Vérifier si l'alerte a déjà été envoyée
        // ════════════════════════════════════════════════════════════════
        // CHOIX TECHNIQUE ET CONCEPTION :
        // Nous utilisons l'Approche 1 (colonne `events.alert_sent`). Avant toute exécution,
        // on revérifie directement l'état en BDD pour parer à toute Race Condition.
        $checkStmt = $pdo->prepare('SELECT alert_sent, organizer_email FROM events WHERE id = :id');
        $checkStmt->execute([':id' => $eventId]);
        $currentEventState = $checkStmt->fetch();

        if (!$currentEventState || (int)$currentEventState['alert_sent'] === 1) {
            return false; // Alerte déjà verrouillée ou traitée par un thread concurrent
        }

        // L'adresse de destination prioritaire est l'organisateur de l'événement.
        // Si non configurée, on utilise l'adresse par défaut de l'examen.
        $organizerEmail = !empty($currentEventState['organizer_email']) ? $currentEventState['organizer_email'] : 'walid.bouarifi@gmail.com';

        // ════════════════════════════════════════════════════════════════
        // ✅ PARTIE 2.2.B — Récupérer ou générer le rapport PDF
        // ════════════════════════════════════════════════════════════════
        if ($providedPdfPath && file_exists($providedPdfPath)) {
            $tempPdf = $providedPdfPath;
            $mustUnlink = false; // Géré par le script parent ou conservé pour archivage
        } else {
            $tempPdf = sys_get_temp_dir() . '/report_event_' . $eventId . '.pdf';
            $mustUnlink = true;

            // Appel dynamique du générateur si le module PDF de la Partie 3 est présent
            if (file_exists(__DIR__ . '/../pdf/report.php')) {
                $_GET['event_id'] = $eventId;
                $_GET['output_mode'] = 'F';
                $_GET['file_path'] = $tempPdf;
                include __DIR__ . '/../pdf/report.php';
            }
        }

        // ════════════════════════════════════════════════════════════════
        // ✅ PARTIE 2.2.C — Charger le template et envoyer l'email
        // ════════════════════════════════════════════════════════════════
        $templatePath = __DIR__ . '/templates/alert.html';
        if (!file_exists($templatePath)) {
            error_log("[EventHub Error] Gabarit d'alerte introuvable : " . $templatePath);
            return false;
        }

        $html = file_get_contents($templatePath);

        // Métriques de remplissage
        $registered = (int)$event['registered_count'] + 1;
        $capacity = (int)$event['capacity'];
        $fillPct = round(($registered / $capacity) * 100);

        // Liens dynamiques
        $baseUrl = "http://" . $_SERVER['HTTP_HOST'] . "/project_exam/Exam_PHP";
        $dashboardLink = $baseUrl . "/index.html"; 

        // Remplacement des jetons d'affichage
        $html = str_replace('{{ORGANIZER_NAME}}', htmlspecialchars($event['organizer_name'] ?? 'Organisateur', ENT_QUOTES, 'UTF-8'), $html);
        $html = str_replace('{{EVENT_TITLE}}',     htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'), $html);
        $html = str_replace('{{FILL_PCT}}',        $fillPct, $html);
        $html = str_replace('{{REGISTERED}}',      $registered, $html);
        $html = str_replace('{{CAPACITY}}',        $capacity, $html);
        $html = str_replace('{{DASHBOARD_LINK}}',  $dashboardLink, $html);
        $html = str_replace('{{YEAR}}',            date('Y'), $html);

        try {
            $mail = createMailer();
            $mail->addAddress($organizerEmail);
            $mail->Subject = '⚠️ Alerte capacité ' . $fillPct . '% — ' . $event['title'];
            $mail->Body    = $html;
            $mail->AltBody = strip_tags($html);

            // Attacher le rapport d'état si le fichier a pu être assemblé
            if (file_exists($tempPdf)) {
                $mail->addAttachment($tempPdf, 'rapport_capacite_' . $eventId . '.pdf');
            }

            $mail->send();

            // Double sécurité : On confirme le basculement permanent du flag en BDD
            $update = $pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id');
            $update->execute([':id' => $eventId]);

            // Nettoyage si fichier temporaire système autonome
            if ($mustUnlink && file_exists($tempPdf)) {
                @unlink($tempPdf);
            }

            return true;

        } catch (\PHPMailer\PHPMailer\Exception $e) {
            logMailError($pdo, 'capacity_alert', $organizerEmail, $e->getMessage());
            return false;
        }
    }
}
