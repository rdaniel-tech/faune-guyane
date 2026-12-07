<?php
// Petit client SMTP en PHP procédural (pas de librairie, pas d'objet)

function smtp_commande($socket, $commande, $codes_attendus) {
    if ($commande !== null) {
        fwrite($socket, $commande . "\r\n");
    }
    // On lit toute la réponse (elle peut tenir sur plusieurs lignes)
    $reponse = '';
    while (($ligne = fgets($socket, 515)) !== false) {
        $reponse .= $ligne;
        if (strlen($ligne) < 4 || $ligne[3] === ' ') {
            break;
        }
    }
    $GLOBALS["smtp_derniere"] = trim($reponse);
    $code = (int) substr($reponse, 0, 3);
    return in_array($code, $codes_attendus, true) ? $reponse : false;
}

function smtp_fin($socket, $resultat, $raison = '') {
    if (!$resultat) {
        error_log('SMTP : ' . $raison . ' -> ' . ($GLOBALS['smtp_derniere'] ?? ''));
    }
    fclose($socket);
    return $resultat;
}

function envoyer_mail($destinataire, $sujet, $message) {
    if (!file_exists(__DIR__ . '/config_mail.php')) {
        error_log('SMTP : config_mail.php absent, mail non envoyé.');
        return false;
    }
    require_once __DIR__ . '/config_mail.php';

    // Protection contre l'injection d'en-têtes
    $destinataire = str_replace(["\r", "\n"], '', $destinataire);
    if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
        error_log('SMTP : adresse de destinataire invalide.');
        return false;
    }
    $sujet = str_replace(["\r", "\n"], ' ', $sujet);

    $protocole = (SMTP_PORT === 465) ? 'ssl' : 'tcp';
    $socket = @stream_socket_client($protocole . '://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 10);
    if (!$socket) {
        error_log('SMTP : connexion impossible (' . $errstr . ')');
        return false;
    }
    stream_set_timeout($socket, 10);

    if (!smtp_commande($socket, null, [220])) {
        return smtp_fin($socket, false, 'pas de réponse du serveur');
    }
    $ehlo = smtp_commande($socket, 'EHLO localhost', [250]);
    if (!$ehlo) {
        return smtp_fin($socket, false, 'EHLO refusé');
    }

    // Chiffrement STARTTLS si le serveur le propose (port 587 ou 2525)
    if (SMTP_PORT !== 465 && stripos($ehlo, 'STARTTLS') !== false) {
        if (!smtp_commande($socket, 'STARTTLS', [220])
            || !stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            return smtp_fin($socket, false, 'STARTTLS a échoué');
        }
        if (!smtp_commande($socket, 'EHLO localhost', [250])) {
            return smtp_fin($socket, false, 'EHLO refusé après STARTTLS');
        }
    }

    if (SMTP_UTILISATEUR !== '') {
        if (!smtp_commande($socket, 'AUTH LOGIN', [334])
            || !smtp_commande($socket, base64_encode(SMTP_UTILISATEUR), [334])
            || !smtp_commande($socket, base64_encode(SMTP_MOT_DE_PASSE), [235])) {
            return smtp_fin($socket, false, 'authentification refusée');
        }
    }

    if (!smtp_commande($socket, 'MAIL FROM:<' . SMTP_EXPEDITEUR . '>', [250])
        || !smtp_commande($socket, 'RCPT TO:<' . $destinataire . '>', [250, 251])
        || !smtp_commande($socket, 'DATA', [354])) {
        return smtp_fin($socket, false, 'expéditeur ou destinataire refusé');
    }

    $entetes = 'From: ' . SMTP_EXPEDITEUR . "\r\n"
        . 'To: ' . $destinataire . "\r\n"
        . 'Subject: =?UTF-8?B?' . base64_encode($sujet) . "?=\r\n"
        . 'Date: ' . date('r') . "\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n";
    $corps = chunk_split(base64_encode($message));

    fwrite($socket, $entetes . "\r\n" . $corps . "\r\n.\r\n");
    if (!smtp_commande($socket, null, [250])) {
        return smtp_fin($socket, false, 'message refusé');
    }

    smtp_commande($socket, 'QUIT', [221]);
    return smtp_fin($socket, true);
}

function mail_bienvenue($email, $pseudo) {
    return envoyer_mail(
        $email,
        'Bienvenue sur Faune de Guyane',
        "Bonjour $pseudo,\n\nTon compte a bien été créé sur Faune de Guyane.\n\nÀ bientôt !"
    );
}
