<?php

class subir
{

    use Sesion;
    use Consultas;
    use BaseDeDatos;
    public $principal;

    function __construct(Principal $principal)
    {
        $this->principal = $principal;
    }

    function imagen()
    {
        $this->validar();
        $up = new uploader();
        return array(
            'error' => 0,
            'subida' => $up->response['files'][0],
            'link' => Raiz . 'mini/640x480/' . $up->response['files'][0]['name']
        );
    }

    function adjunto()
    {
        $this->validar();
        $originales = 'archivos/originales/';
        if (! file_exists($originales)) {
            mkdir($originales, 0755, true);
        }
        $this->conectar();
        $up = new uploader();
        $subida = $up->response['files'][0];
        // $this->dbEjecutar($this->sqlInsert('adjuntos', array(
        // 'nombre' => $subida['name'],
        // 'original' => $subida['original'],
        // 'tamanio' => $subida['size'],
        // 'extension' => $subida['extension']
        // )));
        $tipo = getimagesize('archivos/originales/' . $subida['name']) ? 'imagen' : 'adjunto';
        $link = $tipo == 'imagen' ? Raiz . 'mini/w640/' . $subida['name'] : Raiz . 'archivos/originales/' . $subida['name'];
        return array(
            'error' => 0,
            'subida' => $subida,
            'tipo' => $tipo,
            'link' => $link
            // 'aid' => $this->dbUltimoInsertId()
        );
    }

    function remoto()
    {
        $_FILES = $_POST;
        return $this->adjunto();
    }

    function validar()
    {
        if (!$this->sesHayUsuario()) {
            tirarError(21312, 'Usuario no autenticado');
        }
    }
}

class uploader
{

    public $response = array();

    function __construct()
    {
        global $_REQUEST, $_SERVER, $_FILES;
        /**
         * upload.php
         *
         * Copyright 2009, Moxiecode Systems AB
         * Released under GPL License.
         *
         * License: http://www.plupload.com/license
         * Contributing: http://www.plupload.com/contributing
         */
        // HTTP headers for no cache etc
        header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
        header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
        header("Cache-Control: no-store, no-cache, must-revalidate");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header("Pragma: no-cache");

        // Settings
        // $targetDir = ini_get("upload_tmp_dir") . DIRECTORY_SEPARATOR . "plupload";
        $targetDir = 'archivos/originales';
        if (! file_exists($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        // $cleanupTargetDir = false; // Remove old files
        // $maxFileAge = 60 * 60; // Temp file age in seconds

        // 5 minutes execution time
        @set_time_limit(5 * 60);

        // Uncomment this one to fake upload time
        // usleep(5000);

        // Get parameters
        $chunk = isset($_REQUEST["chunk"]) ? $_REQUEST["chunk"] : 0;
        $chunks = isset($_REQUEST["chunks"]) ? $_REQUEST["chunks"] : 0;
        $fileName = isset($_REQUEST["name"]) ? $_REQUEST["name"] : $_FILES['files']['name'][0];
        $extension = strtolower(pathinfo($_FILES['files']['name'][0], PATHINFO_EXTENSION));
        $fileName = aURL($fileName);
        $count = 0;
        do {
            $nuevo = random(12) . '.' . $extension;
            $nuevoCompleto = $targetDir . DIRECTORY_SEPARATOR . $nuevo;
        } while (file_exists($nuevoCompleto)); // && md5_file($nuevoCompleto) != md5_file($_FILES['files']['tmp_name'][0]));
                                               // Create target dir
        if (! file_exists($targetDir)) {
            @mkdir($targetDir);
        }

        // Look for the content type header
        if (isset($_SERVER["HTTP_CONTENT_TYPE"]))
            $contentType = $_SERVER["HTTP_CONTENT_TYPE"];

        if (isset($_SERVER["CONTENT_TYPE"]))
            $contentType = $_SERVER["CONTENT_TYPE"];
        // Handle non multipart uploads older WebKit versions didn't support multipart in HTML5
        $tempFile = $_FILES['files']['tmp_name'][0];
        if (strpos($contentType, "multipart") !== false) {
            if (isset($tempFile) && is_uploaded_file($tempFile)) {
                $mime = mime_content_type($tempFile);
                if (strpos($mime, 'pdf') === false && strpos($mime, 'image') === false) {
                    tirarError(2314, 'Archivo no permitido');
                }
                // Open temp file
                $out = fopen($nuevoCompleto, $chunk == 0 ? "wb" : "ab");
                if ($out) {
                    // Read binary input stream and append it to temp file
                    $in = fopen($tempFile, "rb");

                    if ($in) {
                        while ($buff = fread($in, 4096))
                            fwrite($out, $buff);
                    } else
                        die('{"jsonrpc" : "2.0", "error" : {"code": 1010, "message": "Failed to open input stream."}, "id" : "id"}');
                    fclose($in);
                    fclose($out);
                    @unlink($tempFile);
                } else
                    die('{"jsonrpc" : "2.0", "error" : {"code": 1020, "message": "Failed to open output stream."}, "id" : "id"}');
            } else
                die('{"jsonrpc" : "2.0", "error" : {"code": 1030, "message": "Failed to move uploaded file."}, "id" : "id"}');
        } else {
            // Open temp file
            $out = fopen($nuevoCompleto, $chunk == 0 ? "wb" : "ab");
            if ($out) {
                // Read binary input stream and append it to temp file
                $in = fopen("php://input", "rb");

                if ($in) {
                    while ($buff = fread($in, 4096))
                        fwrite($out, $buff);
                } else
                    die('{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Failed to open input stream."}, "id" : "id"}');

                fclose($in);
                fclose($out);
            } else
                die('{"jsonrpc" : "2.0", "error" : {"code": 102, "message": "Failed to open output stream."}, "id" : "id"}');
        }
        // Return JSON-RPC response
        chmod($nuevoCompleto, 0755);
        $ret = array(
            'files' => array(
                array(
                    'name' => $nuevo,
                    'size' => $_FILES['files']['size'][0],
                    'original' => $_FILES['files']['name'][0],
                    'extension' => pathinfo($_FILES['files']['name'][0], PATHINFO_EXTENSION)
                )
            )
        );
        $this->response = $ret;
    }
}
