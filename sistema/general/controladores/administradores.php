<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'general/controladores/emails.php';

class administradores
{

    private $vieja;
    use Objetos {
        guardar as objGuardar;
        agregar as objAgregar;
        editar as objEditar;
        borrar as objBorrar;
        getDatosFormulario as objgetDatosFormulario;
        armarFormulario as objArmarFormulario;
    }

    function __construct(Principal $principal)
    {
        $this->tabla = 'logins';
        $this->nombre = 'administradores';
        $this->inciar($principal);
        $this->puedeAgregar = array(
            1
        );
        $this->puedeEditar = array(
            1,
            2
        );
        $this->campos = array(
            array(
                'tipo' => 'texto',
                'nombre' => 'nombre',
                'mostrar' => 'Nombre y apellido',
                'requerimiento' => 'texto',
                'ancho' => 6
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'email',
                'requerimiento' => 'texto,email',
                'ancho' => 6
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'imagen',
                'ancho' => 6
            )
        );
        if ($this->sesHayUsuario()) {
            $this->filtro[] = array(
                "puesto>='{$this->sesGet('puesto')}'"
            );
        }
    }

    function armarFormulario()
    {
        return $this->objArmarFormulario();
    }

    function agregar()
    {
        try {
            // $this->controlarContrasenias();
        } catch (Exception $e) {}
        try {
            $this->validarPost();
        } catch (Exception $e) {}
        if (count($this->errores) > 0) {
            throw new Exception('Hay errores en el formulario', 1000);
        }
        $ret = $this->objAgregar();
        $ret['redireccion'] = $this->redireccion('administradores');
        return $ret;
    }

    function editar()
    {
        $this->controlarContrasenias();
        $ret = $this->objEditar();
        $ret['redireccion'] = $this->redireccion('administradores');
        return $ret;
    }

    function controlarContrasenias($forzar = false)
    {
        $p = $this->post;
        if ($this->getId() == '' || $forzar === true) {
            if (@$p['contrasenia1'] == '') {
                $this->errores['contrasenia1'] = 'Por favor, complete una contraseña';
                throw new Exception('Por favor, complete una contraseña', 400);
            }
            if (@$p['contrasenia2'] == '') {
                $this->errores['contrasenia2'] = 'Por favor, confirme la contraseña';
                throw new Exception('Por favor, confirme la contraseña', 400);
            }
            if (@$p['contrasenia1'] != @$p['contrasenia2']) {
                $this->errores['contrasenia2'] = 'Las contraseñas no coinciden';
                throw new Exception('Las contraseñas no coinciden', 400);
            }
            $this->viejaContrasenia = $this->post['contrasenia1'];
            $this->post['contrasenia'] = md5($this->post['contrasenia1']);
        } else if (@$p['contrasenia1'] != '') {
            $this->controlarContrasenias(true);
        }
        unset($this->post['contrasenia1']);
        unset($this->post['contrasenia2']);
    }

    function borrar()
    {
        $ret = $this->objBorrar();
        return $ret;
    }

    function contrasenia()
    {
        $ret = $this->controlarContrasenias(true);
        $this->dbEjecutar($this->sqlUpdate($this->tabla, array(
            'contrasenia' => $this->post['contrasenia']
        ), array(
            'id' => $this->getId()
        )));
        return $ret;
    }

    function cambiarCampos($parte = '')
    {
        $this->campos = array();
        switch ($parte) {
            case 'tabla-nuevo':
            case 'tabla':
                $this->campos = array(
                    array(
                        'tipo' => 'texto',
                        'nombre' => 'nombre',
                        'mostrar' => 'Nombre',
                        'requerimiento' => 'texto',
                        'anchoBS4' => 'col-lg-4'
                    ),
                    array(
                        'tipo' => 'texto',
                        'nombre' => 'apellido',
                        'mostrar' => 'Apellido',
                        'anchoBS4' => 'col-lg-4'
                    ),
                    array(
                        'tipo' => 'texto',
                        'nombre' => 'email',
                        'requerimiento' => 'texto,email',
                        'unico' => true,
                        'anchoBS4' => 'col-lg-4'
                    ),
                    array(
                        'tipo' => 'select',
                        'nombre' => 'genero',
                        'mostrar' => 'Género',
                        'anchoBS4' => 'col-lg-4',
                        'cruzada' => 'generos'
                    ),
                    array(
                        'tipo' => 'select',
                        'nombre' => 'puesto',
                        'mostrar' => 'Puesto',
                        'anchoBS4' => 'col-lg-4',
                        'cruzada' => 'puestos'
                    )
                );
                $this->campos['contrasenia1'] = array(
                    'tipo' => 'password',
                    'nombre' => 'contrasenia1',
                    'mostrar' => 'Contraseña',
                    'anchoBS4' => 'col-lg-4'
                );
                $this->campos['contrasenia2'] = array(
                    'tipo' => 'password',
                    'nombre' => 'contrasenia2',
                    'mostrar' => 'Confirmar contraseña',
                    'aplicacion' => 'iguala:contrasenia1',
                    'anchoBS4' => 'col-lg-4'
                );
                if ($parte == 'tabla-nuevo') {
                    unset($this->campos['contrasenia1']['aplicacion']);
                    unset($this->campos['contrasenia2']['aplicacion']);
                    $this->campos['contrasenia1']['requerimiento'] = 'texto';
                    $this->campos['contrasenia2']['requerimiento'] = 'texto,iguala:contrasenia1';
                }
                break;
            case 'avatar':
                $this->campos = array(
                    array(
                        'tipo' => 'imagen',
                        'nombre' => 'imagen',
                        'anchoBS4' => 'col-7'
                    )
                );
                $this->campos = array(
                    array(
                        'tipo' => 'imagen',
                        'nombre' => 'foto',
                        'anchoBS4' => 'col-7 mx-auto'
                    )
                );
                break;
            case 'contrasenia':
                $this->campos = array(
                    array(
                        'tipo' => 'password',
                        'nombre' => 'contrasenia1',
                        'mostrar' => 'Contraseña',
                        'requerimiento' => 'texto'
                    ),
                    array(
                        'tipo' => 'password',
                        'nombre' => 'contrasenia2',
                        'mostrar' => 'Confirmar contraseña',
                        'requerimiento' => 'texto,iguala:contrasenia1'
                    )
                );
                break;
            default:
                $this->campos = array(
                    array(
                        'tipo' => 'texto',
                        'nombre' => 'nombre',
                        'mostrar' => 'Nombre',
                        'requerimiento' => 'texto'
                    ),
                    'apellido' => array(
                        'tipo' => 'texto',
                        'nombre' => 'apellido',
                        'mostrar' => 'Apellido',
                        'requerimiento' => 'texto'
                    ),
                    array(
                        'tipo' => 'textoMostrar',
                        'nombre' => 'email',
                        'listar' => true
                    )
                );
                break;
        }
    }

    function armarFormularioPersonales($seccion = 'logins')
    {
        $this->idpublico = $this->sesGet('idpublico', $seccion);
        $this->accesoNecesario = true;
        $this->cambiarCampos('personales');
        $ret = $this->armarFormulario();
        return $ret;
    }

    function armarFormularioAvatar($seccion = 'logins')
    {
        $this->accesoNecesario = true;
        $this->cambiarCampos('avatar');
        $ret = $this->armarFormulario();
        return $ret;
    }

    function armarFormularioContrasenia($seccion = 'logins')
    {
        $this->accesoNecesario = true;
        $this->cambiarCampos('contrasenia');
        $ret = $this->armarFormulario();
        return $ret;
    }

    function perfil()
    {
        $this->accesoNecesario = true;
        $parte = @$this->post['parte'];
        $this->cambiarCampos($parte);
        unset($this->post['parte']);
        $this->idpublico = $this->sesGet('idpublico', 'logins');
        $this->post['idpublico'] = $this->sesGet('idpublico', 'logins');
        $this->validarPost();
        if ($parte == 'contrasenia')
            $this->controlarContrasenias();
        $ret = $this->objEditar();
        if ($ret['error'] == 0) {
            $reg = $this->getDatosFormulario($this->sesGet('idpublico', 'logins'));
            $this->sesSetActual($reg, 'logins');
            $ret['mensaje'] = 'Cambios guardados correctamente';
        }
        return $ret;
    }

    function recuperar()
    {
        $datos = $this->getDatosFormulario();
        if (count($datos) > 0)
            $this->post['email'] = $datos['email'];
        $this->campos = array(
            'email' => array(
                'tipo' => 'texto',
                'nombre' => 'email',
                'requerimiento' => 'texto,email'
            )
        );
        $this->post['email'] = strtolower($this->post['email']);
        $this->validarPost();
        $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, array(
            'email' => $this->post['email'],
            'activo' => 1
        )));
        if (count($reg) == 0) {
            $this->errores['email'] = 'Email no registrado';
            tirarError(215, 'Email no registrado');
        }
        $ok = $this->dbEjecutar($this->sqlUpdate($this->tabla, array(
            'recupera' => 1
        ), array(
            'id' => $reg[0]['id']
        )));
        if ($ok) {
            $mail = new emails();
            $limite = date('Ymd', strtotime('+1 week'));
            $reg[0]['link'] = 'https:' . Raiz . 'recuperando/' . $reg[0]['idpublico'] . '/' . $limite . '/' . md5($reg[0]['idpublico'] . CODENAME . $limite);
            $datos = array(
                'plantilla' => 'recuperar',
                'asunto' => 'Recuperar contraseña en ' . CLIENTE,
                'para' => $this->post['email'],
                'datos' => $reg[0]
            );
            $ok = $mail->enviar($datos);
            if ($ok) {
                $ret = array(
                    'error' => 0,
                    'icono' => 'fa fa-check',
                    'mensaje' => 'Te enviamos un email para restear tu contraseña.'
                );
                if (DEBUGEAR)
                    $ret['link'] = $reg[0]['link'];
                if (PANEL_ADMIN) {
                    unset($ret['mensaje']);
                    $ret['toast'] = getToast('Atención', 'Email para reseteo de contraseña enviado');
                }
            } else
                $ret = array(
                    'error' => 216,
                    'mensaje' => 'Ocurrió un error'
                );
            return $ret;
        }
        tirarError(215, 'Ocurrió un error');
    }

    function loguear()
    {
        $this->campos = array(
            'email' => array(
                'tipo' => 'texto',
                'nombre' => 'email',
                'requerimiento' => 'texto,email'
            ),
            'contrasenia' => array(
                'tipo' => 'texto',
                'nombre' => 'contrasenia',
                'requerimiento' => 'texto'
            )
        );
        $this->post['email'] = strtolower(@$this->post['email'] ?? '');
        $this->validarPost();
        $contrasenia = md5($this->post['contrasenia']);
        unset($this->post['contrasenia']);
        $recordar = intval(@$this->post['recordar']);
        unset($this->post['recordar']);
        $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, $this->post));
        if (count($reg) == 0) {
            $this->errores['email'] = 'El usuario no existe';
            throw new Exception('Datos ingresados incorrectos', 501);
        } else if ($reg[0]['publicado'] != 1) {
            $this->errores['email'] = 'Usuario deshabilitado';
            throw new Exception('Usuario deshabilitado', 503);
        } else if ($reg[0]['contrasenia'] != $contrasenia) {
            $this->errores['contrasenia'] = 'Contraseña incorrecta.';
            throw new Exception('Datos ingresados incorrectos', 502);
        }
        $this->setActualArreglado($reg[0]);
        if ($recordar) {
            $this->sesSet('recordar', true);
            $this->sesPonerCookies();
        }
        $ret = array(
            'error' => 0,
            'icono' => 'fa-check',
            'mensaje' => 'Aguarde un instante',
            'redireccion' => RaizPanel
        );
        if (PANEL_ADMIN) {
            $ret['redireccion'] = RaizPanel;
        }
        return $ret;
    }

    function login()
    {
        return $this->loguear();
    }

    function validarRecuperacion($idp, $fecha, $hash)
    {
        $this->sesDesloguear();
        if (md5($idp . CODENAME . $fecha) != $hash)
            redirigir(RaizPanel . 'home/1');
        if ($fecha < date('Ymd'))
            redirigir(RaizPanel . 'home/2');
        $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, array(
            'idpublico' => $idp,
            'activo' => 1,
            'recupera' => 1
        )));
        if (count($reg) == 0) {
            redirigir(RaizPanel . 'home/3');
        }
        $this->setActualArreglado($reg[0]);
        $this->sesSet('recordar', true);
        redirigir(RaizPanel . 'contrasenia');
    }

    function setActualArreglado($r, $seccion = SESION_LOGINS)
    {
        $this->sesSetActual($r, $seccion);
    }

    function guardarDerivado()
    {
        try {
            $this->controlarContrasenias();
        } catch (Exception $e) {}
        try {
            $this->validarPost();
        } catch (Exception $e) {}
        if (count($this->errores) > 0) {
            throw new Exception('Hay errores en el formulario', 1000);
        }
        $ret = $this->objGuardar();
        return $ret;
    }
}