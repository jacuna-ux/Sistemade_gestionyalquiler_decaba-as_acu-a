<?php

// Consulta de comprobantes de pago.
// La encargada ve todos; un cliente ve solamente los de sus reservas.

// Funciones comunes; hay que haber iniciado sesión y usar GET
include __DIR__ . '/comun.php';
$usuarioActual = exigir_login();
if (metodo() !== 'GET') metodo_no_permitido();

// Si no es la encargada, se filtra por las reservas del usuario logueado
$soloMios = '';
if (!es_encargada($usuarioActual)) {
    $soloMios = ' AND r.id_usuario = ' . (int)$usuarioActual['id_usuario'];
}

// Consulta base: une comprobante, pago, reserva, usuario y cabaña
$sql = 'SELECT cp.id_comprobante, cp.ruta_archivo_digital, cp.fecha_carga,
               p.id_pago, p.monto, p.fecha_hora_pago, p.metodo_pago,
               r.id_reserva, r.fecha_ingreso, r.fecha_egreso,
               u.nombre AS cliente_nombre, u.apellido AS cliente_apellido, u.dni AS cliente_dni,
               c.nombre_identificador AS cabana
        FROM comprobante cp
        JOIN pago p ON p.id_pago = cp.id_pago
        JOIN reserva r ON r.id_reserva = p.id_reserva
        JOIN usuario u ON u.id_usuario = r.id_usuario
        JOIN cabana c ON c.id_cabana = r.id_cabana';

// Un comprobante por id
if ($id = id_param()) {
    $x = una_fila($sql . ' WHERE cp.id_comprobante = ' . $id . $soloMios);
    $x ? responder($x) : fallar('El comprobante no existe.', 404);
}
// Comprobante de un pago determinado
if (!empty($_GET['id_pago'])) {
    $idPago = entero_positivo($_GET['id_pago']);
    if ($idPago === null) {
        fallar('El filtro id_pago debe ser un número entero.');
    }
    responder(todas($sql . ' WHERE cp.id_pago = ' . $idPago . $soloMios));
}
// Lista completa de comprobantes
responder(todas($sql . ' WHERE 1 = 1' . $soloMios . ' ORDER BY cp.id_comprobante'));
