<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';

class blog
{
    use Objetos {
        guardar as objGuardar;
        traerEdicion as objTraerEdicion;
    }

    public $datosListado = array(
        'claseSingular' => 'artículo de blog',
        'clasePlural' => 'artículos de blog',
        'claseUrl' => 'blog',
        'claseNombre' => 'blog',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'blog';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        // $this->sqlRegistrosListadosCustom = 'sqlblog';
        $this->datatablaUnAjaxConfig = array(
            'columns' => array(
                array(
                    'title' => 'Título',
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
        $this->inciar($principal);
        $this->puedeAgregar = array(
            1,
            50
        );
        $this->agregable = true;
        $this->campos = array(
            array(
                'tipo' => 'texto',
                'nombre' => 'nombre',
                'mostrar' => 'Título',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'copete',
                'mostrar' => 'Copete',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'textoEnriquecido',
                'nombre' => 'cuerpo',
                'mostrar' => 'Cuerpo',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'checkjson',
                'nombre' => 'idiomas',
                'mostrar' => 'Idiomas',
                'aplicaciones' => 'json',
                'opciones' => array(
                    'es' => 'Español',
                    'en' => 'Inglés',
                    'pt' => 'Portugués',
                    'zh' => 'Chino'
                )
            ),
            array(
                'tipo' => 'fecha',
                'nombre' => 'fecha',
                'mostrar' => 'Fecha',
                'requerimiento' => 'texto,fechaValida',
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'imagen',
                'mostrar' => 'Imagen',
                'hint' => '848px de ancho, en 16x9',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'publicado',
                'mostrar' => '¿Visible?',
                'opciones' => BITDIX_BINARIOS,
                'requerimiento' => 'texto',
                'default' => 0
            ),
        );
    }

    function guardar()
    {
        $this->post['url'] = str_replace(['--'], '-', aURL($this->post['nombre']));
        $this->post['url'] = trim($this->post['url'], '-');
        $this->post['url'] = str_replace(['--'], '-', aURL($this->post['url']));
        $this->post['url'] = str_replace(['--'], '-', aURL($this->post['url']));
        $this->post['url'] = str_replace(['--'], '-', aURL($this->post['url']));
        $url = $this->post['url'];
        $i = 0;
        $idp = $this->post['idpublico'] ?? '';
        do {
            $reg = $this->dbSelectQuery($this->sqlSelect('', [
                'url' => $url,
            ]));
            $this->post['url'] = $url;
            $i++;
            $url = $this->post['url'] . '-' . $i;
        } while (count($reg) > 0 && $reg[0]['idpublico'] != $idp);
        $this->post['idiomas'] = json_encode($this->post['idiomas']);
        return $this->objGuardar();
    }

    function traerEdicion($idp = null)
    {
        $ret = $this->objTraerEdicion($idp);
        $ret['datos']['idiomas'] = json_decode($ret['datos']['idiomas'], true);
        return $ret;
    }

    function lista($inicio = null)
    {
        $idiomas = array(
            'arg' => 'es',
            'esp' => 'es',
            'por' => 'pt',
            'chi' => 'zh',
            'ing' => 'en',
            'fra' => 'fr',
            'ar' => 'es',
            'es' => 'es',
            'pt' => 'pt',
            'zh' => 'zh',
            'en' => 'en',
            'fr' => 'fr'
        );
        $idioma = '"' . $idiomas[IDIOMA] . '"';
        $cantidad = (DEBUGEAR ? 2 : 6);
        $limite = ' limit ' . ($inicio ?? 0) * $cantidad . ', ' . ($cantidad + 1);
        $idiomasQ = " and publicado=1 and idiomas like '%$idioma%' ";
        if (PANEL_ADMIN) {
            $limite = '';
            $idiomasQ = '';
        }
        $ok = $this->dbSelectQuery("SELECT *
            FROM tg_blog
            WHERE  activo=1 $idiomasQ
            order by fecha desc $limite");
        if (PANEL_ADMIN) {
            return array('error' => 0, 'data' => $ok);
        }
        foreach ($ok as $k => $o) {
            $ok[$k]['link'] = RaizPanel . 'blog/post/' . $o['url'];
            $ok[$k]['imagenLink'] = Raiz . 'imagenes/' . $o['imagen'] . '.webp?tipo=miniPost';
        }
        return array('error' => 0, 'data' => array_slice($ok, 0, $cantidad), 'hayMas' => (count($ok) > $cantidad));
    }

    function despuesDeTodo()
    {
        $sm = new sitemap($this->principal);
        $sm->actualizar();
    }

    function detalle()
    {
        $url = md5($this->getIdPublicoResto());
        $ok = $this->dbSelectQuery("SELECT *
            FROM tg_blog
            WHERE md5(url)='$url' and activo=1 and publicado=1 limit 1");
        if (DEBUGEAR || PANEL_ADMIN) {
            $ok = $this->dbSelectQuery("SELECT *
                FROM tg_blog
                WHERE md5(url)='$url' limit 1");
        }
        return array('error' => 0, 'data' => $ok);
    }

    function mas()
    {
        $inicio = intval($this->getIdPublicoResto());
        $return = $this->lista($inicio);
        $ret = array(
            'error' => 0,
            'data' => [
                'notas' => $return['data'],
                'verMas' => $return['hayMas'] ? RaizApi . 'blog/mas/' . ($inicio + 1) : null
            ]
        );
        return $ret;
    }
}
