<?php

// Reportes de ocupación e ingresos por cabaña en un período. Solo para la encargada.

// Funciones comunes; hay que ser encargada y usar GET
include __DIR__ . '/comun.php';
exigir_encargada();
if (metodo() !== 'GET') metodo_no_permitido();

// Leemos y validamos el período pedido
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';
if (!es_fecha($desde) || !es_fecha($hasta)) {
    fallar('Indicá desde y hasta con el formato AAAA-MM-DD.');
}
if ($hasta < $desde) {
    fallar('La fecha "hasta" no puede ser anterior a "desde".');
}
// Cantidad de días del período
$dias = noches($desde, $hasta) + 1;
$finExclusivo = mas_un_dia($hasta);

// Todas las cabañas
$cabanas = todas('SELECT id_cabana, nombre_identificador FROM cabana ORDER BY id_cabana');

// Reservas Confirmadas o Finalizadas que caen dentro del período
$reservas = todas("SELECT id_cabana, fecha_ingreso, fecha_egreso FROM reserva
    WHERE estado IN ('Confirmada', 'Finalizada') AND fecha_ingreso < " . texto($finExclusivo) . ' AND fecha_egreso > ' . texto($desde));

// Ingresos: suma de pagos por cabaña (SUM con GROUP BY)
$pagos = todas('SELECT r.id_cabana, SUM(p.monto) AS total
    FROM pago p JOIN reserva r ON r.id_reserva = p.id_reserva
    WHERE p.fecha_hora_pago >= ' . texto($desde) . ' AND p.fecha_hora_pago <= ' . texto($hasta) . '
    GROUP BY r.id_cabana');
// Guardamos los ingresos por número de cabaña
$ingresos = [];
foreach ($pagos as $p) {
    $ingresos[$p['id_cabana']] = (int)$p['total'];
}

// Contamos las noches ocupadas por cabaña, recortando al período
$nochesPor = [];
foreach ($reservas as $r) {
    $ini = max($r['fecha_ingreso'], $desde);
    $fin = min($r['fecha_egreso'], $finExclusivo);
    $nochesPor[$r['id_cabana']] = ($nochesPor[$r['id_cabana']] ?? 0) + noches($ini, $fin);
}

// Armamos una fila por cabaña con noches, porcentaje de ocupación e ingresos
$filas = [];
$totNoches = 0;
$totIngresos = 0;
foreach ($cabanas as $c) {
    $n = $nochesPor[$c['id_cabana']] ?? 0;
    $i = $ingresos[$c['id_cabana']] ?? 0;
    $filas[] = ['id_cabana' => (int)$c['id_cabana'], 'cabana' => $c['nombre_identificador'],
                'noches_ocupadas' => $n, 'ocupacion_pct' => round($n * 100 / $dias, 1), 'ingresos' => $i];
    $totNoches += $n;
    $totIngresos += $i;
}
// Devolvemos las filas y los totales generales
responder(['desde' => $desde, 'hasta' => $hasta, 'dias_periodo' => $dias, 'cabanas' => $filas,
           'total_noches_ocupadas' => $totNoches,
           'ocupacion_general_pct' => round($totNoches * 100 / ($dias * max(count($cabanas), 1)), 1),
           'total_ingresos' => $totIngresos]);
