<?php
require_once BITDIX_DIR . 'general/controladores/consultasBase.php';

trait Consultas
{

    use ConsultasBase;

    function sqlPrensa() {}

    function sqlTarifasAdmin()
    {
        $sql = "select t.*, t.publicado as 'B*publicado', 
            ifnull(tn.esp,'') as traduccion_nombre_esp,
            ifnull(tp.esp,'') as traduccion_precio_esp
            from tg_tarifas t 
            left outer join tg_traducciones tn on tn.id=t.traduccion_nombre
            left outer join tg_traducciones tp on tp.id=t.traduccion_precio
            where t.activo=1
            group by t.id";
        return $sql;
    }

    function sqlTarifasFront()
    {
        $sql = "select * from tg_tarifas where publicado=1 and activo=1 order by posicion asc";
        return $sql;
    }
    function sqlNSSliderAdmin()
    {
        $sql = "select s.*, s.publicado as 'B*publicado' , i.nombre as imagen_etiqueta
            from tg_nsslider s
            left outer join tg_imagenes_variables i on i.id=s.imagen_variable
            where s.activo=1";
        return $sql;
    }

    function sqlNSSliderFront()
    {
        $sql = "select * from tg_nsslider where publicado=1 and activo=1 order by posicion asc";
        return $sql;
    }

    function sqlPopups()
    {
        $sql = "select *
            from " . DBPREF . "popup where activo=1 order by id asc";
        return $sql;
    }

    function sqlTarifasHero()
    {
        $sql = "select *
            from " . DBPREF . "tarifasHero where activo=1 order by id asc";
        return $sql;
    }
}
