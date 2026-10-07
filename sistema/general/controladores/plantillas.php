<?php

trait Plantillas
{

    public $contenido = '{contenido}';

    private $directorio = './';

    public function plnIniciar($directorio = './')
    {
        $this->directorio = BITDIX_DIR . $directorio;
    }

    public function plnIncluirDerivado($archivo = '', $variable = '', $nivel = '')
    {
        $contenido = @file_get_contents($this->directorio . $archivo . '.pln');
        $contenido = str_replace('}}', $nivel . '}}', $contenido);
        $this->contenido = str_replace('{' . $variable . '}', $contenido, $this->contenido);
    }

    public function plnIncluir($archivo = '', $variable = '', $datos = null, $agregar = false)
    {
        if (!file_exists($this->directorio . $archivo . '.pln')) {
            if (DEBUGEAR) {
                tirarError(4324, 'No se encuentra el archivo: ' . $this->directorio . $archivo . '.pln');
            } else {
                return false;
            }
        }
        $contenido = @file_get_contents($this->directorio . $archivo . '.pln');
        if (is_array($datos)) {
            foreach ($datos as $k => $d) {
                if (!is_array($d))
                    $contenido = str_replace('{' . $k . '}', $d, $contenido);
                else if (isset($d['ponerBloques'])) {
                    foreach ($d['ponerBloques'] as $bloqueInterno) {
                        $contenido = $this->plnPonerBloque($bloqueInterno[0], $bloqueInterno[1], $contenido);
                    }
                } else if ($k == 'ponerBloques') {
                    foreach ($d as $bloqueInterno) {
                        $contenido = $this->plnPonerBloque($bloqueInterno[0], $bloqueInterno[1], $contenido);
                    }
                }
            }
        }
        $this->contenido = str_replace('{' . $variable . '}', $contenido . ($agregar ? '{' . $variable . '}' : ''), $this->contenido);
        return true;
    }

    public function plnPoner($dato = '', $variable = '')
    {
        if (is_array($dato)) {
            $this->plnPonerArray($dato);
        } else {
            $this->contenido = str_replace('{' . $variable . '}', $dato ?? '', $this->contenido);
        }
    }

    public function plnPonerArray($arr = array())
    {
        if (!is_array($arr))
            return;
        foreach ($arr as $k => $v) {
            $this->plnPoner($v, $k);
        }
    }

    public function plnPonerBloque($datos = array(), $bloque = '', $contenido = null)
    {
        $bloqPartes = explode(',', $bloque);
        if (count($bloqPartes) > 1) {
            foreach ($bloqPartes as $bloqPar) {
                //                 echo $bloqPar.PHP_EOL;
                $this->plnPonerBloque($datos, $bloqPar, $contenido);
            }
            return $contenido;
        } else {
            //             echo $bloque.PHP_EOL;
        }
        $conservarContenido = false;
        if (is_null($contenido)) {
            $contenido = $this->contenido;
            $conservarContenido = true;
        }
        // if ($bloque == 'SubMenu')
        // v($contenido);
        $piezas = explode('{{/bloque' . $bloque . '}}', $contenido);
        if (count($piezas) < 3) {
            if ($conservarContenido) {
                $this->contenido = $contenido;
            }
            return $contenido;
        }
        $bloquet = $piezas[1];
        $piezas[1] = '';
        if ($datos === true) {
            $datos = array(
                array()
            );
        }
        if (is_array($datos)) {
            foreach ($datos as $d) {
                $esteBloque = $bloquet;
                if (isset($d['ponerBloques'])) {
                    foreach ($d['ponerBloques'] as $bloqueInterno) {
                        $esteBloque = $this->plnPonerBloque($bloqueInterno[0], $bloqueInterno[1], $esteBloque);
                    }
                    unset($d['ponerBloques']);
                }
                if (is_array($d))
                    foreach ($d as $k => $v) {
                        switch ($k) {
                            default:
                                if (is_string($v))
                                    $esteBloque = str_replace('{' . $k . '}', $v, $esteBloque);
                                break;
                        }
                    }
                $piezas[1] .= $esteBloque;
            }
        }
        $contenido = implode('', $piezas);
        if ($conservarContenido) {
            $this->contenido = $contenido;
        }
        return $contenido;
    }

    public function plnMostrar($limpiar = true, $comprimir = true)
    {
        if ($limpiar) {
            $this->plnLimpiar();
        }
        if ($comprimir) {
            $this->contenido = $this->plnComprimir($this->contenido);
        }
        echo $this->contenido;
    }

    public function plnLimpiar($cntn = null)
    {
        if (is_null($cntn)) {
            $ctn = $this->contenido;
        } else {
            $ctn = $cntn;
        }
        $ctn = $this->plnLimpiarBloques($ctn);
        $pregs = array(
            '/{BEGIN\s\w+}/',
            '/{\w+}/',
            '/{{\/\b\w+}}/',
            '/{END\s\w+}/',
            '/{BEGIN\s\w+\sEND}/'
        );
        foreach ($pregs as $p) {
            preg_match_all($p, $ctn, $out, PREG_SET_ORDER);
            foreach ($out as $o) {
                if (strpos($o[0], '{txt') === 0) {
                    $rep = str_replace(array('{txt', '}'), '', $o[0]);
                    $pieces = preg_split('/(?=[A-Z])/', $rep);
                    $pieces2 = array();
                    foreach ($pieces as $kp => $vp) {
                        if (trim($vp) != '') {
                            $pieces2[] = trim($vp);
                        }
                    }
                    $ctn = str_replace($o[0], implode(' ', $pieces2), $ctn);
                } else {
                    $ctn = str_replace($o[0], '', $ctn);
                }
            }
        }
        if (is_null($cntn))
            $this->contenido = $ctn;
        else
            return $ctn;
    }

    function plnComprimir($ctn)
    {
        return $ctn;
        $ctn = preg_replace('/\s+/S', " ", $ctn);
        if (DEBUGEAR && $ctn != '') {
            $dom = @DOMDocument::loadHTML($ctn);
            $dom->formatOutput = true;
            $ctn = $dom->saveHTML();
        }
        return $ctn;
    }

    function plnLimpiarBloques($ctn)
    {
        do {
            $piezas = explode('{{/bloque', $ctn);
            $bloques = array();
            foreach ($piezas as $k => $p) {
                if ($k == 0)
                    continue;
                $piezasInternas = explode('}}', $p);
                if (count($piezasInternas) == 2) {
                    foreach ($piezasInternas as $ki => $pi) {
                        if (!in_array($piezasInternas[0], $bloques))
                            $bloques[] = $piezasInternas[0];
                    }
                }
            }
            foreach ($bloques as $b) {
                $piezas = explode("{{/bloque$b}}", $ctn, 3);
                unset($piezas[1]);
                $ctn = implode('', $piezas);
            }
        } while (count($bloques) > 0);
        return $ctn;
    }
}

class unaPlantilla
{
    use Plantillas;
}
