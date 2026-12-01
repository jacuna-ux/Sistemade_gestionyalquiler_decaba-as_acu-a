<?php

// Inicio y cierre de sesión.
// POST: iniciar sesión. GET: ver el usuario logueado. DELETE: cerrar sesión.

// Funciones comunes
include __DIR__ . '/comun.php';

// Según el verbo HTTP hacemos una cosa u otra
switch (metodo()) {
    // Iniciar sesión: buscamos el usuario por nombre de usuario
    case 'POST':
        $d = entrada();
        exigir_campos($d, ['nombre_usuario', 'contrasena']);
        $u = una_fila('SELECT u.id_usuario, u.nombre, u.apellido, u.nombre_usuario, u.contrasena, u.id_rol, r.nombre_rol
                       FROM usuario u JOIN rol r ON r.id_rol = u.id_rol
                       WHERE u.nombre_usuario = ' . texto($d['nombre_usuario']));

        // Si el usuario no existe se compara contra un hash de relleno, así tarda lo mismo
        $hash = $u['contrasena'] ?? '$2y$10$1wzoS9RJBjFEcpXdH6Y3XuoPh2tI9HV5PqqRZOPEWvZCYml9Aivc6';
        if (!password_verify((string)$d['contrasena'], $hash) || !$u) {
            fallar('Usuario o contraseña incorrectos.', 401);
        }
        // Verificada la contraseña, sacamos el hash para no devolverlo
        unset($u['contrasena']);
        // Cambiamos el id de sesión por seguridad y guardamos al usuario en la sesión
        session_regenerate_id(true);
        $_SESSION['usuario'] = $u;
        responder($u);
    // Devuelve quién está logueado
    case 'GET':
        responder(exigir_login());
    // Cerrar sesión: vaciamos y destruimos la sesión
    case 'DELETE':
        $_SESSION = [];
        session_destroy();
        responder(['mensaje' => 'Sesión cerrada.']);
    // Cualquier otro verbo no se permite
    default:
        metodo_no_permitido();
}
