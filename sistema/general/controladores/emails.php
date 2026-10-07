<?php
require_once BITDIX_DIR . 'general/controladores/plantillas.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require BITDIX_PLUGINS_DIR.'php/PHPMailer-6.0.6/src/Exception.php';
require BITDIX_PLUGINS_DIR.'php/PHPMailer-6.0.6/src/PHPMailer.php';
require BITDIX_PLUGINS_DIR.'php/PHPMailer-6.0.6/src/SMTP.php';

class emails
{
    use Plantillas;

    public $link = '';

    function __construct()
    {
    }

    private function enviaEmail($datos)
    {
        if (DEBUGEAR) {
            $datos['mensaje'] = "Originalemente para <strong>{$datos['para']}</strong><hr />" . $datos['mensaje'];
            $datos['para'] = MAIL_NOTIFICAR;
            $datos['bcc'] = '';
            $datos['cc'] = '';
            $datos['debuggear'] = 2;
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, MAILURL);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, array(
            'datos' => base64_encode(json_encode($datos))
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $ret = curl_exec($ch);
        curl_close($ch);
        if ($ret == 0)
            return true;
        else if ($ret == 1)
            return false;
        else {
            echo $ret;
            die();
        }
    }

    public function enviar($datos)
    {
        $datosEmail = $this->preparar($datos);
        //return @mail($datosEmail['para'], $datosEmail['asunto'], $datosEmail['mensaje']);
        return $this->enviaEmailSMTP($datosEmail);
    }

    public function preparar($datos)
    {
        $this->contenido = '{contenido}';
        $this->plnIniciar('particular/vistas/mails/');
        $this->plnIncluir('comunes-universal', 'contenido');
        $this->plnIncluir($datos['plantilla'], 'plantilla', @$datos['datos']);
        $this->plnPonerArray(array(
            'cliente' => CLIENTE,
            'raiz' => Raiz,
            'raizMail' => MAILRAIZ
        ));
        $this->plnLimpiar();
        if (DEBUGEAR) {
            // echo $this->contenido;
            // exit();
        }
        $datosEmail = array(
            'para' => $datos['para'],
            'asunto' => $datos['asunto'],
            'mensaje' => $this->contenido,
            'cc' => @$datos['cc'],
            'bcc' => @$datos['bcc'],
            'nombre' => CLIENTE,
            'adjuntos' => @$datos['adjuntos'],
            'replyto' => @$datos['reply-to']
        );
        return $datosEmail;
    }

    public function enviaEmailSMTP($datos)
    {
        $datosHost = array(
            'host' => MAILHOST,
            'user' => MAILUSER,
            'pass' => MAILPASS,
            'from' => MAILFROM
        );
        if (defined('ALT_MAILHOST') && @$datos['intentos'] > 0) {
            //             $alt = false;
            //             foreach ($dominios as $d) {
            //                 if (strpos($datos['para'], '@' . $d) > 0) {
            //                     $alt = true;
            //                     break;
            //                 }
            //             }
            //             if ($alt) {
            //             }
            $datosHost = array(
                'host' => ALT_MAILHOST,
                'user' => ALT_MAILUSER,
                'pass' => ALT_MAILPASS,
                'from' => ALT_MAILFROM
            );
        }
        $datos['debuggear'] = 0;
        if (DEBUGEAR) {
            $cc = @$datos['cc'];
            $bcc = @$datos['bcc'];
            $datos['mensaje'] = "Originalmente para <strong>{$datos['para']}</strong>, CC <strong>{$cc}</strong>, BCC <strong>{$bcc}</strong><hr />" . $datos['mensaje'];
            $datos['para'] = MAIL_NOTIFICAR;
            $datos['bcc'] = '';
            $datos['cc'] = '';
            $datos['debuggear'] = DEBUGEAR_MAILS;
        }
        if (!defined('MAILNAME')) {
            define('MAILNAME', isset($datos['mailname']) ? $datos['mailname'] : MAILUSER);
        }
        $mail = new PHPMailer();
        $mail->SMTPDebug = $datos['debuggear'];
        // Enable verbose debug output
        // echo '<pre>';
        // print_r($datos);
        // print_r($_GET);
        // echo '</pre>';
        // Ask for HTML-friendly debug output
        $mail->Debugoutput = 'html';
        $mail->CharSet = 'utf-8';
        $mail->isSMTP(); // Set mailer to use SMTP
        $mail->Host = $datosHost['host']; // Specify main and backup SMTP servers
        $mail->SMTPAuth = true; // Enable SMTP authentication
        $mail->Username = $datosHost['user']; // SMTP username
        $mail->Password = $datosHost['pass']; // SMTP password
        $mail->SMTPSecure = MAILPROT; // Enable TLS encryption, `ssl` also accepted
        $mail->Port = MAILPORT; // TCP port to connect to

        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        if (@$datos['reply-to'] != '') {
            $mail->addReplyTo($datos['reply-to']);
        }
        $mail->setFrom($datosHost['from'], MAILNAME);
        //         v($mail);
        $para = explode(',', @$datos['para'] ?? '');
        $paraNombres = explode(',', @$datos['paraNombres'] ?? '');
        if (count($para) == 0) {
            $para[] = MAILFROM;
        }
        foreach ($para as $k => $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL))
                $mail->addAddress($email, @$paraNombres[$k]);
        }
        $cc = explode(',', @$datos['cc'] ?? '');
        $ccNombres = explode(',', @$datos['ccNombres'] ?? '');
        if (count($cc) > 0) {
            foreach ($cc as $k => $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL))
                    $mail->addCC($email, @$ccNombres[$k]);
            }
        }
        $bcc = explode(',', @$datos['bcc'] ?? '');
        $bccNombres = explode(',', @$datos['bccNombres'] ?? '');
        if (count($bcc) > 0) {
            foreach ($bcc as $k => $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL))
                    $mail->addBCC($email, @$bccNombres[$k]);
            }
        }
        if (defined('MAIL_COPIA_OCULTA')) {
            $bcc = explode(',', MAIL_COPIA_OCULTA);
            if (count($bcc) > 0) {
                foreach ($bcc as $k => $email) {
                    if (filter_var($email, FILTER_VALIDATE_EMAIL))
                        $mail->addBCC($email);
                }
            }
        }
        if (is_array($datos['adjuntos']) && @count(@$datos['adjuntos']) > 0) {
            foreach ($datos['adjuntos'] as $adjunto) {
                $ruta = 'archivos/originales/' . $adjunto;
                $mail->addAttachment($ruta);
            }
        }
        $mail->isHTML(true); // Set email format to HTML
        $mail->Subject = $datos['asunto'];
        $mail->Body = $datos['mensaje'];
        return $mail->send();
    }
}
