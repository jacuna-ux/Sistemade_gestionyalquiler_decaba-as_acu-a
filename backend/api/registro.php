<?php

// Registro de un cliente nuevo desde la pantalla de login.
// Crea el usuario con rol Cliente y le inicia la sesión.

// Funciones comunes
include __DIR__ . '/comun.php';
if (metodo() !== 'POST') metodo_no_permitido();

// Datos que manda el formulario; usuario y contraseña son obligatorios
$d = entrada();
exigir_campos($d, ['nombre_usuario', 'contrasena']);
$nuevo = crear_cliente($d);
// Leemos el usuario recién creado (sin la contraseña) para guardarlo en la sesión
$u = una_fila('SELECT u.id_usuario, u.nombre, u.apellido, u.nombre_usuario, u.id_rol, r.nombre_rol
               FROM usuario u JOIN rol r ON r.id_rol = u.id_rol WHERE u.id_usuario = ' . $nuevo['id_cliente']);
// Iniciamos sesión con el usuario nuevo y respondemos 201 (creado)
session_regenerate_id(true);
$_SESSION['usuario'] = $u;
responder($u, 201);
