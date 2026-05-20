<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — mail/SendConfirmation.php                   ║
 * ║  Email de confirmation d'inscription                        ║
 * ║  ENSA Marrakech — Examen PHP Avancé                         ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : 🔴 À compléter — Partie 2.1
 *
 * APPELÉ DEPUIS : events/register.php après inscription réussie
 *
 * À IMPLÉMENTER :
 *   🔴  Charger le template HTML (mail/templates/confirmation.html)
 *   🔴  Remplacer les placeholders par les vraies données
 *   🔴  Envoyer l'email avec PHPMailer
 *   🔴  Retourner true/false selon le résultat
 *   🔴  Logger les erreurs avec logMailError() si l'envoi échoue
 */

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/db.php';

class SendConfirmation
{
    /**
     * Envoie l'email de confirmation d'inscription.
     *
     * @param  PDO    $pdo
     * @param  array  $event   Données de l'événement (depuis la BD)
     * @param  string $name    Nom du participant
     * @param  string $email   Email du participant
     * @param  string $token   Token unique de désinscription
     * @return bool            true si envoi réussi, false sinon
     */
    public static function send(PDO $pdo, array $event, string $name, string $email, string $token): bool
    {
        // ════════════════════════════════════════════════════════════════
        // TODO 2.1.A — Charger et personnaliser le template HTML
        // ════════════════════════════════════════════════════════════════
        //
        // Le template est dans mail/templates/confirmation.html
        // Il contient des placeholders de la forme {{PLACEHOLDER}}
        //
        // Exemple de remplacement :
        //   $html = file_get_contents(__DIR__ . '/templates/confirmation.html');
        //   $html = str_replace('{{PARTICIPANT_NAME}}', htmlspecialchars($name), $html);
        //   $html = str_replace('{{EVENT_TITLE}}',      htmlspecialchars($event['title']), $html);
        //   ... etc.
        //
        // Placeholders disponibles dans le template :
        //   {{PARTICIPANT_NAME}}   — nom du participant
        //   {{EVENT_TITLE}}        — titre de l'événement
        //   {{EVENT_DATE}}         — date formatée en français
        //   {{EVENT_LOCATION}}     — lieu
        //   {{UNSUBSCRIBE_LINK}}   — lien de désinscription complet avec token
        //   {{TICKET_LINK}}        — lien de téléchargement du ticket PDF
        //   {{YEAR}}               — année courante (pied de page)


        // ════════════════════════════════════════════════════════════════
        // TODO 2.1.B — Envoyer avec PHPMailer
        // ════════════════════════════════════════════════════════════════
        //
        // try {
        //     $mail = createMailer();
        //     $mail->addAddress($email, $name);
        //     $mail->Subject = 'Votre inscription — ' . $event['title'];
        //     $mail->Body    = $html;
        //     $mail->AltBody = strip_tags($html); // version texte brut
        //
        //     // TODO 3.1 — Attacher le ticket PDF généré
        //     // $pdfPath = generateTicketPDF($pdo, $registrationId, $token, 'F', $tempPath);
        //     // $mail->addAttachment($pdfPath, 'ticket_' . $event['id'] . '.pdf');
        //
        //     $mail->send();
        //     return true;
        //
        // } catch (\PHPMailer\PHPMailer\Exception $e) {
        //     logMailError($pdo, 'confirmation', $email, $e->getMessage());
        //     return false;
        // }

        return false; // Remplacer par votre implémentation
    }
}
