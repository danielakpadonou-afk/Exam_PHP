<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║   EventHub Pro — mail/SendConfirmation.php                   ║
 * ║   Email de confirmation d'inscription                        ║
 * ║   ENSA Marrakech — Examen PHP Avancé                          ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : ✅ Implémenté — Partie 2.1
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
        // ✅ PARTIE 2.1.A — Charger et personnaliser le template HTML
        // ════════════════════════════════════════════════════════════════
        $templatePath = __DIR__ . '/templates/confirmation.html';
        
        if (!file_exists($templatePath)) {
            error_log("[EventHub Error] Gabarit de confirmation introuvable : " . $templatePath);
            return false;
        }

        $html = file_get_contents($templatePath);

        // Formatage de la date en français (Exemple basique ou natif)
        $dateObj = new DateTime($event['event_date']);
        $formattedDate = $dateObj->format('d/m/Y à H\hi');

        // Génération des liens dynamiques absolus (simulés pour l'environnement local)
        $baseUrl = "http://" . $_SERVER['HTTP_HOST'] . "/project_exam/Exam_PHP";
        $unsubscribeLink = $baseUrl . "/events/unsubscribe.php?token=" . $token;
        $ticketLink = $baseUrl . "/pdf/ticket.php?token=" . $token;

        // Remplacement sécurisé des placeholders du gabarit
        $html = str_replace('{{PARTICIPANT_NAME}}', htmlspecialchars($name, ENT_QUOTES, 'UTF-8'), $html);
        $html = str_replace('{{EVENT_TITLE}}',       htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'), $html);
        $html = str_replace('{{EVENT_DATE}}',        htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8'), $html);
        $html = str_replace('{{EVENT_LOCATION}}',    htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8'), $html);
        $html = str_replace('{{UNSUBSCRIBE_LINK}}',  $unsubscribeLink, $html);
        $html = str_replace('{{TICKET_LINK}}',       $ticketLink, $html);
        $html = str_replace('{{YEAR}}',              date('Y'), $html);

        // ════════════════════════════════════════════════════════════════
        // ✅ PARTIE 2.1.B — Envoyer avec PHPMailer
        // ════════════════════════════════════════════════════════════════
        try {
            $mail = createMailer();
            $mail->addAddress($email, $name);
            $mail->Subject = 'Votre inscription — ' . $event['title'];
            $mail->Body    = $html;
            $mail->AltBody = strip_tags($html); // Version alternative en texte brut

            // NOTE (Partie 3.1) : Si la génération physique du PDF du billet est requise en pièce jointe,
            // elle sera branchée ici. Pour le moment, le lien de téléchargement direct est opérationnel via {{TICKET_LINK}}.

            $mail->send();
            return true;

        } catch (\PHPMailer\PHPMailer\Exception $e) {
            // Journalisation de l'anomalie en base de données pour le tableau de bord
            logMailError($pdo, 'confirmation', $email, $e->getMessage());
            return false;
        }
    }
}