<?php

trait Objetos
{
    use Sesion;
    use Consultas;
    use BaseDeDatos;
    use Plantillas;

    public $defaultAnchoBS = 'col-12';

    public $agregable = false;

    public $plnListaCustom = null;

    public $sqlRegistrosOrdenadosCustom = null;

    public $sqlRegistrosListadosCustom = null;

    public $puedeClonar = false;

    public $puedeHijear = false;

    public $accionesAdicionales = array();

    public $nombrePadre = '';

    public $errores = array();

    public $campos = array();

    public $principal;

    public $tabla = null;

    public $nombre = null;

    public $datosCruzados = array(
        'valor' => 'id',
        'etiqueta' => 'nombre'
    );

    public $puedeAgregar = array();

    public $puedeEditar = array();

    public $puedeBorrar = array();

    public $puedeExportar = false;

    public $puedeFiltrar = false;

    public $filtro = array(
        'activo' => 1
    );

    public $conAcciones = true;

    public $id = null;

    public $idpublico = null;

    public $orden = 'id asc';

    public $validado = false;

    public $clasePadre = '';

    public $accesoNecesario = false;

    public $buscarPermiso = 'agregar';

    public $bearerId = 0;

    public $bearerIdUsuario = 0;

    public $links = array();

    public $cachearFormularios = false;

    public $cachearFormularioNombre = 'cache';

    public $conOrdenamiento = false;

    public $datatable = false;

    public $datatableUnAjax = false, $datatablaUnAjaxConfig = array(
        'columns' => array(
            array(
                'title' => 'Nombre',
                'data' => 'nombre'
            ),
            array(
                'title' => 'Acciones',
                'data' => 'idpublico'
            )
        ),
        'columnDefs' => array(
            array(
                "targets" => -1,
                "searchable" => false,
                "sortable" => false,
                "render" => 'renderAcciones'
            )
        )
    );

    public $buscarLista = array();

    public $defaultPublicado = 1;

    public $customListaPlantilla = null;

    public $ordenDT = array(
        array(
            0,
            'asc'
        )
    );

    public $formularioPendiente = null;

    function inciar($principal, $conectar = true)
    {
        if (is_null($this->nombre)) {
            $this->nombre = ucfirst(get_class($this));
        }
        if (is_null($this->tabla)) {
            $this->tabla = get_class($this);
        }
        $this->principal = $principal;
        if ($conectar || (PANEL_ADMIN && $this->conexion === false)) {
            $this->conectar();
        }
    }

    function controlarAcceso($redirigir = false, $acceso = 'agregar')
    {
        if ($this->accesoNecesario === true)
            return true;
        $agregar = in_array($this->sesGet('puesto'), $this->puedeAgregar);
        $editar = in_array($this->sesGet('puesto'), $this->puedeEditar);
        $borrar = in_array($this->sesGet('puesto'), $this->puedeBorrar);
        $this->buscarPermiso = $acceso;
        $puede = $$acceso;
        if (!$puede) {
            if ($redirigir) {
                if (VIA_VISTA)
                    redirigir(RaizPanel);
                else {
                    throw new Exception('No cuenta con el acceso necesario: ' . $acceso . ' en ' . $this->nombre, 404);
                }
            }
            return false;
        }
        return true;
    }

    function armarLista()
    {
        $listables = array();
        foreach ($this->campos as $c) {
            if (isset($c['listado']) && ($c['listado'] === false))
                continue;
            $listables[] = array(
                'nombre' => $c['mostrar'],
                'key' => $c['nombre']
            );
        }
        return $listables;
    }

    function armarFormulario($multiple = false, $padre = null)
    {
        if (!$this->controlarAcceso(false, $this->buscarPermiso))
            return false;
        $archivoCache = 'archivos/cache/' . $this->cachearFormularioNombre . '.pln';
        if ($this->cachearFormularios && file_exists($archivoCache)) {
            $lineas = @json_decode(@file_get_contents($archivoCache), true);
            return $lineas;
        }
        $multiID = ($multiple ? '2' : '');
        $datos = $this->getDatosFormulario();
        $lineas = array();
        $campos = array();
        foreach ($this->campos as $c) {
            if (!isset($c['tipo']))
                continue;
            end($lineas);
            $keyLinea = key($lineas);
            if (is_null($keyLinea))
                $keyLinea = 0;
            if (!isset($c['mostrar']))
                $c['mostrar'] = ucfirst($c['nombre']);
            switch (@$c['tipo']) {
                case 'link':
                    $c['link'] = $this->getLink($datos);
                    break;
                case 'binario':
                    $c['chequeado'] = (intval(@$datos[$c['nombre']]) > 0) ? 'checked="checked"' : '';
                    break;
                case 'checkboxes-viejo':
                    $default = @$c['default'];
                    if (isset($c['cruzada'])) {
                        $claseNombre = $c['cruzada'];
                        require_once BITDIX_DIR . "particular/controladores/{$claseNombre}.php";
                        $relativo = new $claseNombre($this->principal, false);
                        if (method_exists($relativo, 'listaCruzada')) {
                            $opciones = $this->dbSelectQuery($relativo->listaCruzada());
                        } else {
                            $opciones = $this->dbSelectQuery($this->sqlCruzada($relativo->tabla, $relativo->datosCruzados, null, $relativo->conOrdenamiento));
                        }
                    }
                    if (isset($c['opciones'])) {
                        foreach ($c['opciones'] as $ko => $vo) {
                            array_unshift($opciones, array(
                                'valor' => $ko,
                                'etiqueta' => $vo
                            ));
                        }
                    }
                    $hijos = $this->getHijos($c['nombre']);
                    $valores = array();
                    foreach ($opciones as $ko => $vo) {
                        $opciones[$ko]['selecto'] = in_array($vo['valor'], $hijos) ? 'selected="selected" checked="checked" ' : '';
                        $opciones[$ko]['valor'] = strval($opciones[$ko]['valor']);
                        if (in_array($vo['valor'], $hijos)) {
                            $valores[$ko]['valor'] = strval($opciones[$ko]['etiqueta']);
                        }
                    }
                    $c['ponerBloques'][] = array(
                        $opciones,
                        'Opciones' . $multiID
                    );
                    $c['ponerBloques'][] = array(
                        $valores,
                        'Valores' . $multiID
                    );
                    break;
                case 'mostrar':
                    if (!isset($c['cruzada'])) {
                        $c['valor'] = strval(@$datos[$c['nombre']]);
                        break;
                    }
                case 'checkboxes':
                case 'checkjson':
                case 'tags':
                case 'select':
                case 'mostrarSelect':
                case 'radios':
                case 'multiple':
                    $random = random(8);
                    $default = @$c['default'];
                    $opciones = array();
                    if (isset($c['cruzada'])) {
                        $claseNombre = @$c['cruzada'];
                        if (file_exists(BITDIX_DIR . "particular/controladores/{$claseNombre}.php")) {
                            require_once BITDIX_DIR . "particular/controladores/{$claseNombre}.php";
                        } elseif (file_exists(BITDIX_DIR . "general/controladores/{$claseNombre}.php")) {
                            require_once BITDIX_DIR . "general/controladores/{$claseNombre}.php";
                        } else {
                            tirarError(12312, "No existe el archivo $claseNombre");
                        }
                        $relativo = new $claseNombre($this->principal, false);
                        if (method_exists($relativo, 'listaCruzada')) {
                            $opciones = $this->dbSelectQuery($relativo->listaCruzada($c));
                        } else {
                            $relativoFiltro = $relativo->filtro;
                            if (isset($c['filtro']))
                                $relativoFiltro = array_merge($relativoFiltro, $c['filtro']);
                            $sql = $this->sqlCruzada($relativo->tabla, $relativo->datosCruzados, $relativoFiltro, $relativo->conOrdenamiento);
                            $opciones = $this->dbSelectQuery($sql);
                        }
                    }
                    if (isset($c['opciones'])) {
                        foreach ($c['opciones'] as $kop => $vop) {
                            if (is_null($vop))
                                continue;
                            $opciones[] = array(
                                'etiqueta' => $vop,
                                'valor' => strval($kop)
                            );
                        }
                    }
                    $siSelecto = $c['tipo'] == 'radios' ? ' checked="checked" ' : ' selected="selected" ';
                    $selecto = (@$c['buscarSelecto'] === false) ? '' : $siSelecto;
                    foreach ($opciones as $ko => $vo) {
                        if (isset($datos[$c['nombre']])) {
                            $opciones[$ko]['selecto'] = ($vo['valor'] == @$datos[$c['nombre']]) ? $selecto : '';
                        } else {
                            $opciones[$ko]['selecto'] = ($vo['valor'] == @$default) ? $selecto : '';
                        }
                        $opciones[$ko]['valor'] = strval($opciones[$ko]['valor']);
                        if ($vo['valor'] == @$datos[$c['nombre']]) {
                            $c['valorSelecto'] = $vo['etiqueta'];
                        }
                        $opciones[$ko]['random'] = $random;
                    }
                    $c['ponerBloques'][] = array(
                        $opciones,
                        'Opciones' . $multiID
                    );
                    $editar = isset($c['editar']) ? $c['editar'] : true;
                    $c['ponerBloques'][] = array(
                        $editar,
                        'Editar'
                    );
                    $c['ponerBloques'][] = array(
                        !$editar,
                        'NoEditar'
                    );
                    if (@$c['tipo'] == 'mostrar')
                        $c['valor'] = $c['valorSelecto'];
                    $c['ponerBloques'][] = array(
                        @$c['select2'] === true,
                        'Select2'
                    );
                    break;
                case 'fechayhora':
                    if (isset($datos[$c['nombre']]) && @$datos[$c['nombre']] != '0000-00-00 00:00:00') {
                        $c['valor'] = getFechaHoraLegible(@$datos[$c['nombre']]);
                    } else if (isset($c['default'])) {
                        $c['valor'] = $c['default'];
                    }
                    break;
                case 'mostrarfechayhora':
                    if (isset($datos[$c['nombre']]) && @$datos[$c['nombre']] != '0000-00-00 00:00:00') {
                        $c['valor'] = getFechaHoraLegible(@$datos[$c['nombre']]);
                    } else if (isset($c['default'])) {
                        $c['valor'] = $c['default'];
                    }
                    break;
                case 'fecha':
                    if (isset($datos[$c['nombre']])) {
                        $c['valor'] = getFechaLegible(@$datos[$c['nombre']]);
                    } else if (isset($c['valor'])) {
                        $c['valor'] = getFechaLegible($c['valor']);
                    } else {
                        $c['valor'] = getFechaLegible(date('Y-m-d'));
                    }
                    break;
                case 'imagenMultiple':
                    if (isset($datos['imgs'])) {
                        $imgs = array();
                        $jd = json_decode($datos['imgs']);
                        if (is_array($jd))
                            foreach ($jd as $jdi)
                                $imgs[] = array(
                                    'imagen' => $jdi
                                );
                        $c['ponerBloques'][] = array(
                            $imgs,
                            'Items' . $multiID
                        );
                    }
                    break;
                case 'adjuntos':
                    $c['ponerBloques'][] = array(
                        $this->getRelaciones($c['nombre']),
                        'Items' . $multiID
                    );
                    break;
                case 'textareaJson':
                    $c['valor'] = strval(@$datos[$c['nombre']]);
                    if (!isJson($c['valor'])) {
                        $c['valor'] = json_encode(array(
                            $c['valor']
                        ));
                    }
                    if ($c['valor'] == '')
                        $c['valor'] = '[]';
                    break;
                case 'subform':
                    $claseNombre = @$c['cruzada'];
                    require_once BITDIX_DIR . "particular/controladores/{$claseNombre}.php";
                    $relativo = new $claseNombre($this->principal, false);
                    $relativo->clasePadre = $this->tabla;
                    $relativo->id = 0;
                    $rel = $this->getRelaciones($c['nombre']);
                    array_unshift($rel, array(
                        'hijo' => '0',
                        'hijopublico' => ''
                    ));
                    foreach ($rel as $krel => $vrel) {
                        $relativo->idpublico = $vrel['hijopublico'];
                        $rel[$krel]['ponerBloques'][] = array(
                            $relativo->armarFormulario(true, $c['cruzada']),
                            'Lineas2'
                        );
                    }
                    $c['ponerBloques'][] = array(
                        $rel,
                        'Subuforms'
                    );
                    break;
                case 'sorteable':
                    $claseNombre = @$c['cruzada'];
                    $rel = $this->getHijosCompletos($c['nombre']);
                    require_once BITDIX_DIR . "particular/controladores/{$claseNombre}.php";
                    $relativo = new $claseNombre($this->principal, false);
                    foreach ($rel as &$ree)
                        $ree['tipoNombre'] = @$relativo->campos['tipo']['opciones'][@$ree['tipo']];
                    $c['ponerBloques'][] = array(
                        $rel,
                        'Sorteados'
                    );
                    break;
                default:
                    $c['valor'] = (isset($datos[$c['nombre']]) ? strval(@$datos[$c['nombre']]) : strval(@$c['valor']));
                    break;
            }
            if (!isset($c['anchoBS4']))
                $c['anchoBS4'] = $this->defaultAnchoBS;
            if ($multiple)
                $c['nombre'] = @$padre . '[' . $c['nombre'] . '][' . ($this->idpublico != '' ? 'hijo-' . $this->id : '') . ']';
            $campos[] = array(
                'anchoBS4' => $c['anchoBS4'],
                'linea' => $keyLinea,
                'ponerBloques' => array(
                    array(
                        array(
                            $c
                        ),
                        ucfirst(@$c['tipo']) . $multiID
                    )
                )
            );
            $lineas[$keyLinea] = array(
                'ponerBloques' => array(
                    array(
                        $campos,
                        'Campos' . $multiID
                    )
                )
            );
        }
        if ($this->cachearFormularios)
            @file_put_contents($archivoCache, json_encode($lineas));
        return $lineas;
    }

    function validarPost()
    {
        if ($this->validado)
            return true;
        foreach ($this->campos as $c) {
            try {
                if (isset($c['requerimiento'])) {
                    $requerimientos = explode(',', $c['requerimiento']);
                    foreach ($requerimientos as $req2) {
                        $partes = explode(':', $req2);
                        $req = $partes[0];
                        $funcion = 'validar' . ucfirst($req);
                        if (!function_exists($funcion))
                            tirarError(10, $funcion);
                        switch ($funcion) {
                            case 'validarRangoFechas':
                                break;
                            case 'validarIguala':
                                $this->post[$c['nombre']] = @$funcion($this->post[$c['nombre']], $this->post[$partes[1]]);
                                break;
                            case 'validarTimeMayor':
                            case 'validarIguala':
                                $this->post[$c['nombre']] = @$funcion(@$this->post[$c['nombre']], @$this->post[$partes[1]]);
                                break;
                            default:
                                if ($c['tipo'] == 'multiple' && $c['requerimiento'] == 'texto') {
                                    @$funcion(@implode('', @$_POST[$c['nombre']]));
                                } else {
                                    try {
                                        $this->post[$c['nombre']] = @$funcion($this->post[$c['nombre']]);
                                    } catch (Exception $e) {
                                        if (@$this->post[$c['nombre']] != '' || $req == 'texto')
                                            throw $e;
                                    }
                                }
                                break;
                        }
                    }
                }
                if (isset($c['aplicacion'])) {
                    $aplicaciones = explode(',', $c['aplicacion']);
                    foreach ($aplicaciones as $apl2) {
                        $partes = explode(':', $apl2);
                        $apl = $partes[0];
                        $funcion = 'get' . ucfirst($apl);
                        if (!function_exists($funcion)) {
                            $funcion = 'validar' . ucfirst($apl);
                            if (!function_exists($funcion))
                                tirarError(10, $funcion);
                        }
                        switch ($funcion) {
                            case 'getIguala':
                                if ($this->post[$c['nombre']] != '' || $this->post[$partes[1]] != '') {
                                    $this->post[$c['nombre']] = @$funcion($this->post[$c['nombre']], $this->post[$partes[1]]);
                                }
                                break;
                            default:
                                $this->post[$c['nombre']] = @$funcion($this->post[$c['nombre']]);
                                break;
                        }
                    }
                }
                if (@$c['unico']) {
                    $this->unico($c, true, null, array(
                        "idpublico!='{$this->getId()}' and activo=1"
                    ));
                }
                if (@$c['tipo'] == 'textareaJson') {
                    $this->post[$c['nombre']] = array_reverse($this->post[$c['nombre']]);
                    for ($x = 0; $x < count($this->post[$c['nombre']]); $x++) {
                        if ($this->post[$c['nombre']][$x] == '')
                            unset($this->post[$c['nombre']][$x]);
                    }
                    $this->post[$c['nombre']] = limpiarVariable(json_encode($this->post[$c['nombre']]), $this->conexion);
                }
                if (@$c['tipo'] == 'binario') {
                    $this->post[$c['nombre']] = (!isset($this->post[$c['nombre']])) ? 0 : $this->post[$c['nombre']];
                }
                if (@$c['tipo'] == 'textoEnriquecido') {
                    // $rompeLineas = '<br /><br />';
                    // $this->post[$c['nombre']] = str_replace('<p>', '', $this->post[$c['nombre']]);
                    // $this->post[$c['nombre']] = str_replace('</p>', $rompeLineas, $this->post[$c['nombre']]);
                    // $partesBR = explode($rompeLineas, $this->post[$c['nombre']]);
                    // if (trim($partesBR[count($partesBR) - 1]) == '')
                    //     array_pop($partesBR);
                    // $this->post[$c['nombre']] = implode($rompeLineas, $partesBR);
                }
                if (@$c['tipo'] == 'subform') {
                    $claseNombre = $c['nombre'];
                    require_once BITDIX_DIR . "particular/controladores/{$claseNombre}.php";
                    $relativo = new $claseNombre($this->principal, false);
                }
                if (@$c['tipo'] == 'imagenMultiple') {
                    $this->post[$c['nombre']] = json_encode(@$this->post[$c['nombre']]);
                }
            } catch (Exception $e) {
                $this->errores[$c['nombre']] = $e->getMessage();
            }
        }
        if (@count($this->errores) > 0) {
            tirarError(1);
        }
        unset($this->post['g-recaptcha-response']);
        $this->validado = true;
    }

    function despuesDeTodo() {}

    function agregar()
    {
        $this->controlarAcceso(true);
        $id = false;
        $this->validarPost();
        $this->excluirRelaciones();
        // TODO: validar post de relaciones excluidas antes de guardar
        if (!isset($this->post['idpublico']) || $this->post['idpublico'] == '') {
            $idpublico = $this->getUnico();
            $this->post['idpublico'] = $idpublico;
        } else {
            $idpublico = $this->post['idpublico'];
        }
        $ok = $this->dbEjecutar($this->sqlInsert($this->tabla, $this->post));
        if ($ok) {
            $id = $this->dbUltimoInsertId();
            $this->id = $id;
            $this->idpublico = $idpublico;
            $this->guardarRelaciones($idpublico);
            $this->despuesDeTodo();
        }
        if (DEBUGEAR && PANEL_ADMIN) {
            $red = RaizPanel . $this->tabla . '/agregar';
        } else {
            $red = $this->redireccion();
        }
        return array(
            'nuevo' => true,
            'error' => $ok ? 0 : 1,
            'redireccion' => $red,
            'id' => $id,
            'idpublico' => $idpublico
        );
    }

    function editar($extraFiltro = array())
    {
        $this->controlarAcceso(true, 'editar');
        $this->excluirRelaciones();
        // TODO: validar post de relaciones excluidas antes de guardar
        $this->validarPost();
        $idp = $this->getId();
        $filtro = array(
            'idpublico' => $idp
        );
        $filtro = array_merge($filtro, $extraFiltro);
        $ok = $this->dbEjecutar($this->sqlUpdate($this->tabla, $this->post, $filtro));
        $this->guardarRelaciones($idp);
        $this->idpublico = $idp;
        $this->despuesDeTodo();
        return array(
            'nuevo' => false,
            'error' => $ok ? 0 : 1,
            'idpublico' => $idp
        );
    }

    function excluirRelaciones()
    {
        foreach ($this->campos as $c) {
            switch (@$c['tipo']) {
                case 'adjuntos':
                    $this->formularioPendiente[$c['nombre']] = @$this->post[$c['nombre']];
                    unset($this->post[$c['nombre']]);
                    break;
                case 'checkboxes':
                case 'multiple':
                case 'tags':
                    $this->formularioPendiente[$c['nombre']] = @$this->post[$c['nombre']];
                    unset($this->post[$c['nombre']]);
                    break;
                case 'subform':
                    $ids = @$this->post[$c['cruzada']];
                    if (is_array($ids)) {
                        $items = array();
                        $lasKeys = array_keys($ids);
                        foreach ($ids[$lasKeys[0]] as $pos => $noUsar) {
                            $items[$pos] = array();
                            foreach ($lasKeys as $laKey) {
                                $items[$pos][$laKey] = @$ids[$laKey][$pos];
                            }
                        }
                        $claseNombre = $c['cruzada'];
                        require_once BITDIX_DIR . "particular/controladores/{$claseNombre}.php";
                        $relativo = new $claseNombre($this->principal, false);
                        $losIds = array();
                        foreach ($items as $kpost => $post) {
                            $relativo->id = 0;
                            $relativo->post = $post;
                            try {
                                $relativo->validado = false;
                                $relativo->validarPost();
                            } catch (Exception $e) {
                                $this->errores[$claseNombre][$kpost] = $relativo->errores;
                                $relativo->errores = array();
                            }
                        }
                    }
                    $this->formularioPendiente[$c['cruzada']] = @$this->post[$c['cruzada']];
                    unset($this->post[$c['cruzada']]);
                    break;
            }
        }
    }

    function guardarRelaciones($padreId = 0)
    {
        if (isset($this->formularioPendiente) && is_array($this->formularioPendiente)) {
            foreach (@$this->formularioPendiente as $hijos => $ids) {
                if (@$this->campos[$hijos]['tipo'] == 'subform' && is_array($ids)) {
                    $items = array();
                    $lasKeys = array_keys($ids);
                    foreach ($ids[$lasKeys[0]] as $pos => $noUsar) {
                        $items[$pos] = array();
                        foreach ($lasKeys as $laKey) {
                            $items[$pos][$laKey] = @$ids[$laKey][$pos];
                        }
                    }
                    $claseNombre = $hijos;
                    require_once BITDIX_DIR . "particular/controladores/{$claseNombre}.php";
                    $relativo = new $claseNombre($this->principal, false);
                    $relativo->accesoNecesario = $this->accesoNecesario;
                    $losIds = array();
                    $losIdsError = array();
                    foreach ($items as $kp => $post) {
                        $idph = str_replace('hijo-', '', $kp);
                        $relativo->post = $post;
                        if (isset($relativo->post['imgs']) && is_array($relativo->post['imgs']))
                            $relativo->post['imgs'] = json_encode($relativo->post['imgs']);
                        $relativo->validado = false;
                        if (strlen($idph) < strlen($kp)) {
                            $relativo->id = $idph;
                            $datt = $relativo->dbSelectQuery($relativo->sqlSelect($relativo->tabla, array(
                                'id' => $idph
                            )));
                            $relativo->idpublico = $datt[0]['idpublico'];
                            try {
                                $ok = $relativo->editar();
                                if ($ok['error'] == 0)
                                    $losIds[] = $idph;
                            } catch (Exception $e) {
                            }
                        } else {
                            $relativo->id = 0;
                            try {
                                $ok = $relativo->agregar();
                                if ($ok['error'] == 0)
                                    $losIds[] = $ok['id'];
                                else
                                    $losIdsError[] = $ok;
                            } catch (Exception $e) {
                                $losIdsError[] = $e;
                            }
                        }
                    }
                    if (DEBUGEAR) {
                        foreach ($relativo->sql as $sql)
                            $this->sql[] = $sql;
                    }
                    $ids = $losIds;
                }
                $filtro = array(
                    'padres' => $this->tabla,
                    'padre' => $padreId,
                    'hijos' => $hijos
                );
                $this->dbEjecutar($this->sqlDelete('relaciones', $filtro));
                if (is_array(@$ids)) {
                    foreach ($ids as $k => $id) {
                        if ($id == '')
                            continue;
                        $filtro['hijo'] = $id;
                        $filtro['posicion'] = $k + 1;
                        $this->dbEjecutar($this->sqlInsert('relaciones', $filtro));
                    }
                }
                if (@$this->campos[$hijos]['limpiarHuerfanos'] === true)
                    $this->dbEjecutar($this->sqlDeleteHuerfanos($filtro));
            }
        }
    }

    function getRelaciones($hijos = '', $id = null)
    {
        if (is_null($id))
            $id = $this->getId();
        $filtro = array(
            'padres' => $this->tabla,
            'padre' => $id,
            'hijos' => $hijos
        );
        $sql = $this->sqlRelacionesHijos($filtro);
        return $this->dbSelectQuery($sql);
    }

    function redireccion($donde = null)
    {
        if (is_null($donde)) {
            $donde = aURL($this->nombre) . '/tablaAjax';
        }
        return RaizPanel . $donde;
    }

    function borrar()
    {
        $this->controlarAcceso(false, 'borrar');
        $idpublico = $this->getId();
        $update = array(
            'activo' => 0
        );
        $datos = $this->getDatosFormulario($idpublico);
        if (isset($datos['email']))
            $update['email'] = 'borrado.' . date('YmdHis') . '.' . $datos['email'];
        $ok = $this->dbEjecutar($this->sqlUpdate($this->tabla, $update, array(
            'idpublico' => $idpublico
        )));
        if ($ok)
            $this->despuesDeTodo();
        $ret = array(
            'error' => $ok ? 0 : 1,
            'refrescarTabla' => true,
            'idp' => $idpublico
        );
        if ($this->conOrdenamiento && !$this->datatable)
            $ret['redireccion'] = RaizPanel . $this->datosListado['claseUrl'];
        else
            unset($ret['redireccion']);
        if (method_exists($this, 'constatar'))
            $this->constatar();
        return $ret;
    }

    function unico($c = null, $integrado = false, $tabla = null, $excluido = array('id!=0 and activo=1'))
    {
        if (is_null($tabla)) {
            $tabla = $this->tabla;
        }
        if (is_null($c)) {
            $postKeys = array_keys($this->post);
            $c = $this->campos[$postKeys[0]];
        }
        $filtro = array(
            $c['nombre'] => @$this->post[$c['nombre']],
            $excluido
        );
        $sql = $this->sqlSelect($tabla, $filtro);
        $reg = $this->dbSelectQuery($sql);
        if (count($reg) > 0) {
            if ($integrado) {
                tirarError(3);
            } else {
                try {
                    tirarError(3);
                } catch (Exception $e) {
                    return array(
                        'error' => 1,
                        'errores' => array(
                            $c['nombre'] => $e->getMessage()
                        )
                    );
                }
            }
        }
    }

    function tablaAjax()
    {
        $pagina = intval(@$this->post['pagina']);
        $pagina--;
        if ($pagina < 0)
            $pagina = 0;
        $cantidad = intval(@$this->post['cantidad']);
        if ($cantidad < 1)
            $cantidad = TABLA_POR_PAGINA;
        $desde = $pagina * $cantidad;
        $orden = explode(',', @$this->post['orden']);
        $retorno = array();
        $datos = array();
        $cruzadas = array();
        foreach ($this->campos as $c) {
            if (@$c['listar']) {
                $datos[$c['nombre']] = array(
                    'titulo' => isset($c['mostrarLista']) ? $c['mostrarLista'] : (isset($c['mostrar']) ? $c['mostrar'] : ucfirst($c['nombre'])),
                    'especial' => (in_array($this->sesGet('puesto'), $this->puedeEditar) ? @$c['tablaEspecial'] : (@$c['tablaEspecial'] != 'links' ? null : @$c['tablaEspecial'])),
                    'acciones' => (in_array($this->sesGet('puesto'), $this->puedeEditar) ? @$c['acciones'] : null),
                    'nombre' => $c['nombre'],
                    'buscar' => @$c['buscar'] | false,
                    'tipo' => @$c['tipo']
                );
            }
        }
        $buscar = explode('!**!', @$this->post['buscar']);
        foreach ($buscar as $bus) {
            if ($bus == '')
                continue;
            $buspar = explode('!*!', $bus);
            if (@$buspar[0] == '' || @$buspar[1] == '')
                continue;
            $campo = null;
            foreach ($this->campos as $c) {
                if ($buspar[0] == $c['nombre'])
                    $campo = $c;
            }
            if ($campo['tipo'] == 'select') {
                if (isset($campo['cruzada'])) {
                    require_once BITDIX_DIR . "particular/controladores/{$campo['cruzada']}.php";
                    $claseCruzada = new $campo['cruzada']($this->principal, false);
                    if (method_exists($claseCruzada, 'listaCruzada')) {
                        $regCruce = $this->dbSelectQuery($claseCruzada->listaCruzada());
                    } else {
                        $regCruce = $this->dbSelectQuery($this->sqlSelect($claseCruzada->tabla, array(
                            'activo' => 1
                        ), $claseCruzada->datosCruzados));
                    }
                    foreach ($regCruce as $rCruce) {
                        if (isset($rCruce['nombre']))
                            $cruzadas[$campo['cruzada']][$rCruce['id']] = $rCruce['nombre'];
                        else
                            $cruzadas[$campo['cruzada']][$rCruce['id']] = $rCruce[$claseCruzada->datosCruzados['etiqueta']];
                    }
                    $input = $buspar[1];
                    $result = array_filter($cruzadas[$campo['cruzada']], function ($item) use ($input) {
                        if (stripos($item, $input) !== false) {
                            return true;
                        }
                        return false;
                    });
                    $this->filtro[$buspar[0]] = array(
                        "{$buspar[0]} in (" . implode(',', array_keys($result)) . ")"
                    );
                }
                if (isset($campo['opciones'])) {
                    $buspar[1] = strtolower($buspar[1]);
                    $buscarOpciones = array();
                    foreach ($campo['opciones'] as $kopc => $vopc) {
                        $valorLang = $vopc;
                        $langKey = str_replace(array(
                            '{',
                            '}'
                        ), '', $vopc);
                        $buscarOpciones[$kopc] = strtolower(isset($lang[$langKey]) ? $lang[$langKey] : $valorLang);
                    }
                    $input = preg_quote($buspar[1], '~');
                    $result = preg_grep('~' . $input . '~', $buscarOpciones);
                    $inver = implode(',', array_keys($result));
                    $this->filtro[$buspar[0]] = array(
                        "{$buspar[0]} in ($inver)"
                    );
                }
            } else
                $this->filtro[$buspar[0]] = array(
                    "{$buspar[0]} like '%{$buspar[1]}%'"
                );
        }
        if (method_exists($this, 'customSelectTablaAjax')) {
            $reg = $this->dbSelectQuery($this->customSelectTablaAjax($this->tabla, $this->filtro, array_keys($datos), $this->orden . " limit $desde, $cantidad"));
            $regTotal = $this->dbSelectQuery($this->customSelectTablaAjax($this->tabla, $this->filtro, 'count(*) as cantidad'));
        } else {
            $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, $this->filtro, array_keys($datos), $this->orden . " limit $desde, $cantidad"));
            $regTotal = $this->dbSelectQuery($this->sqlSelect($this->tabla, $this->filtro, 'count(*) as cantidad'));
        }
        $retorno['total'] = intval($regTotal[0]['cantidad']);
        $retorno['paginas'] = calcularPaginas($retorno['total'], $cantidad, $pagina);
        $retorno['paginaActiva'] = $pagina + 1;
        $retorno['datos'] = array();
        $cruzadas = array();
        foreach ($this->campos as $c) {
            if (@$c['listar'] === true) {
                switch (@$c['tipo']) {
                    case 'select':
                        if (isset($c['cruzada'])) {
                            require_once BITDIX_DIR . "particular/controladores/{$c['cruzada']}.php";
                            $claseCruzada = new $c['cruzada']($this->principal, false);
                            if (method_exists($claseCruzada, 'listaCruzada')) {
                                $regCruce = $this->dbSelectQuery($claseCruzada->listaCruzada());
                            } else {
                                $regCruce = $this->dbSelectQuery($this->sqlSelect($claseCruzada->tabla, array(
                                    'activo' => 1
                                ), $claseCruzada->datosCruzados));
                            }
                            foreach ($regCruce as $rCruce) {
                                if (isset($rCruce['nombre']))
                                    $cruzadas[$c['cruzada']][$rCruce['id']] = $rCruce['nombre'];
                                else
                                    $cruzadas[$c['cruzada']][$rCruce['id']] = $rCruce[$claseCruzada->datosCruzados['etiqueta']];
                            }
                        }
                        if (isset($c['opciones'])) {
                            foreach ($c['opciones'] as $keyCruce => $rCruce) {
                                $cruzadas[$c['nombre']][$keyCruce] = $rCruce;
                            }
                        }
                        break;
                }
            }
        }
        foreach ($reg as $r) {
            foreach ($this->campos as $c) {
                if (@$c['listar'] === true) {
                    switch (@$c['tipo']) {
                        // TODO: programar los select cruzados
                        case 'binario':
                            $r[$c['nombre']] = ($r[$c['nombre']] > 0) ? 'Sí' : 'No';
                            break;
                        case 'select':
                            if (isset($c['cruzada'])) {
                                $r[$c['nombre']] = @$cruzadas[$c['cruzada']][$r[$c['nombre']]];
                            }
                            if (isset($c['opciones'])) {
                                $valorLang = @$cruzadas[$c['nombre']][$r[$c['nombre']]];
                                $langKey = str_replace(array(
                                    '{',
                                    '}'
                                ), '', $valorLang);
                                $r[$c['nombre']] = isset($lang[$langKey]) ? $lang[$langKey] : $valorLang;
                            }
                            break;
                        case 'fecha':
                            $r[$c['nombre']] = getFechaLegible($r[$c['nombre']]);
                            break;
                        case 'fechayhora':
                            $r[$c['nombre']] = getFechaHoraLegible($r[$c['nombre']], true);
                            break;
                        case 'imagen':
                            $r[$c['nombre']] = getImagenFront($r[$c['nombre']], '30x30');
                            break;
                    }
                }
            }
            $retorno['datos'][] = array_values($r);
        }
        $retorno['columnas'] = array_values($datos);
        return $retorno;
    }

    function lista()
    {
        $ok = $this->getListado();
        return array('error' => 0, 'data' => $ok);
    }

    function listar()
    {
        $pagina = intval(@$this->get['pagina']);
        $cantidad = 30;
        $retorno = array();
        $datos = array();
        $cruzadas = array();
        if (method_exists($this, 'listadoParticular')) {
            $sqls = $this->listadoParticular($pagina * $cantidad, $cantidad);
            $total = $this->dbSelectQuery($sqls['total']);
            $reg = $this->dbSelectQuery($sqls['listado']);
            if (count($reg) > 0) {
                foreach (array_keys($reg[0]) as $columna) {
                    if (isset($sqls['encabezados']['sqls'][$columna])) {
                        $filtrosColumna = $this->dbSelectQuery($sqls['encabezados']['sqls'][$columna]);
                    } else {
                        $filtrosColumna = array();
                    }
                    $datos[$columna] = array(
                        'title' => $columna,
                        'esID' => $columna == 'id',
                        'esAcciones' => false,
                        'filtros' => $filtrosColumna,
                        'esImagen' => @$c['esImagen'] ? true : false,
                        'buscable' => isset($sqls['encabezados']['encabezados']['buscar'][$columna]) ? $sqls['encabezados']['encabezados']['buscar'][$columna]['nombre'] : false
                    );
                }
            }
            if ($this->conAcciones)
                $datos['acciones'] = array(
                    'title' => 'Acciones',
                    'esID' => false,
                    'esAcciones' => true
                );
            $retorno = array(
                'total' => intval($total[0]['cantidad']),
                'cantidad' => $cantidad,
                'pagina' => $pagina
            );
            foreach ($reg as $r) {
                if ($this->conAcciones)
                    $r['acciones'] = '!*ACCIONES*!' . $r['id'];
                $retorno['datos'][] = array_values($r);
            }
        } else {
            foreach ($this->campos as $c) {
                if (@$c['listar']) {
                    $datos[$c['nombre']] = array(
                        'title' => (isset($c['mostrarLista']) ? $c['mostrarLista'] : (isset($c['mostrar']) ? $c['mostrar'] : ucfirst($c['nombre']))),
                        'esID' => $c['nombre'] == 'id',
                        'esAcciones' => false,
                        'filtrar' => @$c['tipo'] == 'select',
                        'esImagen' => @$c['esImagen'] ? true : false
                    );
                }
            }
            $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, $this->filtro, array_keys($datos)));
            if ($this->conAcciones)
                $datos['acciones'] = array(
                    'title' => 'Acciones',
                    'esID' => false,
                    'esAcciones' => true
                );
            $cruzadas = array();
            foreach ($this->campos as $c) {
                if (@$c['listar'] === true) {
                    switch (@$c['tipo']) {
                        case 'select':
                            require_once BITDIX_DIR . "particular/controladores/{$c['cruzada']}.php";
                            $claseCruzada = new $c['cruzada']($this->principal, false);
                            if (method_exists($claseCruzada, 'listaCruzada')) {
                                $regCruce = $this->dbSelectQuery($claseCruzada->listaCruzada());
                            } else {
                                $regCruce = $this->dbSelectQuery($this->sqlSelect($claseCruzada->tabla, array(
                                    'activo' => 1
                                ), $claseCruzada->datosCruzados));
                            }
                            foreach ($regCruce as $rCruce) {
                                $cruzadas[$c['cruzada']][$rCruce['id']] = $rCruce['nombre'];
                            }
                            break;
                    }
                }
            }
            foreach ($reg as $r) {
                foreach ($this->campos as $c) {
                    if (@$c['listar'] === true) {
                        switch (@$c['tipo']) {
                            // TODO: programar los select cruzados
                            case 'binario':
                                $r[$c['nombre']] = ($r[$c['nombre']] > 0) ? 'Sí' : 'No';
                                break;
                            case 'select':
                                $r[$c['nombre']] = @$cruzadas[$c['cruzada']][$r[$c['nombre']]];
                                break;
                            case 'fecha':
                                $r[$c['nombre']] = getFechaLegible($r[$c['nombre']]);
                                break;
                            case 'fechayhora':
                                $r[$c['nombre']] = getFechaHoraLegible($r[$c['nombre']], true);
                                break;
                        }
                    }
                }
                if ($this->conAcciones)
                    $r['acciones'] = '!*ACCIONES*!' . @$r['id'];
                $retorno['datos'][] = array_values($r);
            }
        }
        $retorno['columnas'] = array_values($datos);
        return $retorno;
    }

    function getDatosFormulario($idpublico = '', $extraFiltro = array())
    {
        $ref = '/' . str_replace(array(
            'http:',
            'https:',
            Raiz
        ), array(
            '',
            '',
            ''
        ), $_SERVER['HTTP_REFERER'] ?? '');
        $uri = @$_SERVER['REQUEST_URI'];
        $datos = array();
        if ($idpublico == '') {
            $idpublico = $this->getId();
        }
        if ($idpublico != '') {
            $filtro = array(
                'activo' => 1,
                'idpublico' => $idpublico
            );
            $filtro = array_merge($filtro, $extraFiltro);
            $datos = $this->dbSelectQuery($this->sqlSelect($this->tabla, $filtro));
        }
        if (count($datos) > 0) {
            $datos = $datos[0];
        }
        $this->id = @$datos['id'];
        return $datos;
    }

    function getDatosById($id = 0)
    {
        $filtro = array(
            'activo' => 1,
            'id' => $id
        );
        $datos = $this->dbSelectQuery($this->sqlSelect($this->tabla, $filtro));
        if (count($datos) > 0) {
            $datos = $datos[0];
        }
        $this->idpublico = @$datos['idpublico'];
        $this->id = @$datos['id'];
        return $datos;
    }

    function getId($buscar = false)
    {
        if (!is_null($this->idpublico) && !$buscar)
            return $this->idpublico;
        if (VIA_VISTA) {
            $this->idpublico = @$this->principal->originalGet['idpublico'];
        }
        $this->idpublico = @$this->post['idpublico'];
        if (!isset($this->post['idpublico'])) {
            $this->idpublico = @$this->principal->originalGet['idpublico'];
        }
        return $this->idpublico;
    }

    function exportar()
    {
        $ret = array();
        $array = $this->dbSelectQuery($this->{$this->sqlRegistrosListadosCustom}());
        foreach ($array['columnas'] as $kv => $v) {
            $ret[0][] = $v['title'];
        }
        if ($array['columnas'][$kv]['esAcciones'] == true)
            unset($ret[0][$kv]);
        foreach ($array['datos'] as $v) {
            if ($array['columnas'][$kv]['esAcciones'] == true)
                unset($v[$kv]);
            else if ($array['columnas'][$kv]['esImagen'] == true)
                $v[$kv] == '' ? '' : $v[$kv] = Raiz . 'original-' . $v[$kv];
            $ret[] = $v;
        }
        $this->bajarExcel($ret);
    }

    function exportarParseado()
    {
        $ret = array();
        $reg = $this->dbSelectQuery($this->{$this->sqlRegistrosListadosCustom}());
        if (count($reg) > 0) {
            $reg = parsearRegistrosDatatable($reg, true);
            $ret[] = explode('!*!*!', $reg['columnasUnidas']);
            foreach ($reg['registros'] as $r) {
                $ret[] = array_values($r);
            }
        }
        $this->bajarExcel($ret);
    }

    function bajarExcel($ret)
    {
        header("Content-Disposition: attachment; filename=\"{$this->tabla}_" . date('YmdHis') . ".xls\"");
        header("Content-Type: application/vnd.ms-excel;");
        header("Pragma: no-cache");
        header("Expires: 0");
        $out = fopen("php://output", 'w');
        foreach ($ret as &$data) {
            foreach ($data as &$dd)
                $dd = utf8_decode($dd);
            fputcsv($out, $data, "\t");
        }
        fclose($out);
        exit();
    }

    function getListado()
    {
        if (!is_null($this->sqlRegistrosListadosCustom)) {
            $reg = $this->dbSelectQuery($this->{$this->sqlRegistrosListadosCustom}());
            $reg = parsearRegistrosDatatableUnAjax($reg);
            return $reg;
        } else {
            return $this->dbSelectQuery($this->sqlSelect($this->tabla, array(
                'activo' => 1
            ), '*', 'nombre asc'));
        }
    }

    function controlar($control = array())
    {
        foreach ($control as $k => $c) {
            foreach ($c as $f) {
                try {
                    $fun = "validar$f";
                    if (function_exists($fun))
                        $this->post[$k] = @$fun(@$this->post[$k]);
                } catch (Exception $e) {
                    $this->errores[$k] = $e->getMessage();
                }
            }
        }
    }

    function getHijos($hijos = '', $id = null, $tabla = null, $hijos_nombre = null)
    {
        $filtro = array(
            'hijos' => strtolower($hijos),
            'padre' => is_null($id) ? $this->getId() : $id,
            'padres' => strtolower(is_null($tabla) ? $this->tabla : $tabla),
            'hijos_nombre' => is_null($hijos_nombre) ? $hijos : $hijos_nombre
        );
        $ret = array();
        $reg = $this->dbSelectQuery($this->sqlRelacionesHijos($filtro));
        foreach ($reg as $r) {
            $ret[] = $r['hijo'];
        }
        return $ret;
    }

    function getHijosCompletos($hijos = '', $id = null, $tabla = null)
    {
        $filtro = array(
            'padres' => is_null($tabla) ? $this->tabla : $tabla,
            'padre' => is_null($id) ? $this->getId() : $id,
            'hijos' => $hijos
        );
        $reg = $this->dbSelectQuery($this->sqlRelacionesHijosCompletos($filtro));
        return $reg;
    }

    function getPadres($padres = '', $hijoId = null, $hijos = null)
    {
        $filtro = array(
            'padres' => $padres,
            'hijo' => $hijoId,
            'hijos' => $hijos
        );
        $ret = array();
        $reg = $this->dbSelectQuery($this->sqlRelacionesPadres($filtro));
        foreach ($reg as $r) {
            $ret[] = $r['padre'];
        }
        return $ret;
    }

    function getUnico($bulk = array(), $largo = 8, $tabla = null, $alfabeto = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890')
    {
        if (is_null($tabla))
            $tabla = $this->tabla;
        do {
            //$nuevo = random($largo, $alfabeto);
            $nuevo = CABECERA_ANIOMES . random($largo - strlen(CABECERA_ANIOMES), $alfabeto);
            $datos = array(
                'idpublico' => $nuevo
            );
            $previo = false;
            if (is_array($bulk))
                if (count($bulk) > 0) {
                    foreach ($bulk as $b) {
                        if (@$b['idpublico'] == $nuevo) {
                            $previo = true;
                            break;
                        }
                    }
                }
            $dbl = $this->dbSelectQuery($this->sqlSelect($tabla, $datos));
        } while (count($dbl) > 0 && !$previo);
        return $datos['idpublico'];
    }

    function setearUnicos()
    {
        $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, array(
            'idpublico' => ''
        )));
        foreach ($reg as $r) {
            do {
                $datos = array(
                    'idpublico' => random(8)
                );
                $dbl = $this->dbSelectQuery($this->sqlSelect($this->tabla, $datos));
            } while (count($dbl) > 0);
            $this->dbEjecutar($this->sqlUpdate($this->tabla, $datos, array(
                'id' => $r['id']
            )));
        }
    }

    function getIdPublicoResto($key = 0)
    {
        $this->principal->originalGet['idpublico'] = @$this->get['resto'][$key];
        $this->get['idpublico'] = @$this->get['resto'][$key];
        return $this->get['idpublico'];
    }

    function clonar()
    {
        $datos = $this->getDatosFormulario();
        $viejoIDP = $datos['idpublico'];
        $datos = limpiarVariable($datos, $this->conexion);
        $datos['idpublico'] = $this->getUnico();
        $nuevoIDP = $datos['idpublico'];
        unset($datos['id']);
        unset($datos['creado']);
        unset($datos['activo']);
        if ($datos['publicado'] == 1)
            $datos['publicado'] = 0;
        if (isset($datos['nombre']))
            $datos['nombre'] = $datos['nombre'] . " (copia " . date('d/m/Y') . ")";
        $this->dbEjecutar($this->sqlInsert($this->tabla, $datos));
        $ret = array(
            'error' => 0,
            'toast' => getToast(null, 'Elemento clonado')
        );
        $this->idpublico = $datos['idpublico'];
        if ($this->conOrdenamiento)
            $ret['redireccion'] = RaizPanel . $this->datosListado['claseUrl'];
        else
            unset($ret['redireccion']);
        if (method_exists($this, 'constatar'))
            $this->constatar();
        $this->dbEjecutar($this->sqlReplicarHijos($this->tabla, $viejoIDP, $nuevoIDP));
        return $ret;
    }

    function validarBearer()
    {
        unset($this->post['bearer']);
        $token = getBearerToken();
        if (encriptadoValido('web-' . session_id(), $token))
            return true;
        $token = $this->validarTokenHash($token);
        $reg = $this->dbSelectQuery($this->sqlValidarTokenSesion($token));
        if (count($reg) > 0) {
            if ($reg[0]['vigente'] > 0) {
                $this->bearerId = $reg[0]['id'];
                $this->bearerIdUsuario = $reg[0]['usuario'];
                $vencimiento = date('Y-m-d H:i:s', strtotime('+1 day'));
                $this->dbEjecutar($this->sqlRenovarToken($token, $vencimiento));
                return array(
                    'vigente' => 1,
                    'vencimiento' => $vencimiento
                );
            } else
                tirarError(2002, 'Bearer vencido');
        }
        tirarError(2001, 'Bearer inválido');
    }

    function crearBearer($base = '')
    {
        $token = $base . md5($base);
        return substr($token, 0, 16);
    }

    function validarTokenHash($token = '')
    {
        if (strlen($token) < 2)
            tirarError(2003, 'Bearer mal formado');
        $hash = substr($token, -1);
        $token = substr($token, 0, strlen($token) - 1);
        $hashReverso = substr(md5($token), 0, 1);
        if ($hashReverso != $hash)
            tirarError(2103, 'Bearer mal formado');
        return $token;
    }

    function buscar()
    {
        $cantidad = intval(@$this->post['bd_cantidad']);
        if ($cantidad == 0)
            $cantidad = TABLA_POR_PAGINA;
        $this->post['bd_inicio'] = intval(@$this->post['bd_inicio']);
        $inicio = $this->post['bd_inicio'];
        if ($inicio == 0)
            $inicio = 1;
        $inicio = $inicio - 1;
        $actual = intval(@$this->post['bd_inicio']);
        $this->post['bd_inicio'] = $inicio * $cantidad;
        $reg = $this->dbSelectQuery($this->sqlBuscar(@$this->post));
        $total = intval($reg['total'][0]['cantidad']);
        $ret = $reg['parte'];
        $this->post['bd_inicio']++;
        foreach ($ret as &$r) {
            $r = $this->parsearRetorno($r);
        }
        $new = parsearRegistrosDatatable($ret, true);
        foreach ($ret as $k => &$n) {
            $n = array_merge($n, $new['registros'][$k]);
        }
        return array(
            'error' => 0,
            'resultados' => $ret,
            'paginas' => calcularPaginas($total, $cantidad, $actual),
            'textoPaginas' => "$total registros encontrados"
        );
    }

    function traerEdicion($idp = null)
    {
        $datos = $this->getDatosFormulario($idp ?? '');
        $datos = $this->parsearRetorno($datos);
        foreach ($this->campos as $c) {
            switch (@$c['tipo']) {
                case 'date':
                    $datos[$c['nombre']] = getFechaLegible($datos[$c['nombre']]);
                    break;
                case 'multiple':
                    $hijos = $this->getHijos($c['cruzada'], $datos['idpublico'], $this->tabla);
                    $datos[$c['cruzada'] . '[]'] = $hijos;
                    break;
            }
        }
        return array(
            'error' => 0,
            'datos' => $datos
        );
    }

    function parsearRetorno($r)
    {
        if (isset($r['fecha']) && strlen($r['fecha'] == 10))
            $r['fechaHumano'] = getFechaLegible($r['fecha']);
        if (isset($r['nacimiento']))
            $r['nacimientoHumano'] = getFechaLegible($r['nacimiento']);
        if (isset($r['imgs'])) {
            $r['imgs'] = json_decode($r['imgs'], true);
        }
        if (isset($r['total'])) {
            $r['totalMoneda'] = getMoneda($r['total']);
        }
        if (isset($r['pagado_cuando'])) {
            $r['pagadoCuando'] = getFechaHoraLegible($r['pagado_cuando']);
        }
        if (isset($r['enviado'])) {
            $r['enviadoBool'] = BITDIX_BINARIOS[$r['enviado']];
        }
        return $r;
    }

    function guardar()
    {
        // TODO: restringir acceso
        $this->accesoNecesario = true;
        foreach ($this->campos as $c) {
            if (isset($c['mascara'])) {
                switch ($c['mascara']) {
                    case 'dinero':
                    case 'porcentaje':
                        $this->post[$c['nombre']] = str_replace(array(
                            '$',
                            '%',
                            ','
                        ), '', $this->post[$c['nombre']]);
                        break;
                }
            }
        }
        if (@$this->post['idpublico'] == '') {
            $this->setLogItem(0);
            $ret = $this->agregar();
        } else {
            $this->setLogItem(1);
            $ret = $this->editar();
        }
        if ($this->conOrdenamiento || $this->datatable) {
            $padre = '';
            if (isset($this->campos['padre'])) {
                $datos = $this->getDatosFormulario();
                $padre = '/' . $datos[$this->campos['padre']['nombre']];
            }
            $ret['redireccion'] = RaizPanel . $this->datosListado['claseUrl'] . $padre;
        } else {
            unset($ret['redireccion']);
        }
        if (method_exists($this, 'constatar')) {
            $this->constatar();
        }
        return $ret;
    }

    function ordenar()
    {
        $slides = $this->post['registros'];
        foreach ($slides as $k => $s)
            $this->dbEjecutar($this->sqlUpdate('', array(
                'posicion' => $k
            ), array(
                'idpublico' => $s
            )));
        if (method_exists($this, 'constatar'))
            $this->constatar();
        return array(
            'error' => 0,
            'toast' => getToast(null, 'Orden modificado correctamente')
        );
    }

    function togglear($campo = 'publicado', $mensaje = 'Publicación')
    {
        $ok = $this->dbEjecutar($this->sqlUpdate('', array(
            $campo => array(
                "$campo =if( $campo >0,0,1)"
            )
        ), array(
            'idpublico' => $this->getId()
        )));
        $datos = $this->getDatosFormulario();
        if (method_exists($this, 'constatar'))
            $this->constatar();
        return array(
            'error' => $ok ? 0 : 1,
            $campo => $datos[$campo],
            'toast' => $ok ? getToast(null, $mensaje . ' modificada correctamente') : getToast(null, 'Ocurrió un error', 'error')
        );
    }

    function adeactivar()
    {
        return $this->togglear('activo', 'Activación');
    }

    function getRegistrosOrdenados($vista = false)
    {
        $ret = array();
        $tieneImagen = null;
        if (VIA_VISTA || $vista) {
            foreach ($this->campos as $c)
                if (@$c['tipo'] == 'imagen') {
                    $tieneImagen = $c['nombre'];
                    break;
                }
            if ($this->conOrdenamiento && !is_null($this->sqlRegistrosOrdenadosCustom)) {
                $reg = $this->dbSelectQuery($this->{$this->sqlRegistrosOrdenadosCustom}());
            } else if (!$this->conOrdenamiento && !is_null($this->sqlRegistrosListadosCustom)) {
                $reg = $this->dbSelectQuery($this->{$this->sqlRegistrosListadosCustom}());
            }
        }
        if (!isset($reg)) {
            $filtro = array(
                'activo' => 1
            );
            if (isset($this->campos['padre'])) {
                $filtro[$this->campos['padre']['nombre']] = $this->campos['padre']['valor'];
            }
            $reg = $this->dbSelectQuery($this->sqlSelect('', $filtro, "*, nombre as nombreLista, nombre as 'L*Nombre'", 'publicado desc, posicion asc, id asc'));
        }
        foreach ($reg as $k => $r) {
            if (isset($r['fecha']))
                $r['fecha'] = getFechaLegible($r['fecha']);
            if (isset($r['desde']))
                $r['desdeLegible'] = getFechaLegible($r['desde']);
            if (isset($r['hasta']))
                $r['hastaLegible'] = getFechaLegible($r['hasta']);
            if (isset($r['nacimiento']))
                $r['nacimiento'] = getFechaLegible($r['nacimiento']);
            if (isset($r['imgs'])) {
                $r['imgs'] = json_decode($r['imgs'], true);
            }
            if (isset($r['foto']))
                $tieneImagen = 'foto';
            if (isset($r['imagen']))
                $tieneImagen = 'imagen';
            $r['indice'] = strval($k);
            if (!is_null($tieneImagen)) {
                if ($tieneImagen != 'imagen')
                    $r['imagen'] = $r[$tieneImagen];
                $r['ponerBloques'][] = array(
                    true,
                    'TieneImagenOrdenable'
                );
            }
            if (count($this->accionesAdicionales) > 0) {
                foreach ($this->accionesAdicionales as $accion) {
                    $paracc = explode('&&', $accion);
                    $r['ponerBloques'][] = array(
                        count($paracc) == 1 || $r[$paracc[1]] != '',
                        ucfirst($paracc[0])
                    );
                }
            }
            foreach ($this->campos as $c) {
                if (@$c['tipo'] == 'multiple') {
                    $hijos = $this->getHijos($c['cruzada'], $r['idpublico'], $this->tabla);
                    $r[$c['cruzada'] . '[]'] = $hijos;
                }
            }
            $ret[$r['idpublico']] = $r;
        }
        return $ret;
    }

    function buscarPadre()
    {
        if (!isset($this->campos['padre'])) {
            return false;
        }
        require_once BITDIX_DIR . 'particular/controladores/' . $this->campos['padre']['cruzada'] . '.php';
        $cruzada = $this->campos['padre']['cruzada'];
        $pad = new $cruzada($this->principal);
        $datos = $pad->getDatosFormulario($this->campos['padre']['valor']);
        $this->nombrePadre = $datos['nombre'];
    }

    function setLogData($redaccion = '')
    {
        if (!$this->sesHayUsuario('logins')) {
            $this->log = array(
                'redaccion' => $redaccion,
                'login_rol' => LOGIN_ACTUAL
            );
        }
        $this->log = array(
            'redaccion' => $redaccion,
            'login' => $this->sesGet('idpublico', 'logins'),
            'login_nombre' => $this->sesGet('nombre', 'logins'),
            'login_rol' => LOGIN_ACTUAL
        );
    }

    function setLogItem($id = 0)
    {
        if (!is_null($this->log) && is_array(@$this->log['redaccion'])) {
            $this->log['redaccion'] = $this->log['redaccion'][$id];
        }
    }

    function datatablearUnAjax()
    {
        $reg = $this->dbSelectQuery($this->sqlBuscar(@$this->post));
        $reg = parsearRegistrosDatatableUnAjax($reg);
        return array(
            'error' => 0,
            'resultados' => $reg
        );
    }

    function guardarEmail($datos)
    {
        $destinos = explode(',', @$datos['para'] . ',' . @$datos['cc'] . ',' . @$datos['bcc']);
        $insert = array();
        $destinos = array_unique($destinos);
        foreach ($destinos as $destino) {
            if (trim($destino) != '') {
                $datosEmail = array(
                    'asunto' => $datos['asunto'],
                    'mensaje' => $datos['mensaje'],
                    'mailname' => (!isset($datos['mailname']) ? MAILNAME : $datos['mailname']),
                    'adjuntos' => strval(@$datos['adjuntos']),
                    'reply-to' => strval(@$datos['reply-to'])
                );
                $insert[] = array(
                    'idpublico' => $this->getUnico($insert, 8, 'emails'),
                    'para' => $destino,
                    'datos' => base64_encode(json_encode($datosEmail))
                );
            }
        }
        if (count($insert) > 0) {
            $this->dbEjecutar($this->sqlInsertBulk('emails', $insert));
        }
        return true;
    }
}
