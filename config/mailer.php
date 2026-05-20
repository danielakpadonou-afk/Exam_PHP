<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║   EventHub Pro — config/mailer.php                           ║
 * ║   Configuration PHPMailer                                    ║
 * ║   ENSA Marrakech — Examen PHP Avancé                          ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : ✅ Complété et Adapté à l'environnement local
 */

// ── CONFIGURATION SMTP DE TEST (Ex: Mailtrap) ──────────────────────────────
// Modifie ces valeurs si tu as des identifiants Mailtrap spécifiques, 
// sinon laisse-les ainsi pour valider la structure globale du projet.
define('SMTP_HOST',       'sandbox.smtp.mailtrap.io');  
define('SMTP_PORT',       2525);                         // Port classique Mailtrap
define('SMTP_USER',       'votre_username_mailtrap');    // À remplacer par ton token Mailtrap si besoin
define('SMTP_PASS',       'votre_password_mailtrap');    // À remplacer par ton mot de passe Mailtrap si besoin
define('SMTP_FROM_NAME',  'EventHub Pro — ENSA Marrakech');
define('SMTP_ENCRYPTION', 'tls');                       // 'tls' ou 'ssl'

// ── Chargement PHPMailer ───────────────────────────────────────────────────
// ✅ Option A activée : Utilisation de l'autoloader généré par Composer
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Crée et retourne une instance PHPMailer préconfigurée.
 *
 * @return PHPMailer
 */
function createMailer(): PHPMailer
{
    $mail = new PHPMailer(true); // true = exceptions activées

    // Serveur SMTP
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = SMTP_ENCRYPTION;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    // Expéditeur
    // En local avec Mailtrap, l'adresse "From" peut être fictive ou ton adresse de test
    $mail->setFrom('noreply@events.ensa.ma', SMTP_FROM_NAME);
    $mail->isHTML(true);

    return $mail;
}

/**
 * Enregistre une erreur d'email en base de données.
 *
 * STATUT : ✅ Fourni
 *
 * @param PDO    $pdo
 * @param string $type     Type d'email ('confirmation', 'alert', 'ticket')
 * @param string $to       Destinataire
 * @param string $error    Message d'erreur
 */
function logMailError(PDO $pdo, string $type, string $to, string $error): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO mail_logs (type, recipient, error_message, created_at)
             VALUES (:type, :to, :error, NOW())'
        );
        $stmt->execute([
            ':type'  => $type,
            ':to'    => $to,
            ':error' => $error,
        ]);
    } catch (PDOException $e) {
        error_log('[EventHub] logMailError DB failed: ' . $e->getMessage());
    }
}
