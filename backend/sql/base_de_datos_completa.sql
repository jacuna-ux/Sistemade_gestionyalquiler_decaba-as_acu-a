DROP DATABASE IF EXISTS bd_proyecto_acuña;
CREATE DATABASE bd_proyecto_acuña;
USE bd_proyecto_acuña;

-- Tabla rol: los tipos de usuario (Encargada y Cliente)
CREATE TABLE rol (
    id_rol INT AUTO_INCREMENT,
    nombre_rol VARCHAR(30) NOT NULL,
    PRIMARY KEY (id_rol)
);

-- Tabla usuario: guarda a la encargada y a los clientes. Cada uno tiene un rol (clave foránea)
-- dni y nombre_usuario no se pueden repetir (UNIQUE); contrasena guarda el hash, no el texto
CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    dni VARCHAR(15) NOT NULL UNIQUE,
    telefono VARCHAR(30),
    email VARCHAR(100),
    nombre_usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    PRIMARY KEY (id_usuario),
    FOREIGN KEY (id_rol) REFERENCES rol (id_rol)
);

-- Tabla cabana: las cabañas que se alquilan, con su capacidad y precio por noche
CREATE TABLE cabana (
    id_cabana INT AUTO_INCREMENT,
    nombre_identificador VARCHAR(50) NOT NULL UNIQUE,
    capacidad_maxima INT NOT NULL,
    descripcion_equipamiento VARCHAR(500),
    precio_por_noche INT NOT NULL,
    PRIMARY KEY (id_cabana)
);

-- Tabla reserva: une un usuario con una cabaña entre dos fechas
-- estado empieza en 'Pendiente'; precio_por_noche y monto_total quedan fijos al reservar
CREATE TABLE reserva (
    id_reserva INT AUTO_INCREMENT,
    fecha_ingreso DATE NOT NULL,
    fecha_egreso DATE NOT NULL,
    estado VARCHAR(20) DEFAULT 'Pendiente',
    precio_por_noche INT NOT NULL,
    monto_total INT NOT NULL,
    id_usuario INT NOT NULL,
    id_cabana INT NOT NULL,
    PRIMARY KEY (id_reserva),
    FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario),
    FOREIGN KEY (id_cabana) REFERENCES cabana (id_cabana)
);

-- Tabla pago: cada pago pertenece a una reserva
CREATE TABLE pago (
    id_pago INT AUTO_INCREMENT,
    monto INT NOT NULL,
    fecha_hora_pago DATE NOT NULL,
    metodo_pago VARCHAR(30) NOT NULL,
    id_reserva INT NOT NULL,
    PRIMARY KEY (id_pago),
    FOREIGN KEY (id_reserva) REFERENCES reserva (id_reserva)
);

-- Tabla comprobante: cada pago tiene un solo comprobante (id_pago es UNIQUE)
CREATE TABLE comprobante (
    id_comprobante INT AUTO_INCREMENT,
    ruta_archivo_digital VARCHAR(255) NOT NULL,
    fecha_carga DATE NOT NULL,
    id_pago INT NOT NULL UNIQUE,
    PRIMARY KEY (id_comprobante),
    FOREIGN KEY (id_pago) REFERENCES pago (id_pago)
);

-- Datos de los roles
INSERT INTO rol (id_rol, nombre_rol) VALUES (1, 'Encargada');
INSERT INTO rol (id_rol, nombre_rol) VALUES (2, 'Cliente');

-- Usuario encargada (contraseña guardada como hash)
INSERT INTO usuario (nombre, apellido, dni, telefono, email, nombre_usuario, contrasena, id_rol)
VALUES ('Encargada', 'Pehuen Co', '00000000', NULL, NULL, 'encargada', '$2y$10$hGxE643jE05eAWMnYbNpl.NeSsoYwjCyslilfLlvGaG/jjfbYNiOm', 1);

-- Las 6 cabañas con su capacidad, descripción y precio por noche
INSERT INTO cabana (nombre_identificador, capacidad_maxima, descripcion_equipamiento, precio_por_noche) VALUES ('Cabaña 1', 2, 'Casa alpina chica para 2 personas. Dormitorio con cama matrimonial en planta alta, cocina comedor con heladera frigobar, TV, wifi, vajilla completa, baño con ducha de agua fría y caliente, aire acondicionado y fogón. A 4 cuadras del mar.', 38000);
INSERT INTO cabana (nombre_identificador, capacidad_maxima, descripcion_equipamiento, precio_por_noche) VALUES ('Cabaña 2', 2, 'Cabaña para hasta 2 personas con cama matrimonial, TV con Star+ y Disney+, cocina comedor con vajilla completa, heladera con freezer, aire acondicionado, baño con agua fría y caliente y fogón independiente. A 4 cuadras del mar.', 38000);
INSERT INTO cabana (nombre_identificador, capacidad_maxima, descripcion_equipamiento, precio_por_noche) VALUES ('La Delfina', 4, 'Casa para 4 personas con dos habitaciones: una con cama matrimonial y otra con 2 camas simples. Comedor con vajilla completa, TV por cable, heladera con freezer, futón, aire acondicionado, cochera techada, fogón, amplio patio con árboles y pileta exclusiva. En el predio compartido.', 55000);
INSERT INTO cabana (nombre_identificador, capacidad_maxima, descripcion_equipamiento, precio_por_noche) VALUES ('Cabaña 4', 6, 'Cabaña para hasta 6 personas, a 5 cuadras del mar, en el predio compartido. Cocina comedor amplio con TV, vajilla completa, heladera con freezer, 2 habitaciones (una con cama matrimonial y otra con cama simple y cucheta), aire acondicionado portátil, wifi, garaje cerrado con fogón y baño con mampara con agua fría y caliente.', 70000);
INSERT INTO cabana (nombre_identificador, capacidad_maxima, descripcion_equipamiento, precio_por_noche) VALUES ('Cabaña 5', 3, 'Cabaña monoambiente para hasta 3 personas con cama matrimonial y cama simple. Cocina sin horno, vajilla completa, heladera con freezer, baño con agua fría y caliente, wifi, aire acondicionado, TV y chulengo con parrilla. A 5 cuadras del mar, en el predio compartido.', 48000);
INSERT INTO cabana (nombre_identificador, capacidad_maxima, descripcion_equipamiento, precio_por_noche) VALUES ('Cabaña 6', 4, 'Cabaña alpina para 4 personas, a 5 cuadras del mar, en el predio compartido. Cocina con horno, baño con agua fría y caliente, heladera con freezer, sillón en planta baja, TV, aire acondicionado, wifi y vajilla completa. Planta alta con cama matrimonial y 2 camas simples.', 55000);

-- Datos de prueba: 5 clientes de ejemplo (rol 2)
INSERT INTO usuario (nombre, apellido, dni, telefono, email, nombre_usuario, contrasena, id_rol) VALUES ('Cliente', 'Prueba Uno', '10000001', '2926 400001', 'cliente1@prueba.com', 'cliente1', '$2y$10$7e6sTbHASYiS4bffOZP77Ot7Ykh2N.HptZBVAwJr7PKWzq0hwZ8bS', 2);
INSERT INTO usuario (nombre, apellido, dni, telefono, email, nombre_usuario, contrasena, id_rol) VALUES ('Cliente', 'Prueba Dos', '10000002', '2926 400002', NULL, 'cliente2', '$2y$10$7e6sTbHASYiS4bffOZP77Ot7Ykh2N.HptZBVAwJr7PKWzq0hwZ8bS', 2);
INSERT INTO usuario (nombre, apellido, dni, telefono, email, nombre_usuario, contrasena, id_rol) VALUES ('Cliente', 'Prueba Tres', '10000003', NULL, 'cliente3@prueba.com', 'cliente3', '$2y$10$7e6sTbHASYiS4bffOZP77Ot7Ykh2N.HptZBVAwJr7PKWzq0hwZ8bS', 2);
INSERT INTO usuario (nombre, apellido, dni, telefono, email, nombre_usuario, contrasena, id_rol) VALUES ('Cliente', 'Prueba Cuatro', '10000004', '2926 400004', 'cliente4@prueba.com', 'cliente4', '$2y$10$7e6sTbHASYiS4bffOZP77Ot7Ykh2N.HptZBVAwJr7PKWzq0hwZ8bS', 2);
INSERT INTO usuario (nombre, apellido, dni, telefono, email, nombre_usuario, contrasena, id_rol) VALUES ('Cliente', 'Prueba Cinco', '10000005', '2926 400005', NULL, 'cliente5', '$2y$10$7e6sTbHASYiS4bffOZP77Ot7Ykh2N.HptZBVAwJr7PKWzq0hwZ8bS', 2);

-- Datos de prueba: reservas en distintos estados (Pendiente, Confirmada, Finalizada, Cancelada)
INSERT INTO reserva (fecha_ingreso, fecha_egreso, estado, precio_por_noche, monto_total, id_usuario, id_cabana) VALUES ('2026-09-05', '2026-09-10', 'Finalizada', 38000, 190000, 2, 1);
INSERT INTO reserva (fecha_ingreso, fecha_egreso, estado, precio_por_noche, monto_total, id_usuario, id_cabana) VALUES ('2026-10-01', '2026-10-04', 'Finalizada', 55000, 165000, 3, 3);
INSERT INTO reserva (fecha_ingreso, fecha_egreso, estado, precio_por_noche, monto_total, id_usuario, id_cabana) VALUES ('2026-11-18', '2026-11-25', 'Confirmada', 70000, 490000, 4, 4);
INSERT INTO reserva (fecha_ingreso, fecha_egreso, estado, precio_por_noche, monto_total, id_usuario, id_cabana) VALUES ('2026-12-10', '2026-12-15', 'Confirmada', 38000, 190000, 5, 2);
INSERT INTO reserva (fecha_ingreso, fecha_egreso, estado, precio_por_noche, monto_total, id_usuario, id_cabana) VALUES ('2026-12-27', '2027-01-03', 'Pendiente', 55000, 385000, 6, 6);
INSERT INTO reserva (fecha_ingreso, fecha_egreso, estado, precio_por_noche, monto_total, id_usuario, id_cabana) VALUES ('2027-01-10', '2027-01-14', 'Cancelada', 48000, 192000, 2, 5);
INSERT INTO reserva (fecha_ingreso, fecha_egreso, estado, precio_por_noche, monto_total, id_usuario, id_cabana) VALUES ('2026-12-20', '2026-12-23', 'Pendiente', 55000, 165000, 3, 3);

-- Datos de prueba: pagos de las reservas
INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES (100000, '2026-08-20', 'Transferencia', 1);
INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES (90000, '2026-09-10', 'Efectivo', 1);
INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES (80000, '2026-09-15', 'Tarjeta', 2);
INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES (85000, '2026-10-04', 'Efectivo', 2);
INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES (150000, '2026-11-10', 'Transferencia', 3);
INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES (60000, '2026-11-15', 'Transferencia', 4);
INSERT INTO pago (monto, fecha_hora_pago, metodo_pago, id_reserva) VALUES (100000, '2026-11-18', 'Efectivo', 3);

-- Datos de prueba: comprobantes de algunos pagos
INSERT INTO comprobante (ruta_archivo_digital, fecha_carga, id_pago) VALUES ('comprobantes/comprobante_0001.pdf', '2026-08-20', 1);
INSERT INTO comprobante (ruta_archivo_digital, fecha_carga, id_pago) VALUES ('comprobantes/comprobante_0003.pdf', '2026-09-15', 3);
INSERT INTO comprobante (ruta_archivo_digital, fecha_carga, id_pago) VALUES ('comprobantes/comprobante_0005.pdf', '2026-11-10', 5);
INSERT INTO comprobante (ruta_archivo_digital, fecha_carga, id_pago) VALUES ('comprobantes/comprobante_0006.pdf', '2026-11-15', 6);
