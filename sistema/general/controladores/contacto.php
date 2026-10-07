<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'general/controladores/emails.php';

class contacto
{
    use Objetos;

    public $datosListado = array(
        'claseSingular' => 'contacto',
        'clasePlural' => 'contactos',
        'claseUrl' => 'contacto',
        'claseNombre' => 'Contacto',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->accionesAdicionales = array(
            'publicar',
            'editar',
            'borrar'
        );
        $this->inciar($principal);
        $this->puedeAgregar = array(
            1
        );
        $this->puedeEditar = $this->puedeAgregar;
        $this->puedeBorrar = $this->puedeAgregar;
        $this->campos = array(
            array(
                'tipo' => 'texto',
                'nombre' => 'nombre',
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'apellido',
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'empresa'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'email',
                'requerimiento' => 'texto,email'
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'pais',
                'mostrar' => 'País',
                'requerimiento' => 'texto',
                'cruzada' => 'paises'
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'motivo',
                'requerimiento' => 'texto',
                'cruzada' => 'motivos'
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'mensaje',
                'requerimiento' => 'texto'
            )
        );
    }

    function consulta()
    {
        $this->campos = array(
            array(
                'tipo' => 'texto',
                'nombre' => 'nombre',
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'email',
                'requerimiento' => 'texto,email'
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'mensaje',
                'requerimiento' => 'texto'
            )
        );
        // $this->campos[] = array(
        //     'tipo' => 'texto',
        //     'nombre' => 'g-recaptcha-response',
        //     'requerimiento' => 'texto,recaptcha'
        // );
        // $this->campos[] = array(
        // 'tipo' => 'texto',
        // 'nombre' => 'tos',
        // 'requerimiento' => 'texto,tos',
        // 'anchoBS4' => 'col-lg-12'
        // );
        $this->validarPost();

        // error_reporting(E_ALL);
        // ini_set("display_errors", 1);

        $to = MAIL_NOTIFICAR;
        $email = trim($_POST['email']);
        $email = htmlspecialchars($email);
        $email = stripslashes($email);
        $email = strip_tags($email);
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        $from = $email;
        $subject = 'Contacto en la web de ' . CLIENTE;
        $message = 'Mensaje de '. $email.': '.$this->post['mensaje'];
        $headers = "From:" . $from;
        // $ok = mail($to, $subject, $message, $headers, " -f".MAILFROM);
        $mail = new emails();
        $datos = array(
            'plantilla' => 'contacto',
            'asunto' => $subject,
            'para' => $to,
            'datos' => $this->post,
            'reply-to' => $this->post['email']
        );
        $ok = $mail->enviar($datos);
        if ($ok) {
            return array(
                'error' => 0,
                'errMensaje' => 'Mensaje enviado correctamente'
            );
        } else {
            return array(
                'error' => 1,
                'errMensaje' => 'Ocurrió un error'
            );
        }
    }

    function aceptoCookies()
    {
        $arr_cookie_options = array(
            'expires' => time() + (3600 * 24 * 365),
            'path' => '/',
            'domain' => '.' . $_SERVER[SERVER_SVR_NAME], // leading dot for compatibility or use subdomain
            'secure' => true, // or false
            'httponly' => true, // or false
            'samesite' => 'Strict' // None || Lax || Strict
        );
        setcookie('acepto', true, $arr_cookie_options);
    }

    function doble()
    {
        if (!DEBUGEAR) {
            $this->campos['g-recaptcha-response'] = array(
                'tipo' => 'texto',
                'nombre' => 'g-recaptcha-response',
                'requerimiento' => 'texto,recaptcha'
            );
            try {
                $this->validarPost();
            } catch (Exception $e) {
                if (count($this->errores) > 1)
                    throw $e;
                else if (count($this->errores) == 1 && isset($this->errores['g-recaptcha-response'])) {
                    tirarError(123123, 'Por favor, verifique la casilla de reCATPCHA');
                }
            }
        } else {
            $this->validarPost();
        }
        $mail = new emails();
        $campos = $this->campos;
        unset($campos['g-recaptcha-response']);
        $destino = MAIL_NOTIFICAR;
        $des = $this->dbSelectQuery($this->sqlDestinos($this->post['pais'], $this->post['motivo']));
        if (count($des) > 0 && $des[0]['emails'] != '') {
            $destino = $des[0]['emails'];
        }
        $pais = $this->dbSelectQuery($this->sqlSelect('paises', array(
            'id' => $this->post['pais']
        )));
        $motivo = $this->dbSelectQuery($this->sqlSelect('motivos', array(
            'id' => $this->post['motivo']
        )));
        $this->post['pais'] = @$pais[0]['nombre'];
        $this->post['motivo'] = @$motivo[0]['nombre'];
        foreach ($campos as &$c) {
            if (!isset($c['mostrar']))
                $c['mostrar'] = ucfirst($c['nombre']);
            $c['valor'] = @$this->post[$c['nombre']];
        }
        $this->post['ponerBloques'][] = array(
            $campos,
            'Campos'
        );
        $datos = array(
            'plantilla' => 'contacto-dinamico',
            'asunto' => 'Contacto en la web de ' . CLIENTE,
            'para' => $destino,
            'datos' => $this->post,
            'reply-to' => $this->post['email']
        );
        $ok = $mail->enviar($datos);
        if ($ok) {
            $datos = array(
                'plantilla' => 'contacto-usuario',
                'asunto' => 'Contacto en la web de ' . CLIENTE,
                'para' => $this->post['email'],
                'datos' => $this->post
            );
            $ok = $mail->enviar($datos);
            return array(
                'error' => 0,
                'redireccion' => RaizPanel . 'contacto/gracias'
            );
        } else
            return array(
                'error' => 1,
                'mensaje' => 'Ocurrió un error'
            );
    }

    function enviarPendientes()
    {
        $mail = new emails();
        $reg = $this->dbSelectQuery($this->sqlUltimosEmails());
        foreach ($reg as $r) {
            $datos = json_decode(base64_decode($r['datos']), true);
            $datos['para'] = $r['para'];
            $ok = $mail->enviaEmailSMTP($datos);
            $update = array(
                'intentos' => array(
                    'intentos=intentos+1'
                )
            );
            if ($ok) {
                $update['enviado'] = 1;
                $update['enviado_cuando'] = array(
                    'enviado_cuando=now()'
                );
            }
            $this->dbEjecutar($this->sqlUpdate('emails', $update, array(
                'idpublico' => $r['idpublico']
            )));
        }
    }
}
