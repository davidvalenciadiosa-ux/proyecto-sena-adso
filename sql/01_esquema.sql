-- =====================================================================
-- TRAZO — Esquema de base de datos
-- Proyecto formativo SENA · Análisis y Desarrollo de Software
-- ---------------------------------------------------------------------
-- Motor:   InnoDB   (integridad referencial obligatoria)
-- Juego:   utf8mb4  (tildes y ñ en medidas, notas y nombres de taller)
--
-- NOTA DE COMPATIBILIDAD
-- XAMPP no distribuye MySQL 8 sino MariaDB 10.4. En MariaDB el tipo
-- JSON es un alias de LONGTEXT y NO existe JSON_TABLE. Por eso en este
-- proyecto los campos JSON se tratan como texto opaco: se leen, se
-- decodifican y se procesan SIEMPRE en PHP, nunca con funciones JSON
-- dentro de una consulta SQL. Así el esquema corre igual en MariaDB
-- 10.4 y en MySQL 8 sin cambiar una línea.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS calibraciones;
DROP TABLE IF EXISTS produccion_consumos;
DROP TABLE IF EXISTS producciones;
DROP TABLE IF EXISTS cotizaciones;
DROP TABLE IF EXISTS fichas;
DROP TABLE IF EXISTS procesos;
DROP TABLE IF EXISTS variante_consumos;
DROP TABLE IF EXISTS variantes_talla;
DROP TABLE IF EXISTS referencia_insumos;
DROP TABLE IF EXISTS referencia_telas;
DROP TABLE IF EXISTS referencias;
DROP TABLE IF EXISTS tipo_prenda_escalado;
DROP TABLE IF EXISTS tipos_prenda;
DROP TABLE IF EXISTS marca_insumos;
DROP TABLE IF EXISTS insumos;
DROP TABLE IF EXISTS talleres;
DROP TABLE IF EXISTS proveedores;
DROP TABLE IF EXISTS marcas;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;


-- =====================================================================
-- NOTA · Las constantes del modelo (orillo, eficiencia de corte por
-- defecto, política de calibración) NO viven en una tabla sino en
-- config/parametros.php. Son constantes de diseño, no datos: no se
-- editan desde la aplicación y no tiene sentido pagar una consulta por
-- ellas en cada cálculo.
-- =====================================================================


-- =====================================================================
-- BLOQUE 1 · IDENTIDAD
-- =====================================================================

CREATE TABLE usuarios (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    nombre          VARCHAR(120)    NOT NULL,
    email           VARCHAR(160)    NOT NULL,
    password_hash   VARCHAR(255)    NOT NULL,  -- password_hash() de PHP, nunca texto plano
    creado_en       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE marcas (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    usuario_id      INT UNSIGNED    NOT NULL,
    nombre          VARCHAR(120)    NOT NULL,
    creado_en       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_marcas_usuario (usuario_id),
    CONSTRAINT fk_marcas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BLOQUE 2 · TERCEROS
-- ---------------------------------------------------------------------
-- Se separan dos entidades que el brief mezclaba en una sola:
--   proveedores → quien VENDE insumos (tela, marquillas, empaque)
--   talleres    → quien PRESTA el servicio de confección
-- Son negocios distintos y solo el taller tiene historial de
-- puntualidad. Los campos es_patrocinado y trabajos_completados quedan
-- creados pero SIN funcionalidad asociada (fase futura, fuera de
-- alcance de este proyecto).
-- =====================================================================

CREATE TABLE proveedores (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    nombre              VARCHAR(140)    NOT NULL,
    ciudad              VARCHAR(80)     NOT NULL DEFAULT 'Medellín',
    contacto            VARCHAR(160)    NULL,
    telefono            VARCHAR(40)     NULL,
    es_patrocinado      TINYINT(1)      NOT NULL DEFAULT 0,  -- reservado, sin uso
    creado_en           TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_proveedores_ciudad (ciudad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE talleres (
    id                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    marca_id                INT UNSIGNED    NULL,  -- NULL = taller compartido / semilla
    nombre                  VARCHAR(140)    NOT NULL,
    ciudad                  VARCHAR(80)     NOT NULL DEFAULT 'Medellín',
    contacto                VARCHAR(160)    NULL,
    telefono                VARCHAR(40)     NULL,
    es_patrocinado          TINYINT(1)      NOT NULL DEFAULT 0,  -- reservado, sin uso
    trabajos_completados    INT UNSIGNED    NOT NULL DEFAULT 0,  -- reservado, sin uso
    creado_en               TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_talleres_marca (marca_id),
    CONSTRAINT fk_talleres_marca FOREIGN KEY (marca_id)
        REFERENCES marcas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BLOQUE 3 · INSUMOS
-- ---------------------------------------------------------------------
-- unidad_venta separa CÓMO se compra el insumo de CÓMO se consume.
-- En Medellín la tela de punto (jersey, felpa, rib) se vende por KILO,
-- no por metro: el motor de costos convierte metros -> kilos usando
--     kg = metros * (ancho_tela_cm / 100) * (gramaje_g_m2 / 1000)
-- por eso gramaje_g_m2 es obligatorio cuando unidad_venta = 'kilo'.
--
-- tipo_cobro 'por_lote' se agrega al listado original del brief porque
-- hay insumos que se compran una vez por lote y no por prenda
-- (ejemplo: un cono de hilo).
-- =====================================================================

CREATE TABLE insumos (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    proveedor_id        INT UNSIGNED    NOT NULL,
    marca_id            INT UNSIGNED    NULL,  -- NULL = catálogo semilla compartido
    nombre              VARCHAR(160)    NOT NULL,
    categoria           ENUM('tela','marquilla','estampado','bordado','empaque','hilo','otro')
                                        NOT NULL DEFAULT 'otro',

    -- Cómo se cobra (motor de costos)
    tipo_cobro          ENUM('por_metro','por_unidad','por_unidad_con_minimo',
                             'montaje_mas_unidad','por_lote')
                                        NOT NULL,
    precio              DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    unidad_venta        ENUM('metro','kilo','unidad','lote')
                                        NOT NULL DEFAULT 'unidad',
    minimo_compra       INT UNSIGNED    NULL,   -- unidades mínimas por pedido
    costo_montaje       DECIMAL(12,2)   NULL,   -- cargo fijo por lote (serigrafía, bordado)

    -- Propiedades físicas (solo telas; el motor de consumo las necesita)
    ancho_tela_cm       DECIMAL(6,2)    NULL,   -- ancho ÚTIL de trabajo en el tendido
    tipo_ancho          ENUM('abierta','tubular') NULL,  -- informativo para la ficha
    gramaje_g_m2        DECIMAL(7,2)    NULL,   -- requerido si unidad_venta='kilo'
    composicion         VARCHAR(160)    NULL,   -- exigido por la ficha técnica

    activo              TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en           TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_insumos_proveedor (proveedor_id),
    KEY ix_insumos_marca (marca_id),
    KEY ix_insumos_categoria (categoria),
    CONSTRAINT fk_insumos_proveedor FOREIGN KEY (proveedor_id)
        REFERENCES proveedores (id) ON DELETE RESTRICT,
    CONSTRAINT fk_insumos_marca FOREIGN KEY (marca_id)
        REFERENCES marcas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- PRECIO PROPIO DE LA MARCA SOBRE UN INSUMO DEL CATÁLOGO
-- ---------------------------------------------------------------------
-- Modelo de sobrescritura, no de copia. El insumo semilla queda como
-- referencia visible y la marca corrige solo lo que sí conoce.
--
-- Cada columna NULL significa «heredar del catálogo». Así la marca puede
-- corregir el precio de su tela sin tener que declarar también el ancho
-- y el gramaje, que no cambian.
--
-- POR QUÉ IMPORTA MÁS DE LO QUE PARECE
-- Sin esto, el consumo real que registra una marca se compara contra
-- costos calculados con precios de otro. El histórico dejaría de medir
-- la realidad de esa marca y mezclaría su taller con precios genéricos:
-- la calibración —que es el diferenciador del proyecto— se convertiría
-- en ruido. El costeo tiene que alimentarse de una sola fuente.
--
-- POR QUÉ NO SE OBLIGA A CARGARLO
-- Si la marca no sobrescribe nada, hereda el catálogo y la interfaz
-- marca esos valores como ESTIMADOS. Así ve un número desde el primer
-- minuto y corrige después, insumo por insumo, en vez de tener que
-- cargar veinte precios antes de que la herramienta le sirva de algo.
-- ---------------------------------------------------------------------
CREATE TABLE marca_insumos (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    marca_id            INT UNSIGNED    NOT NULL,
    insumo_id           INT UNSIGNED    NOT NULL,

    -- NULL en cualquiera de estos campos = se hereda del catálogo
    precio              DECIMAL(12,2)   NULL,
    minimo_compra       INT UNSIGNED    NULL,
    costo_montaje       DECIMAL(12,2)   NULL,
    ancho_tela_cm       DECIMAL(6,2)    NULL,
    gramaje_g_m2        DECIMAL(7,2)    NULL,
    unidad_venta        ENUM('metro','kilo','unidad','lote') NULL,

    proveedor_propio    VARCHAR(140)    NULL,   -- a quién se lo compra realmente
    notas               VARCHAR(255)    NULL,
    actualizado_en      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                                        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_marca_insumo (marca_id, insumo_id),
    KEY ix_marca_insumos_insumo (insumo_id),
    CONSTRAINT fk_marcainsumos_marca FOREIGN KEY (marca_id)
        REFERENCES marcas (id) ON DELETE CASCADE,
    CONSTRAINT fk_marcainsumos_insumo FOREIGN KEY (insumo_id)
        REFERENCES insumos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BLOQUE 4 · CATÁLOGO DE PRENDAS
-- ---------------------------------------------------------------------
-- piezas es un JSON ESTRUCTURADO, nunca una fórmula en texto. Motivos:
--   1. Seguridad: evaluar texto con eval() sería ejecución de código
--      arbitrario sobre un campo editable.
--   2. El aviso de umbral necesita INVERTIR la fórmula ("¿con qué
--      medida deja de caber la pieza?"), lo cual es trivial con una
--      estructura y no se puede hacer con una cadena de texto.
--
-- Forma de cada pieza:
--   {
--     "clave": "delantero",
--     "nombre": "Delantero",
--     "tela": "principal",           -> rol declarado en referencia_telas
--     "cantidad": 1,                 -> piezas por prenda
--     "ancho": { "medida": "ancho_pecho", "factor": 1, "holgura_cm": 2 },
--     "alto":  { "medida": "largo_total", "factor": 1, "holgura_cm": 3 }
--   }
-- Se evalúa como:  valor = medidas[medida] * factor + holgura_cm
-- =====================================================================

CREATE TABLE tipos_prenda (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    slug            VARCHAR(60)     NOT NULL,
    nombre          VARCHAR(120)    NOT NULL,
    descripcion     VARCHAR(255)    NULL,
    medidas_base    LONGTEXT        NOT NULL,  -- JSON: {medida: valor_cm} en la talla base
    piezas          LONGTEXT        NOT NULL,  -- JSON: {"piezas":[...]} (ver arriba)
    talla_base      VARCHAR(12)     NOT NULL DEFAULT 'M',
    activo          TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tipos_prenda_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Escalado explícito por talla.
-- No se usa "un incremento fijo por talla" porque el escalado real no
-- es uniforme: en una ficha técnica de producción el pecho puede subir
-- +3 cm constante mientras el largo sube +2 en una talla y +2.5 en la
-- siguiente. Una tabla por talla es el único modelo que representa eso.
-- deltas es JSON: {medida: incremento_cm} respecto de la talla base.
-- ---------------------------------------------------------------------
CREATE TABLE tipo_prenda_escalado (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    tipo_prenda_id  INT UNSIGNED    NOT NULL,
    talla           VARCHAR(12)     NOT NULL,
    orden           TINYINT UNSIGNED NOT NULL,  -- para ordenar S,M,L,XL en la ficha
    es_base         TINYINT(1)      NOT NULL DEFAULT 0,
    deltas          LONGTEXT        NOT NULL,   -- JSON {medida: +/- cm}
    PRIMARY KEY (id),
    UNIQUE KEY uq_escalado_tipo_talla (tipo_prenda_id, talla),
    CONSTRAINT fk_escalado_tipo FOREIGN KEY (tipo_prenda_id)
        REFERENCES tipos_prenda (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BLOQUE 5 · REFERENCIAS (la prenda concreta de una marca)
-- ---------------------------------------------------------------------
-- eficiencia_corte deja de ser una constante escondida en el código y
-- pasa a ser un dato de la referencia: es auditable y se puede
-- sustentar. Su valor por defecto vive en parametros_sistema.
--
-- REGLA DE UNIDADES (evita un error de factor 10 en todo el costeo):
--   merma_pct y margen_objetivo_pct se guardan como PORCENTAJE (10.00
--   significa 10%). El código divide entre 100 antes de operar.
-- =====================================================================

CREATE TABLE referencias (
    id                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    marca_id                INT UNSIGNED    NOT NULL,
    tipo_prenda_id          INT UNSIGNED    NOT NULL,
    codigo                  VARCHAR(40)     NULL,      -- ej. BSM-001
    nombre                  VARCHAR(140)    NOT NULL,
    talla_base              VARCHAR(12)     NOT NULL DEFAULT 'M',
    medidas                 LONGTEXT        NOT NULL,  -- JSON en la talla base
    merma_pct               DECIMAL(5,2)    NOT NULL DEFAULT 10.00,
    margen_objetivo_pct     DECIMAL(5,2)    NOT NULL DEFAULT 60.00,
    eficiencia_corte        DECIMAL(4,3)    NOT NULL DEFAULT 0.850,
    activa                  TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en               TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                                            ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_referencias_marca (marca_id),
    KEY ix_referencias_tipo (tipo_prenda_id),
    CONSTRAINT fk_referencias_marca FOREIGN KEY (marca_id)
        REFERENCES marcas (id) ON DELETE CASCADE,
    CONSTRAINT fk_referencias_tipo FOREIGN KEY (tipo_prenda_id)
        REFERENCES tipos_prenda (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Sustituye al campo referencias.tela_id del brief original.
-- Una prenda real usa más de una tela: un hoodie lleva felpa en el
-- cuerpo y rib en puños y pretina. Cada pieza declara su rol de tela y
-- aquí se resuelve qué insumo cumple ese rol. El motor de consumo
-- ejecuta un trazo independiente por cada rol, porque cada tela tiene
-- su propio ancho de rollo.
-- ---------------------------------------------------------------------
CREATE TABLE referencia_telas (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    referencia_id   INT UNSIGNED    NOT NULL,
    rol             VARCHAR(30)     NOT NULL,  -- principal | rib | forro | contraste
    insumo_id       INT UNSIGNED    NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_referencia_rol (referencia_id, rol),
    KEY ix_referencia_telas_insumo (insumo_id),
    CONSTRAINT fk_reftelas_referencia FOREIGN KEY (referencia_id)
        REFERENCES referencias (id) ON DELETE CASCADE,
    CONSTRAINT fk_reftelas_insumo FOREIGN KEY (insumo_id)
        REFERENCES insumos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Insumos que NO son tela (marquillas, estampados, empaque, hilo).
CREATE TABLE referencia_insumos (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    referencia_id       INT UNSIGNED    NOT NULL,
    insumo_id           INT UNSIGNED    NOT NULL,
    cantidad_por_unidad DECIMAL(10,4)   NOT NULL DEFAULT 1.0000,
    notas               VARCHAR(255)    NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_referencia_insumo (referencia_id, insumo_id),
    KEY ix_refinsumos_insumo (insumo_id),
    CONSTRAINT fk_refinsumos_referencia FOREIGN KEY (referencia_id)
        REFERENCES referencias (id) ON DELETE CASCADE,
    CONSTRAINT fk_refinsumos_insumo FOREIGN KEY (insumo_id)
        REFERENCES insumos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE procesos (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    referencia_id   INT UNSIGNED    NOT NULL,
    nombre          VARCHAR(140)    NOT NULL,
    especificacion  TEXT            NULL,   -- lo exige la ficha técnica
    costo_unitario  DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    orden           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY ix_procesos_referencia (referencia_id),
    CONSTRAINT fk_procesos_referencia FOREIGN KEY (referencia_id)
        REFERENCES referencias (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BLOQUE 6 · VARIANTES DE TALLA Y CONSUMO
-- ---------------------------------------------------------------------
-- consumo_estimado_m en variantes_talla es el TOTAL de todas las telas
-- (resumen). El detalle real por tela vive en variante_consumos, que es
-- lo que la calibración necesita para no promediar felpa con rib.
-- =====================================================================

CREATE TABLE variantes_talla (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    referencia_id       INT UNSIGNED    NOT NULL,
    talla               VARCHAR(12)     NOT NULL,
    orden               TINYINT UNSIGNED NOT NULL DEFAULT 1,
    cantidad            INT UNSIGNED    NOT NULL DEFAULT 0,  -- curva de tallas del lote
    medidas_escaladas   LONGTEXT        NOT NULL,            -- JSON derivado del escalado
    consumo_estimado_m  DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
    PRIMARY KEY (id),
    UNIQUE KEY uq_variante_referencia_talla (referencia_id, talla),
    CONSTRAINT fk_variantes_referencia FOREIGN KEY (referencia_id)
        REFERENCES referencias (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Los tres consumos se guardan por separado a propósito:
--   base   = lo que dice la geometría pura, SIN calibrar
--   factor = el ajuste aprendido que se aplicó
--   final  = base * factor  (lo que se le muestra al usuario)
-- Si solo se guardara el final, el siguiente factor se mediría contra
-- una línea base que ya venía corregida, los factores se compondrían
-- unos sobre otros y el promedio terminaría borrando lo aprendido.
-- El factor SIEMPRE se calcula como real / base.
-- ---------------------------------------------------------------------
CREATE TABLE variante_consumos (
    id                          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    variante_talla_id           INT UNSIGNED    NOT NULL,
    rol                         VARCHAR(30)     NOT NULL,
    insumo_id                   INT UNSIGNED    NOT NULL,
    consumo_estimado_base_m     DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
    factor_aplicado             DECIMAL(6,4)    NOT NULL DEFAULT 1.0000,
    consumo_estimado_m          DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
    piezas_por_fila_min         SMALLINT UNSIGNED NULL,  -- diagnóstico del umbral
    PRIMARY KEY (id),
    UNIQUE KEY uq_variante_rol (variante_talla_id, rol),
    KEY ix_variante_consumos_insumo (insumo_id),
    CONSTRAINT fk_varconsumos_variante FOREIGN KEY (variante_talla_id)
        REFERENCES variantes_talla (id) ON DELETE CASCADE,
    CONSTRAINT fk_varconsumos_insumo FOREIGN KEY (insumo_id)
        REFERENCES insumos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BLOQUE 7 · FICHA TÉCNICA Y COTIZACIONES
-- ---------------------------------------------------------------------
-- snapshot congela en JSON el costeo completo al momento de emitir la
-- ficha. Sin esto, si mañana cambia el precio de la tela o una medida,
-- el PDF ya entregado y el enlace que el taller tiene abierto mostrarían
-- números distintos a los que se cotizaron.
-- =====================================================================

CREATE TABLE fichas (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    referencia_id   INT UNSIGNED    NOT NULL,
    version         INT UNSIGNED    NOT NULL DEFAULT 1,
    token_publico   CHAR(43)        NOT NULL,  -- random_bytes(32) en base64url
    snapshot        LONGTEXT        NOT NULL,  -- JSON congelado del cálculo
    generada_en     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revocada_en     TIMESTAMP       NULL,      -- permite invalidar un enlace filtrado
    PRIMARY KEY (id),
    UNIQUE KEY uq_fichas_token (token_publico),
    UNIQUE KEY uq_fichas_referencia_version (referencia_id, version),
    CONSTRAINT fk_fichas_referencia FOREIGN KEY (referencia_id)
        REFERENCES referencias (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- El taller cotiza desde el enlace público, sin cuenta y sin instalar nada.
CREATE TABLE cotizaciones (
    id                          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    ficha_id                    INT UNSIGNED    NOT NULL,
    taller_id                   INT UNSIGNED    NULL,   -- se vincula si ya existe
    taller_nombre               VARCHAR(140)    NOT NULL,
    contacto                    VARCHAR(160)    NULL,
    costo_confeccion_unitario   DECIMAL(12,2)   NOT NULL,
    dias_entrega                SMALLINT UNSIGNED NULL,
    observaciones               TEXT            NULL,
    estado                      ENUM('recibida','aceptada','descartada')
                                                NOT NULL DEFAULT 'recibida',
    ip_origen                   VARBINARY(16)   NULL,   -- control de spam anónimo
    creada_en                   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_cotizaciones_ficha (ficha_id),
    KEY ix_cotizaciones_taller (taller_id),
    CONSTRAINT fk_cotizaciones_ficha FOREIGN KEY (ficha_id)
        REFERENCES fichas (id) ON DELETE CASCADE,
    CONSTRAINT fk_cotizaciones_taller FOREIGN KEY (taller_id)
        REFERENCES talleres (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- BLOQUE 8 · PRODUCCIÓN Y CALIBRACIÓN (el núcleo diferenciador)
-- ---------------------------------------------------------------------
-- tipo_prenda_id se copia aquí a propósito: referencias es mutable y si
-- el usuario le cambia el tipo de prenda o la tela después, el
-- histórico de calibración quedaría atribuido a la prenda equivocada.
-- La puntualidad NO se pregunta: sale de fecha_pactada vs fecha_entregada.
-- =====================================================================

CREATE TABLE producciones (
    id                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    referencia_id           INT UNSIGNED    NOT NULL,
    ficha_id                INT UNSIGNED    NULL,
    taller_id               INT UNSIGNED    NULL,
    -- Nombre libre del taller cuando todavia no existe como registro.
    -- Vive aparte de notas a proposito: notas la escribe el taller al
    -- cerrar, y antes de separarlas cerrar con nota borraba el taller.
    taller_nombre           VARCHAR(140)    NULL,
    tipo_prenda_id          INT UNSIGNED    NOT NULL,  -- copia congelada
    unidades_planeadas      INT UNSIGNED    NOT NULL,
    curva_tallas            LONGTEXT        NOT NULL,  -- JSON {talla: cantidad} congelado

    fecha_creada            DATE            NOT NULL,
    fecha_pactada           DATE            NULL,
    fecha_entregada         DATE            NULL,

    -- Resumen agregado de todas las telas (el detalle va en produccion_consumos)
    consumo_estimado_base_m DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
    factor_aplicado         DECIMAL(6,4)    NOT NULL DEFAULT 1.0000,
    consumo_estimado_m      DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
    consumo_real_m          DECIMAL(10,3)   NULL,

    unidades_conformes      INT UNSIGNED    NULL,
    unidades_defecto        INT UNSIGNED    NULL,
    estado                  ENUM('abierta','entregada','cancelada')
                                            NOT NULL DEFAULT 'abierta',
    notas                   TEXT            NULL,

    -- Enlace directo para registrar el consumo real sin pasar por el
    -- panel. El dia de la fecha pactada se manda este enlace y quien lo
    -- abre solo tiene que escribir un numero. Si registrar el consumo
    -- cuesta mas de diez segundos, no ocurre; y sin ese dato la
    -- calibracion no existe y TRAZO es una calculadora mas.
    token_cierre            CHAR(43)        NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_producciones_token (token_cierre),
    KEY ix_producciones_referencia (referencia_id),
    KEY ix_producciones_tipo (tipo_prenda_id),
    KEY ix_producciones_taller (taller_id),
    CONSTRAINT fk_producciones_referencia FOREIGN KEY (referencia_id)
        REFERENCES referencias (id) ON DELETE CASCADE,
    CONSTRAINT fk_producciones_ficha FOREIGN KEY (ficha_id)
        REFERENCES fichas (id) ON DELETE SET NULL,
    CONSTRAINT fk_producciones_taller FOREIGN KEY (taller_id)
        REFERENCES talleres (id) ON DELETE SET NULL,
    CONSTRAINT fk_producciones_tipo FOREIGN KEY (tipo_prenda_id)
        REFERENCES tipos_prenda (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Consumo real capturado POR TELA. Sin esta tabla, un hoodie devolvería
-- un solo número mezclando felpa y rib, y el factor resultante no
-- tendría ningún significado físico.
--
-- Cada fila con consumo_real_m diligenciado ES una observación de
-- calibración: el factor observado se calcula como
--     consumo_real_m / consumo_estimado_base_m
-- Por eso no existe una tabla aparte de observaciones: sería una copia
-- de estas mismas columnas. Lo único que se agrega aquí es la marca que
-- permite excluir una muestra atípica sin borrarla, para poder auditar
-- de dónde salió cada factor y recalcular todo si se corrige un dato.
-- ---------------------------------------------------------------------
CREATE TABLE produccion_consumos (
    id                          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    produccion_id               INT UNSIGNED    NOT NULL,
    rol                         VARCHAR(30)     NOT NULL,
    insumo_id                   INT UNSIGNED    NOT NULL,
    consumo_estimado_base_m     DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
    factor_aplicado             DECIMAL(6,4)    NOT NULL DEFAULT 1.0000,
    consumo_estimado_m          DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
    consumo_real_m              DECIMAL(10,3)   NULL,
    incluida_en_calibracion     TINYINT(1)      NOT NULL DEFAULT 1,
    motivo_exclusion            VARCHAR(140)    NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_produccion_rol (produccion_id, rol),
    KEY ix_prodconsumos_insumo (insumo_id),
    CONSTRAINT fk_prodconsumos_produccion FOREIGN KEY (produccion_id)
        REFERENCES producciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_prodconsumos_insumo FOREIGN KEY (insumo_id)
        REFERENCES insumos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Promedio acumulado por (tipo de prenda, insumo). Se guardan suma y
-- número de muestras para poder recalcular el promedio sin volver a
-- recorrer el histórico, y min/max para detectar dispersión.
-- ---------------------------------------------------------------------
CREATE TABLE calibraciones (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    tipo_prenda_id  INT UNSIGNED    NOT NULL,
    insumo_id       INT UNSIGNED    NOT NULL,
    factor_ajuste   DECIMAL(6,4)    NOT NULL DEFAULT 1.0000,
    suma_factores   DECIMAL(12,4)   NOT NULL DEFAULT 0.0000,
    muestras        INT UNSIGNED    NOT NULL DEFAULT 0,
    factor_min      DECIMAL(6,4)    NULL,
    factor_max      DECIMAL(6,4)    NULL,
    actualizado_en  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_calibracion_tipo_insumo (tipo_prenda_id, insumo_id),
    KEY ix_calibraciones_insumo (insumo_id),
    CONSTRAINT fk_calibraciones_tipo FOREIGN KEY (tipo_prenda_id)
        REFERENCES tipos_prenda (id) ON DELETE CASCADE,
    CONSTRAINT fk_calibraciones_insumo FOREIGN KEY (insumo_id)
        REFERENCES insumos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
