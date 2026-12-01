<?php

// Pagos de las reservas.
// GET: lista de pagos con filtros. POST: la encargada registra un pago y se genera su comprobante.

// Funciones comunes; hay que haber iniciado sesión
include __DIR__ . '/comun.php';
$usuarioActual = exigir_login();

// Métodos de pago permitidos
const METODOS = ['Efectivo', 'Transferencia', 'Tarjeta'];

// Según el verbo HTTP hacemos una cosa u otra
switch (metodo()) {
    // Consultar pagos: se unen varias tablas con JOIN
    case 'GET':
        $sql = 'SELECT p.id_pago, p.monto, p.fecha_hora_pago, p.metodo_pago, p.id_reserva,
                       cp.id_comprobante, cp.ruta_archivo_digital,
                       r.id_usuario AS id_cliente, u.nombre AS cliente_nombre, u.apellido AS cliente_apellido,
                       c.nombre_identificador AS cabana
                FROM pago p
                JOIN reserva r ON r.id_reserva = p.id_reserva
                JOIN usuario u ON u.id_usuario = r.id_usuario
                JOIN cabana c ON c.id_cabana = r.id_cabana
                LEFT JOIN comprobante cp ON cp.id_pago = p.id_pago
                WHERE 1 = 1';
        // Un cliente solo ve los pagos de sus reservas
        if (!es_encargada($usuarioActual)) {
            $sql .= ' AND r.id_usuario = ' . (int)$usuarioActual['id_usuario'];
        }
        // Filtro por reserva
        if (!empty($_GET['id_reserva'])) {
            $n = entero_positivo($_GET['id_reserva']);
            if ($n === null) {
                fallar('El filtro id_reserva debe ser un número entero.');
            }
            $sql .= ' AND p.id_reserva = ' . $n;
        }
        // Filtros por fecha (se valida el formato)
        foreach (['desde', 'hasta'] as $f) {
            if (!empty($_GET[$f]) && !es_fecha($_GET[$f])) {
                fallar("La fecha \"$f\" debe tener el formato AAAA-MM-DD.");
            }
        }
        // Filtro desde
        if (!empty($_GET['desde'])) {
            $sql .= ' AND p.fecha_hora_pago >= ' . texto($_GET['desde']);
        }
        // Filtro hasta
        if (!empty($_GET['hasta'])) {
            $sql .= ' AND p.fecha_hora_pago <= ' . texto($_GET['hasta']);
        }
        // Filtro por método de pago
        if (!empty($_GET['metodo_pago'])) {
            if (!in_array($_GET['metodo_pago'], METODOS, true)) {
                fallar('El método de pago debe ser: ' . implode(', ', METODOS) . '.');
            }
            $sql .= ' AND p.metodo_pago = ' . texto($_GET['metodo_pago']);
        }
        // Devolvemos la lista ordenada por fecha
        responder(todas($sql . ' ORDER BY p.fecha_hora_pago, p.id_pago'));

    // Registrar un pago: solo la encargada y con los datos validados
    case 'POST':
        exigir_encargada();
        $d = entrada();
        exigir_campos($d, ['id_reserva', 'monto', 'metodo_pago']);
        // Validamos reserva, monto y método de pago
        $idReserva = entero_positivo($d['id_reserva']);
        $monto = entero_positivo($d['monto']);
        if (!$idReserva) {
            fallar('La reserva debe ser un número válido.');
        }
        if (!$monto) {
            fallar('El monto debe ser un número entero mayor a 0.');
        }
        if (!in_array($d['metodo_pago'], METODOS, true)) {
            fallar('El método de pago debe ser: ' . implode(', ', METODOS) . '.');
        }

        // Transacción: se bloquea la reserva con FOR UPDATE para que dos pagos no se pisen
        empezar_transaccion();
        $r = una_fila('SELECT estado, monto_total FROM reserva WHERE id_reserva = ' . $idReserva . ' FOR UPDATE');
        if (!$r) fallar('La reserva no existe.', 404);
        if ($r['estado'] === 'Cancelada') fallar('No se puede registrar un pago en una reserva cancelada.', 409);

        // Calculamos el saldo pendiente: total de la reserva menos lo ya pagado
        $total = (int)$r['monto_total'];

        $pagado = (int)un_valor('SELECT COALESCE(SUM(monto), 0) FROM pago WHERE id_reserva = ' . $idReserva);
        $saldo = $total - $pagado;
        // El pago no puede ser mayor al saldo
        if ($saldo <= 0) {
            fallar('La reserva ya está saldada.', 409);
        }
        if ($monto > $saldo) {
            fallar('El pago de ' . pesos($monto) . ' supera el saldo pendiente de ' . pesos($saldo) . '.', 409);
        }

        // Guardamos el pago
        consulta('INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES ('
            . $monto . ', ' . texto(date('Y-m-d')) . ', ' . texto($d['metodo_pago']) . ', ' . $idReserva . ')');
        $idPago = id_nuevo();

        // Se genera el comprobante del pago con su ruta de archivo
        $ruta = sprintf('comprobantes/%s/comprobante_%04d.pdf', date('Y/m'), $idPago);
        consulta('INSERT INTO comprobante (ruta_archivo_digital, fecha_carga, id_pago) VALUES ('
            . texto($ruta) . ', ' . texto(date('Y-m-d')) . ', ' . $idPago . ')');
        $idComprobante = id_nuevo();

        // El primer pago confirma la reserva (de Pendiente a Confirmada)
        $estado = $r['estado'];
        if ($estado === 'Pendiente') {
            consulta("UPDATE reserva SET estado = 'Confirmada' WHERE id_reserva = " . $idReserva);
            $estado = 'Confirmada';
        }
        // Confirmamos todos los cambios juntos
        terminar_transaccion();

        // Devolvemos el pago creado con el saldo que queda
        responder(['id_pago' => $idPago, 'id_comprobante' => $idComprobante, 'ruta_archivo_digital' => $ruta,
                   'total_reserva' => $total, 'total_pagado' => $pagado + $monto, 'saldo' => $saldo - $monto,
                   'estado_reserva' => $estado], 201);

    // Cualquier otro verbo no se permite
    default:
        metodo_no_permitido();
}
