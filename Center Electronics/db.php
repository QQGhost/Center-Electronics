<?php
$host = 'localhost';
$user = 'root';
$pass = ''; 
$db   = 'sistema_computo';

//Conexion SQL
$con = new mysqli($host, $user, $pass, $db);
// Verificar error
if ($con->connect_error) {
    die("Error de conexión: " . $con->connect_error);
}
$con->set_charset("utf8");
?>