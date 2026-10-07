<?php

class backup
{

    function backup()
    {
        list ($aniomes, $carpeta) = explode('/', str_replace('/var/www/', '', $_SERVER['DOCUMENT_ROOT']));
        $base = DBNAME;
        $time = date('Ymd');
        shell_exec("/var/www/bashes/backup.sh $aniomes $carpeta $base $time");
        return array(
            'error' => 0,
            'mensaje' => 'Listo!'
        );
    }
}