-- =====================================================================
-- TRAZO — Datos semilla
-- ---------------------------------------------------------------------
-- AVISO: proveedores, talleres y precios son DATOS DE EJEMPLO con
-- nombres ficticios. Los rangos de precio son referencias aproximadas
-- del mercado de Medellín y deben validarse con cotización real antes
-- de usarse para decidir una compra.
-- =====================================================================

SET NAMES utf8mb4;


-- Las constantes del modelo (orillo, eficiencia de corte, política de
-- calibración) no se siembran: viven en config/parametros.php.


-- =====================================================================
-- USUARIO Y MARCA DE PRUEBA
-- ---------------------------------------------------------------------
-- Necesarios para que las pruebas en CLI de las fases 1 y 2 tengan
-- dónde colgar una referencia. La autenticación real se construye en la
-- fase 3; aquí solo queda la fila.
-- Contraseña del usuario de prueba: trazo1234
-- =====================================================================

INSERT INTO usuarios (id, nombre, email, password_hash) VALUES
(1, 'Usuario de prueba', 'demo@trazo.local',
 '$2y$10$E29X7slk7.9a5DYPv/uR9u/nxchW47pWZoE3oI.JBB.bTCjIgslMC');

INSERT INTO marcas (id, usuario_id, nombre) VALUES
(1, 1, 'Marca de prueba');


-- =====================================================================
-- PROVEEDORES (ficticios, Medellín y área metropolitana)
-- =====================================================================

INSERT INTO proveedores (id, nombre, ciudad, contacto, telefono) VALUES
(1, 'Textiles del Sur S.A.S.',            'Medellín', 'Sector Guayabal',      '604 000 0001'),
(2, 'Punto Andino Comercializadora',      'Itagüí',   'Zona industrial',      '604 000 0002'),
(3, 'Marquillas del Aburrá',              'Medellín', 'Barrio Colombia',      '604 000 0003'),
(4, 'Insumos y Empaque MDE',              'Medellín', 'Belén',                '604 000 0004');


-- =====================================================================
-- TALLERES (ficticios) — sin login, entran por enlace público con token
-- =====================================================================

INSERT INTO talleres (id, marca_id, nombre, ciudad, contacto, telefono) VALUES
(1, NULL, 'Taller Satélite La 33',  'Medellín', 'Confección plana y punto', '604 000 0011'),
(2, NULL, 'Confecciones El Poblado','Envigado', 'Punto y terminación',      '604 000 0012');


-- =====================================================================
-- INSUMOS (11 · las 3 ultimas son decoraciones del disenador publico)
-- ---------------------------------------------------------------------
-- Las cuatro telas se venden por KILO, que es como se comercializa el
-- punto en Medellín. El motor de costos convierte metros a kilos con
--     kg = metros * (ancho_tela_cm / 100) * (gramaje_g_m2 / 1000)
--
-- El insumo #2 (jersey de 120 cm) está sembrado A PROPÓSITO: con tela
-- de 150 cm ninguna talla de ninguna prenda del catálogo llega a cruzar
-- el umbral de piezas por fila, así que el aviso no se podría demostrar.
-- Con 120 cm de ancho, la camiseta oversize cruza el umbral entre la
-- talla S y la M, que es exactamente el caso que el producto debe avisar.
--
-- Los cinco tipo_cobro del sistema quedan representados al menos una vez.
-- =====================================================================

INSERT INTO insumos
(id, proveedor_id, marca_id, nombre, categoria, tipo_cobro, precio, unidad_venta,
 minimo_compra, costo_montaje, ancho_tela_cm, tipo_ancho, gramaje_g_m2, composicion) VALUES

(1, 1, NULL, 'Jersey algodón 30/1 · 150 cm', 'tela', 'por_metro', 34000.00, 'kilo',
 NULL, NULL, 150.00, 'abierta', 160.00, '100% algodón peinado 30/1'),

(2, 2, NULL, 'Jersey algodón 30/1 · 120 cm', 'tela', 'por_metro', 33000.00, 'kilo',
 NULL, NULL, 120.00, 'abierta', 160.00, '100% algodón peinado 30/1'),

(3, 1, NULL, 'Felpa francesa · 180 cm', 'tela', 'por_metro', 39000.00, 'kilo',
 NULL, NULL, 180.00, 'abierta', 240.00, '100% algodón, rizo interior sin perchar'),

(4, 2, NULL, 'Rib 1x1 puño y pretina · 90 cm', 'tela', 'por_metro', 42000.00, 'kilo',
 NULL, NULL, 90.00, 'tubular', 220.00, '95% algodón · 5% elastano'),

(5, 3, NULL, 'Marquilla tejida damasco', 'marquilla', 'por_unidad_con_minimo', 380.00, 'unidad',
 100, NULL, NULL, NULL, NULL, 'Poliéster tejido'),

(6, 4, NULL, 'Estampado serigrafía · 1 tinta', 'estampado', 'montaje_mas_unidad', 1300.00, 'unidad',
 NULL, 85000.00, NULL, NULL, NULL, 'Plastisol base agua'),

(7, 4, NULL, 'Hilo poliéster · cono 5.000 yd', 'hilo', 'por_lote', 14000.00, 'lote',
 NULL, NULL, NULL, NULL, NULL, '100% poliéster'),

(8, 4, NULL, 'Bolsa polietileno biodegradable 30x40', 'empaque', 'por_unidad', 260.00, 'unidad',
 NULL, NULL, NULL, NULL, NULL, 'Polietileno biodegradable');


-- =====================================================================
-- TIPOS DE PRENDA
-- ---------------------------------------------------------------------
-- Cada medida de ancho o alto se evalúa como:
--     valor_cm = medidas[medida] * factor + holgura_cm
-- La holgura cubre costuras y ruedo. El campo "tela" apunta al rol que
-- la referencia resolverá contra un insumo concreto.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1 · CAMISETA (corte regular)
-- ---------------------------------------------------------------------
INSERT INTO tipos_prenda (id, slug, nombre, descripcion, talla_base, medidas_base, piezas) VALUES
(1, 'camiseta', 'Camiseta', 'Camiseta de punto, corte regular, manga corta, cuello redondo en rib.', 'M',
'{
  "ancho_pecho": 52,
  "largo_total": 71,
  "ancho_manga": 19,
  "largo_manga": 20,
  "contorno_cuello": 44,
  "alto_cuello": 3
}',
'{
  "piezas": [
    {"clave":"delantero","nombre":"Delantero","tela":"principal","cantidad":1,
     "ancho":{"medida":"ancho_pecho","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_total","factor":1,"holgura_cm":3}},

    {"clave":"espalda","nombre":"Espalda","tela":"principal","cantidad":1,
     "ancho":{"medida":"ancho_pecho","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_total","factor":1,"holgura_cm":3}},

    {"clave":"manga","nombre":"Manga","tela":"principal","cantidad":2,
     "ancho":{"medida":"ancho_manga","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_manga","factor":1,"holgura_cm":3}},

    {"clave":"cuello","nombre":"Cuello en rib","tela":"principal","cantidad":1,
     "ancho":{"medida":"contorno_cuello","factor":1,"holgura_cm":0},
     "alto" :{"medida":"alto_cuello","factor":2,"holgura_cm":2}}
  ]
}');

INSERT INTO tipo_prenda_escalado (tipo_prenda_id, talla, orden, es_base, deltas) VALUES
(1, 'S',  1, 0, '{"ancho_pecho":-2,"largo_total":-2,"ancho_manga":-1,"largo_manga":-0.5,"contorno_cuello":-1,"alto_cuello":0}'),
(1, 'M',  2, 1, '{"ancho_pecho":0,"largo_total":0,"ancho_manga":0,"largo_manga":0,"contorno_cuello":0,"alto_cuello":0}'),
(1, 'L',  3, 0, '{"ancho_pecho":2,"largo_total":2,"ancho_manga":1,"largo_manga":0.5,"contorno_cuello":1,"alto_cuello":0}'),
(1, 'XL', 4, 0, '{"ancho_pecho":4,"largo_total":4,"ancho_manga":2,"largo_manga":1,"contorno_cuello":2,"alto_cuello":0}');


-- ---------------------------------------------------------------------
-- 2 · CAMISETA OVERSIZE
-- Es la prenda que hace visible el umbral: con tela de 120 cm, la S
-- todavía permite 2 piezas de cuerpo por fila y la M ya solo permite 1.
-- ---------------------------------------------------------------------
INSERT INTO tipos_prenda (id, slug, nombre, descripcion, talla_base, medidas_base, piezas) VALUES
(2, 'camiseta-oversize', 'Camiseta oversize', 'Camiseta de punto, corte amplio, hombro caído, manga corta ancha.', 'M',
'{
  "ancho_pecho": 58,
  "largo_total": 73,
  "ancho_manga": 24,
  "largo_manga": 22,
  "contorno_cuello": 46,
  "alto_cuello": 3
}',
'{
  "piezas": [
    {"clave":"delantero","nombre":"Delantero","tela":"principal","cantidad":1,
     "ancho":{"medida":"ancho_pecho","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_total","factor":1,"holgura_cm":3}},

    {"clave":"espalda","nombre":"Espalda","tela":"principal","cantidad":1,
     "ancho":{"medida":"ancho_pecho","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_total","factor":1,"holgura_cm":3}},

    {"clave":"manga","nombre":"Manga","tela":"principal","cantidad":2,
     "ancho":{"medida":"ancho_manga","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_manga","factor":1,"holgura_cm":3}},

    {"clave":"cuello","nombre":"Cuello en rib","tela":"principal","cantidad":1,
     "ancho":{"medida":"contorno_cuello","factor":1,"holgura_cm":0},
     "alto" :{"medida":"alto_cuello","factor":2,"holgura_cm":2}}
  ]
}');

INSERT INTO tipo_prenda_escalado (tipo_prenda_id, talla, orden, es_base, deltas) VALUES
(2, 'S',  1, 0, '{"ancho_pecho":-3,"largo_total":-2,"ancho_manga":-1.5,"largo_manga":-1,"contorno_cuello":-1,"alto_cuello":0}'),
(2, 'M',  2, 1, '{"ancho_pecho":0,"largo_total":0,"ancho_manga":0,"largo_manga":0,"contorno_cuello":0,"alto_cuello":0}'),
(2, 'L',  3, 0, '{"ancho_pecho":3,"largo_total":2.5,"ancho_manga":1.5,"largo_manga":1,"contorno_cuello":1,"alto_cuello":0}'),
(2, 'XL', 4, 0, '{"ancho_pecho":6,"largo_total":5,"ancho_manga":3,"largo_manga":2,"contorno_cuello":2,"alto_cuello":0}');


-- ---------------------------------------------------------------------
-- 3 · HOODIE
-- Única prenda del catálogo con DOS telas (felpa en el cuerpo, rib en
-- puños y pretina). Es el caso que obliga a que el motor de consumo
-- ejecute un trazo por rol de tela y no uno solo.
-- Medidas y escalado alineados con una ficha técnica real de producción.
-- ---------------------------------------------------------------------
INSERT INTO tipos_prenda (id, slug, nombre, descripcion, talla_base, medidas_base, piezas) VALUES
(3, 'hoodie', 'Hoodie', 'Buzo capotero de felpa, bolsillo canguro, puños y pretina en rib.', 'M',
'{
  "ancho_pecho": 60,
  "largo_total": 70,
  "ancho_manga": 22,
  "largo_manga": 58,
  "ancho_capucha": 27,
  "alto_capucha": 34,
  "ancho_bolsillo": 32,
  "alto_bolsillo": 21,
  "largo_puno": 22,
  "alto_puno": 8,
  "largo_pretina": 50,
  "alto_pretina": 6
}',
'{
  "piezas": [
    {"clave":"delantero","nombre":"Delantero","tela":"principal","cantidad":1,
     "ancho":{"medida":"ancho_pecho","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_total","factor":1,"holgura_cm":3}},

    {"clave":"espalda","nombre":"Espalda","tela":"principal","cantidad":1,
     "ancho":{"medida":"ancho_pecho","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_total","factor":1,"holgura_cm":3}},

    {"clave":"manga","nombre":"Manga","tela":"principal","cantidad":2,
     "ancho":{"medida":"ancho_manga","factor":1,"holgura_cm":2},
     "alto" :{"medida":"largo_manga","factor":1,"holgura_cm":3}},

    {"clave":"capucha","nombre":"Panel de capucha","tela":"principal","cantidad":2,
     "ancho":{"medida":"ancho_capucha","factor":1,"holgura_cm":2},
     "alto" :{"medida":"alto_capucha","factor":1,"holgura_cm":2}},

    {"clave":"bolsillo","nombre":"Bolsillo canguro","tela":"principal","cantidad":1,
     "ancho":{"medida":"ancho_bolsillo","factor":1,"holgura_cm":2},
     "alto" :{"medida":"alto_bolsillo","factor":1,"holgura_cm":2}},

    {"clave":"puno","nombre":"Puño","tela":"rib","cantidad":2,
     "ancho":{"medida":"largo_puno","factor":1,"holgura_cm":2},
     "alto" :{"medida":"alto_puno","factor":2,"holgura_cm":2}},

    {"clave":"pretina","nombre":"Pretina","tela":"rib","cantidad":1,
     "ancho":{"medida":"largo_pretina","factor":1,"holgura_cm":2},
     "alto" :{"medida":"alto_pretina","factor":2,"holgura_cm":2}}
  ]
}');

-- Escalado tomado de ficha real: pecho +3 cm constante, largo +2 y +2.5
-- alternados. Es el ejemplo de por qué el escalado NO puede ser un solo
-- incremento uniforme por talla.
INSERT INTO tipo_prenda_escalado (tipo_prenda_id, talla, orden, es_base, deltas) VALUES
(3, 'S',  1, 0, '{"ancho_pecho":-3,"largo_total":-2,"ancho_manga":-1,"largo_manga":-2,"ancho_capucha":-1,"alto_capucha":-1,"ancho_bolsillo":-2,"alto_bolsillo":-1,"largo_puno":-1,"alto_puno":0,"largo_pretina":-3,"alto_pretina":0}'),
(3, 'M',  2, 1, '{"ancho_pecho":0,"largo_total":0,"ancho_manga":0,"largo_manga":0,"ancho_capucha":0,"alto_capucha":0,"ancho_bolsillo":0,"alto_bolsillo":0,"largo_puno":0,"alto_puno":0,"largo_pretina":0,"alto_pretina":0}'),
(3, 'L',  3, 0, '{"ancho_pecho":3,"largo_total":2.5,"ancho_manga":1,"largo_manga":2,"ancho_capucha":1,"alto_capucha":1,"ancho_bolsillo":2,"alto_bolsillo":1,"largo_puno":1,"alto_puno":0,"largo_pretina":3,"alto_pretina":0}'),
(3, 'XL', 4, 0, '{"ancho_pecho":6,"largo_total":5,"ancho_manga":2,"largo_manga":4,"ancho_capucha":2,"alto_capucha":2,"ancho_bolsillo":4,"alto_bolsillo":2,"largo_puno":2,"alto_puno":0,"largo_pretina":6,"alto_pretina":0}');
-- Decoraciones. Precios de referencia aproximados de Medellin, marcados
-- como ESTIMADOS hasta que una marca confirme el suyo.
INSERT INTO insumos
(id, proveedor_id, marca_id, nombre, categoria, tipo_cobro, precio, unidad_venta,
 minimo_compra, costo_montaje, ancho_tela_cm, tipo_ancho, gramaje_g_m2, composicion) VALUES

(9, 4, NULL, 'Estampado alto relieve (puff)', 'estampado', 'montaje_mas_unidad', 2400.00, 'unidad',
 NULL, 110000.00, NULL, NULL, NULL, 'Plastisol expandible'),

(10, 3, NULL, 'Bordado hasta 8.000 puntadas', 'bordado', 'montaje_mas_unidad', 3500.00, 'unidad',
 NULL, 60000.00, NULL, NULL, NULL, 'Hilo poliester, entretela al reves'),

(11, 4, NULL, 'Estampado DTF a todo color', 'estampado', 'por_unidad', 4800.00, 'unidad',
 NULL, NULL, NULL, NULL, NULL, 'Transfer DTF')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);
