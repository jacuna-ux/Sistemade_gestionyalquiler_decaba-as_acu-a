<?php

// Configuración general del sistema.
// Acá se guardan los datos para conectarse a MySQL y los números de los roles.

// Datos de conexión a la base de datos (XAMPP: usuario root sin clave)
const DB_HOST = 'localhost';
const DB_USUARIO = 'root';
const DB_CLAVE = '';
const DB_NOMBRE = 'bd_proyecto_acuña';
const DB_PUERTO = 3306;

// Números de rol que coinciden con la tabla rol (1 = Encargada, 2 = Cliente)
const ROL_ENCARGADA = 1;
const ROL_CLIENTE = 2;
