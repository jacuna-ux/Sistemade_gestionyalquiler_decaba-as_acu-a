<?php

// Conexión a MySQL con mysqli.
// Los demás archivos la incluyen y usan la variable $conexion.
// Cargamos los datos de configuración
include __DIR__ . '/config.php';

// Apagamos los avisos automáticos para manejar los errores nosotros
mysqli_report(MYSQLI_REPORT_OFF);

// Preparamos la conexión; con la opción, los números llegan como números y no como texto
$conexion = mysqli_init();
mysqli_options($conexion, MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);
// Usamos utf8mb4 también al conectar, para que el nombre de la base con ñ se entienda bien
mysqli_options($conexion, MYSQLI_SET_CHARSET_NAME, 'utf8mb4');

// Nos conectamos; si falla, devolvemos el error en formato JSON y cortamos
if (!mysqli_real_connect($conexion, DB_HOST, DB_USUARIO, DB_CLAVE, DB_NOMBRE, DB_PUERTO)) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    die(json_encode(['error' => 'No se pudo conectar a la base de datos: ' . mysqli_connect_error()]));
}
// Usamos utf8mb4 para que se guarden bien las tildes y la ñ
mysqli_set_charset($conexion, 'utf8mb4');
