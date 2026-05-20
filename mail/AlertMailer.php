<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — mail/AlertMailer.php                        ║
 * ║  Email d'alerte organisateur (seuil 80%)                    ║
 * ║  ENSA Marrakech — Examen PHP Avancé                         ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : 🔴 À compléter — Partie 2.2
 *
 * APPELÉ DEPUIS : events/register.php quand taux >= 80%
 *
 * QUESTION DE CONCEPTION (à répondre dans CHOIX_TECHNIQUES.md) :
 *   Comment éviter d'envoyer cet email plusieurs fois pour le même
 *   événement quand plusieurs personnes s'inscrivent rapidement ?
 *   Implémentez votre solution dans sendCapacityAlert() et commentez-la.
 */

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../pdf/report.php';

class AlertMailer
{
    /**
     * Envoie l'email d'alerte de capacité à l'organisateur.
     *
     * @param  PDO   $pdo
     * @param  array $event   Données complètes de l'événement
     * @return bool
     */
    public static function sendCapacityAlert(PDO $pdo, array $event): bool
    {
        // ════════════════════════════════════════════════════════════════
        // TODO 2.2.A — Vérifier si l'alerte a déjà été envoyée
        // ════════════════════════════════════════════════════════════════
        //
        // QUESTION DE CONCEPTION : plusieurs approches sont valides.
        // Choisissez-en une, implémentez-la, et justifiez-la ici.
        //
        // Approche 1 — Colonne en base de données :
        //   Vérifier events.alert_sent = 1
        //   Si déjà envoyé → return false (sans envoyer)
        //
        // Approche 2 — Table mail_logs :
        //   Vérifier si un log de type 'capacity_alert' existe pour cet event_id
        //
        // Approche 3 — Fichier lock temporaire :
        //   Vérifier l'existence de /tmp/alert_lock_{event_id}
        //
        // Votre implémentation :
        // ...


        // ════════════════════════════════════════════════════════════════
        // TODO 2.2.B — Générer le rapport PDF en fichier temporaire
        // ════════════════════════════════════════════════════════════════
        //
        // $tempPdf  = sys_get_temp_dir() . '/report_event_' . $event['id'] . '.pdf';
        // generateReportPDF($pdo, $event['id'], 'F', $tempPdf);


        // ════════════════════════════════════════════════════════════════
        // TODO 2.2.C — Charger le template et envoyer l'email
        // ════════════════════════════════════════════════════════════════
        //
        // Template : mail/templates/alert.html
        // Placeholders : {{ORGANIZER_NAME}}, {{EVENT_TITLE}},
        //                {{FILL_PCT}}, {{REGISTERED}}, {{CAPACITY}},
        //                {{DASHBOARD_LINK}}
        //
        // try {
        //     $mail = createMailer();
        //     $mail->addAddress($event['organizer_email']);
        //     $mail->Subject = '⚠️ Alerte capacité — ' . $event['title'];
        //     $mail->Body    = $html;
        //     $mail->AltBody = strip_tags($html);
        //     $mail->addAttachment($tempPdf, 'rapport_' . $event['id'] . '.pdf');
        //     $mail->send();
        //
        //     // Marquer l'alerte comme envoyée (selon votre approche 2.2.A)
        //     // ...
        //
        //     // Nettoyer le fichier temporaire
        //     @unlink($tempPdf);
        //
        //     return true;
        //
        // } catch (\PHPMailer\PHPMailer\Exception $e) {
        //     logMailError($pdo, 'capacity_alert', $event['organizer_email'], $e->getMessage());
        //     return false;
        // }

        return false; // Remplacer par votre implémentation
    }
}
