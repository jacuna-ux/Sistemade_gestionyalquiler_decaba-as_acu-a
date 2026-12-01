<?php

// Funciones comunes que usan todos los archivos de la API.
// Incluye: respuestas JSON, validaciones, consultas a la base, transacciones, control de login y alta de clientes.

// Todas las respuestas son JSON, con zona horaria de Argentina y sesión iniciada
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Argentina/Buenos_Aires');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
// Conexión a la base de datos
include __DIR__ . '/conexion.php';

// Indica si hay una transacción abierta (para deshacerla si algo falla)
$en_transaccion = false;

// Devuelve los datos en JSON con un código HTTP y termina el programa
function responder($datos, $codigo = 200)
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Devuelve un error; si había una transacción abierta, la deshace con rollback
function fallar($mensaje, $codigo = 400)
{
    global $conexion, $en_transaccion;
    if ($en_transaccion) {
        mysqli_rollback($conexion);
        $en_transaccion = false;
    }
    responder(['error' => $mensaje], $codigo);
}

// Lee el JSON que manda el frontend en el cuerpo de la petición
function entrada()
{
    $datos = json_decode(file_get_contents('php://input'), true);
    return is_array($datos) ? $datos : [];
}

// Devuelve el verbo HTTP usado (GET, POST, PUT o DELETE)
function metodo()
{
    return $_SERVER['REQUEST_METHOD'];
}

// Error 405 cuando el verbo no está permitido
function metodo_no_permitido()
{
    fallar('Método no permitido.', 405);
}

// Verifica que los campos obligatorios estén completos
function exigir_campos($datos, $campos)
{
    foreach ($campos as $c) {
        if (!isset($datos[$c]) || trim((string)$datos[$c]) === '') {
            fallar("Falta completar el campo $c.");
        }
    }
}

// Comprueba que el texto sea una fecha válida con formato AAAA-MM-DD
function es_fecha($texto)
{
    $f = DateTime::createFromFormat('Y-m-d', (string)$texto);
    return $f && $f->format('Y-m-d') === $texto;
}

// Devuelve la fecha de hoy
function hoy()
{
    return date('Y-m-d');
}

// Suma un día a una fecha
function mas_un_dia($fecha)
{
    return date('Y-m-d', strtotime($fecha . ' +1 day'));
}

// Calcula la cantidad de noches entre dos fechas
function noches($ingreso, $egreso)
{
    return (int)round((strtotime($egreso) - strtotime($ingreso)) / 86400);
}

// Convierte una fecha a formato día/mes/año
function fecha_ar($f)
{
    return date('d/m/Y', strtotime($f));
}

// Da formato de pesos a un número (ej: $ 38.000)
function pesos($n)
{
    return '$ ' . number_format((int)$n, 0, ',', '.');
}

// Devuelve el número si es entero mayor a 0; si no, null
function entero_positivo($valor)
{
    $n = filter_var($valor, FILTER_VALIDATE_INT);
    return ($n === false || $n < 1) ? null : $n;
}

// Lee el id que llega por la URL (?id=...)
function id_param()
{
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    return $id === false ? null : $id;
}

// Prepara un texto para ponerlo en una consulta SQL, con mysqli_real_escape_string
function texto($valor)
{
    global $conexion;
    if ($valor === null || trim((string)$valor) === '') {
        return 'NULL';
    }
    return "'" . mysqli_real_escape_string($conexion, trim((string)$valor)) . "'";
}

// Ejecuta una consulta SQL; si da error, responde error 500
function consulta($sql)
{
    global $conexion;
    $r = mysqli_query($conexion, $sql);
    if ($r === false) {
        error_log('SQL: ' . mysqli_error($conexion) . ' -> ' . $sql);
        fallar('Error interno del servidor.', 500);
    }
    return $r;
}

// Ejecuta una consulta SQL sin cortar si falla (para revisar el error después)
function intentar($sql)
{
    global $conexion;
    return mysqli_query($conexion, $sql);
}

// Devuelve la primera fila del resultado, o null si no hay
function una_fila($sql)
{
    $fila = mysqli_fetch_assoc(consulta($sql));
    return $fila ?: null;
}

// Devuelve todas las filas del resultado en una lista
function todas($sql)
{
    $filas = [];
    $resultado = consulta($sql);
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $filas[] = $fila;
    }
    return $filas;
}

// Devuelve un solo valor (la primera columna de la primera fila)
function un_valor($sql)
{
    $fila = mysqli_fetch_row(consulta($sql));
    return $fila ? $fila[0] : null;
}

// Devuelve el id que generó el último INSERT
function id_nuevo()
{
    global $conexion;
    return (int)mysqli_insert_id($conexion);
}

// Devuelve cuántas filas cambió el último UPDATE o DELETE
function filas_afectadas()
{
    global $conexion;
    return (int)mysqli_affected_rows($conexion);
}

// Empieza una transacción (los cambios se confirman todos juntos o ninguno)
function empezar_transaccion()
{
    global $conexion, $en_transaccion;
    mysqli_begin_transaction($conexion);
    $en_transaccion = true;
}

// Confirma la transacción con commit
function terminar_transaccion()
{
    global $conexion, $en_transaccion;
    mysqli_commit($conexion);
    $en_transaccion = false;
}

// Traduce el error de MySQL: 1062 es dato duplicado (UNIQUE), el resto es error interno
function fallar_por_error($mensajes = [])
{
    global $conexion;
    $codigo = mysqli_errno($conexion);
    $detalle = mysqli_error($conexion);
    if ($codigo == 1062) {
        $clave = preg_match("/for key '([^']+)'/", $detalle, $m) ? $m[1] : '';
        foreach ($mensajes as $texto => $mensaje) {
            if (stripos($clave, $texto) !== false) {
                fallar($mensaje, 409);
            }
        }
        fallar('Ya existe un registro con esos datos.', 409);
    }
    error_log('SQL: ' . $detalle);
    fallar('Error interno del servidor.', 500);
}

// Dice si el error fue de clave foránea (1451 o 1452)
function es_error_clave_foranea()
{
    global $conexion;
    return in_array(mysqli_errno($conexion), [1451, 1452]);
}

// Corta con error 401 si no hay una sesión iniciada
function exigir_login()
{
    if (empty($_SESSION['usuario'])) {
        fallar('Tenés que iniciar sesión.', 401);
    }
    return $_SESSION['usuario'];
}

// Dice si el usuario tiene el rol de encargada
function es_encargada($u = null)
{
    $u = $u ?: ($_SESSION['usuario'] ?? null);
    return $u && (int)$u['id_rol'] === ROL_ENCARGADA;
}

// Corta con error 403 si el usuario no es la encargada
function exigir_encargada()
{
    $u = exigir_login();
    if (!es_encargada($u)) {
        fallar('Solo la encargada puede hacer esto.', 403);
    }
    return $u;
}

// Valida nombre, apellido, DNI, email y contraseña de un cliente
function validar_cliente($d)
{
    exigir_campos($d, ['nombre', 'apellido', 'dni']);
    if (!preg_match('/^\d{7,9}$/', (string)$d['dni'])) {
        fallar('El DNI debe tener entre 7 y 9 números, sin puntos.');
    }
    if (!empty($d['email']) && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        fallar('El email no es válido.');
    }
    if (isset($d['contrasena']) && $d['contrasena'] !== '' && strlen($d['contrasena']) < 6) {
        fallar('La contraseña debe tener al menos 6 caracteres.');
    }
}

// Mensajes para cuando el nombre de usuario o el DNI ya existen
const MENSAJES_DUPLICADO_USUARIO = [
    'nombre_usuario' => 'Ese nombre de usuario ya está en uso.',
    'dni' => 'Ya existe una persona registrada con ese DNI.',
];

// Genera una contraseña al azar de 10 caracteres
function generar_clave()
{
    $letras = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $clave = '';
    for ($i = 0; $i < 10; $i++) {
        $clave .= $letras[random_int(0, strlen($letras) - 1)];
    }
    return $clave;
}

// Registra un cliente nuevo (rol Cliente) guardando la contraseña con password_hash
function crear_cliente($d)
{
    validar_cliente($d);
    $nombreUsuario = trim($d['nombre_usuario'] ?? '') !== '' ? trim($d['nombre_usuario']) : $d['dni'];
    $generada = empty($d['contrasena']);
    $clave = $generada ? generar_clave() : $d['contrasena'];
    $hash = password_hash($clave, PASSWORD_DEFAULT);

    $sql = 'INSERT INTO usuario (nombre, apellido, dni, telefono, email, nombre_usuario, contrasena, id_rol) VALUES ('
        . texto($d['nombre']) . ', ' . texto($d['apellido']) . ', ' . texto($d['dni']) . ', '
        . texto($d['telefono'] ?? null) . ', ' . texto($d['email'] ?? null) . ', '
        . texto($nombreUsuario) . ', ' . texto($hash) . ', ' . ROL_CLIENTE . ')';
    if (!intentar($sql)) {

        $mensajes = trim($d['nombre_usuario'] ?? '') === ''
            ? ['nombre_usuario' => MENSAJES_DUPLICADO_USUARIO['dni'], 'dni' => MENSAJES_DUPLICADO_USUARIO['dni']]
            : MENSAJES_DUPLICADO_USUARIO;
        fallar_por_error($mensajes);
    }
    return ['id_cliente' => id_nuevo(), 'nombre_usuario' => $nombreUsuario,
            'contrasena_generada' => $generada ? $clave : null];
}

// Cambia la contraseña de un cliente (la guarda con password_hash)
function cambiar_clave($id, $nueva = null)
{
    $generada = $nueva === null || $nueva === '';
    $clave = $generada ? generar_clave() : $nueva;
    consulta('UPDATE usuario SET contrasena = ' . texto(password_hash($clave, PASSWORD_DEFAULT)) .
             ' WHERE id_usuario = ' . (int)$id . ' AND id_rol = ' . ROL_CLIENTE);
    return $generada ? $clave : null;
}
