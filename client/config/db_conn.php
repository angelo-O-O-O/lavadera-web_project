<?php
declare(strict_types=1);
function client_db(): mysqli {
    static $db=null; if($db instanceof mysqli)return $db;
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $db=new mysqli(getenv('LAVADERA_DB_HOST')?:'127.0.0.1',getenv('LAVADERA_DB_USER')?:'root',getenv('LAVADERA_DB_PASSWORD')?:'',getenv('LAVADERA_DB_NAME')?:'lavadera_db',(int)(getenv('LAVADERA_DB_PORT')?:3306));
    $db->set_charset('utf8mb4'); return $db;
}
