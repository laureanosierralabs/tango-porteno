<?php
require_once BITDIX_DIR.'general/controladores/objetos.php';

require BITDIX_PLUGINS_DIR.'php/webpush/vendor/autoload.php';
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

class webpushb
{

    use Objetos {
        guardar as objGuardar;
    }

    function __construct(Principal $principal)
    {
        $this->inciar($principal);
        $this->tabla = 'webpush_log';
    }

    function gestionar()
    {
        $subscription = json_decode(file_get_contents('php://input'), true);
        if (! isset($subscription['endpoint'])) {
            tirarError(1231, 'No es una suscripción');
        }
        $method = $_SERVER['REQUEST_METHOD'];
        $ok = false;
        $unico = $this->checarDispositivo();
        switch ($method) {
            case 'PUT':
            case 'POST':
                // create a new subscription entry in your database (endpoint is unique)
                // update the key and token of subscription corresponding to the endpoint
                $upd = array(
                    'endpoint' => json_encode($subscription),
                    'usuario' => $this->sesGet('idpublico'),
                    'ip' => @$_SERVER['REMOTE_ADDR']
                );
                if (defined('EP_marca')) {
                    $upd['marca'] = EP_marca;
                }
                $ok = $this->dbEjecutar($this->sqlUpdate('dispositivos', $upd, array(
                    'idpublico' => $unico
                )));
                break;
            case 'DELETE':
                // delete the subscription corresponding to the endpoint
                $ok = $this->dbEjecutar($this->sqlUpdate('dispositivos', array(
                    'endpoint' => array(
                        'endpoint=null,usuario=null'
                    )
                ), array(
                    'idpublico' => $unico
                )));
                break;
            default:
                tirarError(123123, 'Error desconocido');
                return;
        }
        return array(
            'error' => $ok ? 0 : 1
        );
    }

    function enviar($idp = null, $mensaje = null, $granSistema = null, $raiz = null)
    {
        if (is_null($raiz)) {
            $raiz = Raiz;
        }
        if (defined('SoySubsistema') && SoySubsistema === true && ! is_null($granSistema)) {
            $webpushPublic = $granSistema['public'];
            $webpushPrivate = $granSistema['private'];
        } else {
            $webpushPublic = Webpush_Public;
            $webpushPrivate = Webpush_Private;
            if (isset($this->post['marca']) && $this->post['marca'] != '') {
                $webpushPublic = EP_webpushes[$this->post['marca']]['public'];
                $webpushPrivate = EP_webpushes[$this->post['marca']]['private'];
            }
        }
        try {
            if (is_null($idp)) {
                $idp = $this->getId();
            }
            if (is_null($mensaje)) {
                $mensaje = $this->post['mensaje'];
            }
            if ($mensaje == '') {
                $this->errores['mensaje'] = 'Debe escribir un mensaje';
                tirarError(123123, 'Debe escribir un mensaje');
            }
            $datos = $this->dbSelectQuery($this->sqlSelect(BITDIX_PANELES['logins']['tabla'], array(
                'idpublico' => $idp
            )));
            if (count($datos) == 0) {
                tirarError(123123, 'No se encuentra el destinatario');
            }
            $filtro = array(
                'usuario' => $idp,
                'endpoint' => array(
                    ' endpoint is not null '
                )
            );
            if (isset($this->post['marca']) && $this->post['marca'] != '') {
                $filtro['marca'] = $this->post['marca'];
            }
            $dispositivos = $this->dbSelectQuery($this->sqlSelect('dispositivos', $filtro));
            if (count($dispositivos) == 0) {
                tirarError(23123, 'No tiene dispositivos activos');
            }
            // here I'll get the subscription endpoint in the POST parameters
            // but in reality, you'll get this information in your database
            // because you already stored it (cf. push_subscription.php)
            $ok = 0;
            foreach ($dispositivos as $daD) {
                $endpoint = json_decode($daD['endpoint'], true);
                $subscription = Subscription::create($endpoint);
                $auth = array(
                    'VAPID' => array(
                        'subject' => 'https:' . $raiz,
                        'publicKey' => $webpushPublic, // don't forget that your public key also lives in app.js
                        'privateKey' => $webpushPrivate // in the real world, this would be in a secret file
                    )
                );
                if (defined('SoySubsistema') && SoySubsistema === true && ! is_null($granSistema)) {
                    // v($auth);
                }
                $webPush = new WebPush($auth);

                $res = $webPush->sendNotification($subscription, $mensaje);

                if (defined('SoySubsistema') && SoySubsistema === true && ! is_null($granSistema)) {
                    // v(var_dump($webPush->flush()));
                }
                // handle eventual errors here, and remove the subscription from your server if it is expired
                $inserts = array();
                foreach ($webPush->flush() as $report) {
                    $idpwp = $this->getUnico($inserts, 8, '');
                    $insert = array(
                        'idpublico' => $idpwp,
                        'endpoint' => $daD['endpoint'],
                        'login' => $idp,
                        'mensaje' => $mensaje,
                        'remitente' => $this->sesGet('idpublico'),
                        'remitente_nombre' => $this->sesGet('nombre') . ' ' . $this->sesGet('apellido'),
                        'marca' => $daD['marca']
                    );
                    $inserts[] = $insert;
                    $this->dbEjecutar($this->sqlInsert('', $insert));
                    $endpoint = $report->getRequest()
                        ->getUri()
                        ->__toString();
                    if ($report->isSuccess()) {
                        $update = array(
                            'enviado' => array(
                                'enviado=now()'
                            ),
                            'resultado' => "[v] Message sent successfully."
                        );
                        $ok ++;
                    } else {
                        $razon = limpiarVariable($report->getReason(), $this->conexion);
                        $update = array(
                            'resultado' => "[x] Message failed to sent: {$razon}"
                        );
                        if (strpos($razon, 'push subscription has unsubscribed or expired') > 0) {
                            $this->dbEjecutar($this->sqlUpdate('dispositivos', array(
                                'endpoint' => array(
                                    ' endpoint=null '
                                )
                            ), array(
                                'idpublico' => $daD['idpublico']
                            )));
                        }
                    }
                    $this->dbEjecutar($this->sqlUpdate('', $update, array(
                        'idpublico' => $idpwp
                    )));
                }
            }
            if ($ok === 0) {
                tirarError(12312, 'Ocurrió un error al enviar el push');
            }
            return array(
                'error' => 0,
                'mensaje' => "Push enviado correctamente a $ok dispositivos"
            );
        } catch (Throwable $e) {
            return array(
                'error' => $e->getCode(),
                'mensaje' => $e->getMessage()
            );
        }
    }

    function emitir($mensaje = null, $marca = EP_marca, $uidp = null, $raiz = null)
    {
        if (is_null($raiz)) {
            $raiz = Raiz;
        }
        $webpushPublic = EP_webpushes[$marca]['public'];
        $webpushPrivate = EP_webpushes[$marca]['private'];
        try {
            if (is_null($uidp)) {
                $idp = $this->getId();
            }
            if (is_null($mensaje)) {
                $mensaje = $this->post['mensaje'];
            }
            if ($mensaje == '') {
                $this->errores['mensaje'] = 'Debe escribir un mensaje';
                tirarError(123123, 'Debe escribir un mensaje');
            }
            $datos = $this->dbSelectQuery($this->sqlSelect(BITDIX_PANELES['logins']['tabla'], array(
                'idpublico' => $uidp
            )));
            if (count($datos) == 0) {
                tirarError(123123, 'No se encuentra el destinatario');
            }
            $filtro = array(
                'usuario' => $uidp,
                'endpoint' => array(
                    ' endpoint is not null '
                ),
                'marca' => $marca
            );
            $dispositivos = $this->dbSelectQuery($this->sqlSelect('dispositivos', $filtro));
            if (count($dispositivos) == 0) {
                tirarError(23123, 'No tiene dispositivos activos');
            }
            // here I'll get the subscription endpoint in the POST parameters
            // but in reality, you'll get this information in your database
            // because you already stored it (cf. push_subscription.php)
            $ok = 0;
            foreach ($dispositivos as $daD) {
                $endpoint = json_decode($daD['endpoint'], true);
                $subscription = Subscription::create($endpoint);
                $auth = array(
                    'VAPID' => array(
                        'subject' => 'https:' . $raiz,
                        'publicKey' => $webpushPublic, // don't forget that your public key also lives in app.js
                        'privateKey' => $webpushPrivate // in the real world, this would be in a secret file
                    )
                );
                $webPush = new WebPush($auth);
                $res = $webPush->sendNotification($subscription, $mensaje);
                // handle eventual errors here, and remove the subscription from your server if it is expired
                $inserts = array();
                foreach ($webPush->flush() as $report) {
                    $idpwp = $this->getUnico($inserts, 8, '');
                    $insert = array(
                        'idpublico' => $idpwp,
                        'endpoint' => $daD['endpoint'],
                        'login' => $idp,
                        'mensaje' => $mensaje,
                        'remitente' => $this->sesGet('idpublico'),
                        'remitente_nombre' => $this->sesGet('nombre') . ' ' . $this->sesGet('apellido'),
                        'marca' => $daD['marca']
                    );
                    $inserts[] = $insert;
                    $this->dbEjecutar($this->sqlInsert('', $insert));
                    $endpoint = $report->getRequest()
                        ->getUri()
                        ->__toString();
                    if ($report->isSuccess()) {
                        $update = array(
                            'enviado' => array(
                                'enviado=now()'
                            ),
                            'resultado' => "[v] Message sent successfully."
                        );
                        $ok ++;
                    } else {
                        $razon = limpiarVariable($report->getReason(), $this->conexion);
                        $update = array(
                            'resultado' => "[x] Message failed to sent: {$razon}"
                        );
                        if (strpos($razon, 'push subscription has unsubscribed or expired') > 0) {
                            $this->dbEjecutar($this->sqlUpdate('dispositivos', array(
                                'endpoint' => array(
                                    ' endpoint=null '
                                )
                            ), array(
                                'idpublico' => $daD['idpublico']
                            )));
                        }
                    }
                    $this->dbEjecutar($this->sqlUpdate('', $update, array(
                        'idpublico' => $idpwp
                    )));
                }
            }
            if ($ok === 0) {
                tirarError(12312, 'Ocurrió un error al enviar el push');
            }
            return array(
                'error' => 0,
                'mensaje' => "Push enviado correctamente a $ok dispositivos"
            );
        } catch (Throwable $e) {
            return array(
                'error' => $e->getCode(),
                'mensaje' => $e->getMessage()
            );
        }
    }

    function checarDispositivo($borrarLogin = false, $header = false, $retorno = false)
    {
        $idp = null;
        $generarNuevo = false;
        if ($header) {
            $headers = getallheaders();
            if (isset($headers['Dispositivo'])) {
                $idp = $this->cortarDispositivo($headers['Dispositivo']);
                if ($idp === false) {
                    $generarNuevo = true;
                }
            } elseif (isset($headers['dispositivo'])) {
                $idp = $this->cortarDispositivo($headers['dispositivo']);
                if ($idp === false) {
                    $generarNuevo = true;
                }
            } else {
                $generarNuevo = true;
            }
            if ($generarNuevo && $retorno) {
                return false;
            }
        } else {
            if (isset($_COOKIE['dispositivo'])) {
                $idp = $this->cortarDispositivo($_COOKIE['dispositivo']);
                if ($idp === false) {
                    $generarNuevo = true;
                }
            } else {
                $generarNuevo = true;
            }
        }
        if ($generarNuevo) {
            $idp = $this->getUnico(array(), 8, 'dispositivos');
            $hash = encriptar($idp);
            $arr_cookie_options = array(
                'expires' => time() + 60 * 60 * 24 * 365 * 5,
                'path' => '/',
                'domain' => '.' . $_SERVER[SERVER_SVR_NAME], // leading dot for compatibility or use subdomain
                'secure' => true, // or false
                'httponly' => true, // or false
                'samesite' => 'Strict' // None || Lax || Strict
            );
            if ($header) {} else {
                setcookie('dispositivo', $idp . $hash, $arr_cookie_options);
            }
            $ok = $this->dbEjecutar($this->sqlInsert('dispositivos', array(
                'idpublico' => $idp
            )));
        }
        if ($borrarLogin && ! $this->sesHayUsuario()) {
            $ok = $this->dbEjecutar($this->sqlUpdate('dispositivos', array(
                'endpoint' => array(
                    'endpoint=null,usuario=null'
                )
            ), array(
                'idpublico' => $idp
            )));
        }
        if ($header) {
            return $idp . encriptar($idp);
        }
        return $idp;
    }

    function cortarDispositivo($control = '')
    {
        $idp = substr($control, 0, 8);
        $hash = substr($control, - 32);
        if (! encriptadoValido($idp, $hash))
            return false;
        else {
            $datos = $this->dbSelectQuery($this->sqlSelect('dispositivos', array(
                'idpublico' => $idp
            )));
            if (count($datos) == 0) {
                return false;
            }
            return $idp;
        }
    }
}