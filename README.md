# MOLDE

Software de costeo para confección. Proyecto formativo SENA — Análisis y
Desarrollo de Software. (La carpeta se sigue llamando `trazo`: era el
nombre de trabajo.)

Estima el consumo de tela por talla a partir de la geometría de las
piezas y el ancho del rollo, calcula el costo unitario, genera una ficha
técnica compartible con el taller y —lo que lo diferencia de cualquier
otra calculadora de costeo— **captura el consumo real de la producción y
corrige sus estimaciones futuras con ese histórico**.

---

## Requisitos

- XAMPP con PHP 8.1 o superior y MariaDB 10.4 (o MySQL 8)
- Composer, para instalar Dompdf. Ya está en `C:\xampp\php\composer.phar`:

  ```
  C:\xampp\php\php.exe C:\xampp\php\composer.phar install
  ```

## Instalación

1. Ubicar el proyecto en `C:\xampp\htdocs\trazo`.

2. Copiar la configuración y ajustar credenciales si hace falta:

   ```
   copy config\config.example.php config\config.php
   ```

3. Crear la base de datos y cargar esquema y semillas:

   ```
   C:\xampp\mysql\bin\mysql.exe -u root < sql\00_crear_bd.sql
   C:\xampp\mysql\bin\mysql.exe -u root trazo < sql\01_esquema.sql
   C:\xampp\mysql\bin\mysql.exe -u root trazo < sql\02_semillas.sql
   ```

4. Verificar que todo quedó bien:

   ```
   C:\xampp\php\php.exe cli\verificar_instalacion.php
   C:\xampp\php\php.exe cli\pruebas_consumo.php
   C:\xampp\php\php.exe cli\pruebas_costos.php
   C:\xampp\php\php.exe cli\pruebas_umbrales.php
   C:\xampp\php\php.exe cli\pruebas_crud.php
   C:\xampp\php\php.exe cli\pruebas_ficha.php
   C:\xampp\php\php.exe cli\pruebas_produccion.php
   ```

5. Abrir `http://localhost/trazo/publico/`. Sin sesión cae en el
   **diseñador público**; con sesión, en el panel de la marca.

   Las pruebas de `pruebas_crud.php` corren dentro de una transacción que
   se revierte al final: se pueden ejecutar tantas veces como haga falta
   sin dejar datos.

Usuario de prueba: `demo@trazo.local` / `trazo1234`

**441 comprobaciones** en 10 suites. Y para auditar las cifras de cabecera:

```
C:
mpp\php\php.exe clierificar_cifras.php
```

**441 comprobaciones** en 10 suites.

Y para volver a auditar las cifras de cabecera:

```
C:
mpp\php\php.exe clierificar_cifras.php
```

---

## Estructura

```
trazo/
├── bootstrap.php        Arranque común (autocarga, zona horaria, errores)
├── composer.json        Solo Dompdf como dependencia externa
├── config/              Credenciales y constantes del modelo
├── sql/                 Creación de BD, esquema y datos semilla
├── src/
│   ├── Nucleo/          Base de datos, sesión, CSRF, enrutador, vistas
│   ├── Motor/           Consumo, costos y calibración (fases 1 y 2)
│   ├── Dominio/         Insumo resuelto contra los precios de la marca
│   ├── Servicio/        Contexto de referencia, ficha y calibración
│   ├── Repositorio/     Acceso a datos, siempre acotado por marca
│   └── Controlador/     Auth, referencias, insumos, fichas y producciones
├── vistas/              Plantillas PHP
├── cli/                 Verificación y pruebas sin interfaz
├── publico/             Raíz web · index.php es el punto de entrada único
├── almacenamiento/      PDF generados y registros
└── docs/                Decisiones de diseño y hallazgos
```

---

## Cómo funciona el motor de consumo

Cada tipo de prenda declara sus piezas y cómo se derivan de las medidas.
Cada eje se evalúa como `medida × factor + holgura`.

Para cada rol de tela, y talla por talla dentro del lote:

```
ancho_util      = ancho_tela − orillo
piezas_por_fila = ancho_util ÷ ancho_pieza            → 0 significa que no cabe
filas           = ⌈total_piezas_de_esa_talla ÷ piezas_por_fila⌉
largo           = filas × alto_pieza

metros_brutos   = (Σ largo ÷ 100) ÷ eficiencia_corte
metros_finales  = metros_brutos × (1 + merma_pct ÷ 100) × factor_calibracion
```

Las dos divisiones del encaje se hacen con **aritmética entera sobre
milímetros**, nunca con `floor()` sobre decimales: hay 169 combinaciones
de medidas realistas en las que `floor()` devuelve un resultado
equivocado y sobreestima esa pieza en un 20 %. Ver
[docs/hallazgo_precision.md](docs/hallazgo_precision.md).

El comportamiento que hace interesante al sistema es **no lineal**:
cuando el ancho de una pieza cruza el punto en que ya solo cabe una vez
por fila, el consumo de esa pieza se duplica de golpe.

En el configurador esos puntos no se avisan con un mensaje: se dibujan
como **marcas fijas sobre el riel** de cada control, en la posición
exacta donde cada pieza deja de caber, y con una marca distinta por
talla. El usuario ve el borde antes de cruzarlo. Un mensaje que aparece
de golpe se lee como error; una marca que lleva ahí desde el principio se
lee como información.

Al mover un control, lo que cambia al instante son los **metros de
tela**; el costo se actualiza después. El consumo es la causa y es
barato de calcular; el costo es la consecuencia y es ruidoso — ver el
precio saltando mientras se arrastra un control invita a jugar con el
número en vez de diseñar la prenda.

---

## Estado de construcción

| Fase | Contenido | Estado |
|---|---|---|
| 0 | Estructura, esquema, semillas, conexión | Completada |
| 1 | Motor de consumo aislado, probado en CLI | Completada · 69 comprobaciones |
| 2 | Motor de costos y motor de calibración, probados en CLI | Completada · 86 comprobaciones |
| 3 | Autenticación, insumos con precio propio y CRUD de referencias | Completada · 60 comprobaciones |
| 4 | Configurador con recálculo en vivo y umbrales en el riel | Completada · 40 comprobaciones |
| 5 | Resultados: curva de escala, costo por talla e inversión | Completada · 105 comprobaciones |
| 6 | Ficha en PDF y enlace público con token | Completada · 25 comprobaciones |
| 7 | Registro de producción, consumo real y calibración | Completada · 52 comprobaciones |

Las decisiones de diseño y las correcciones al brief original están en
[docs/decisiones.md](docs/decisiones.md). El análisis del error de
precisión de punto flotante que habría falseado el motor está en
[docs/hallazgo_precision.md](docs/hallazgo_precision.md).

---

## De dónde salen los precios

El catálogo de insumos es compartido y sirve de punto de partida. Cuando
una marca corrige un precio, ese valor es **solo suyo**: se guarda en
`marca_insumos` y el catálogo no cambia. Lo que no corrige se hereda, y
la interfaz lo marca como **estimado**.

No es una comodidad: si una marca registra el consumo real de sus
producciones pero costea con precios de otro, el histórico deja de medir
su realidad y la calibración —el diferenciador del proyecto— se vuelve
ruido. Por eso `ResultadoCosto::proporcionEstimada()` declara qué parte
del costo todavía es prestada.

---

## La ficha técnica y el enlace del taller

Cada emisión **congela** las medidas, la tela y la curva en un snapshot
JSON, con su propio token. Si la marca cambia algo después, el taller que
ya tiene el enlace sigue viendo exactamente lo que cotizó: los cambios
exigen una versión nueva. Una ficha que cambia sola no es un documento.

La ficha lleva especificaciones y cantidades. **No lleva precios**: va al
taller para que cotice, no es un extracto de la estructura de costos.

El **PDF** está pensado para fotocopia, no para pantalla: negro sobre
blanco, sin fondos ni gradientes, jerarquía por peso, reglas y
espaciado. Que Dompdf no soporte flex ni grid deja de ser un obstáculo —
una ficha es tabular y las tablas son la maquetación correcta.

El **enlace público** es un documento autónomo: CSS embebido, cero
JavaScript, cero fuentes externas, cero imágenes. **9,7 KB en 34 ms.** Lo
abre un taller con datos móviles en un celular viejo; si tarda, cierra la
pestaña y llama por WhatsApp.

---

## Cómo se calcula el precio de venta

```
precio = costo ÷ (1 − margen)
```

Margen sobre **precio de venta**, un solo número. No se ofrece markup:
un markup del 60 % suena a 60 % de ganancia y deja 37,5 %. Ese
malentendido es el que hace que una marca venda por debajo de lo que
cree — que es el problema que este sistema existe para resolver.

---

## Fuera de alcance

Marketplace, chat interno, pasarela de pagos, app nativa, ranking de
proveedores, login para talleres, multi-idioma y panel de administración
elaborado. Los campos `es_patrocinado` y `trabajos_completados` existen
en la base de datos pero no tienen funcionalidad asociada.

---

## El ciclo cerrado

Es lo único que TRAZO tiene y no tiene el software de costeo del mercado.

```
TRAZO estima  →  el taller produce  →  alguien escribe un número
                                              ↓
              la siguiente estimación sale corregida
```

El factor se calcula como `consumo_real ÷ consumo_estimado_BASE`, contra
el estimado **sin calibrar**. Si se midiera contra el ya corregido, cada
factor se compondría sobre el anterior y el promedio volvería a 1,0: el
sistema desaprendería sin que nada fallara.

No se aplica ningún ajuste hasta tener **dos producciones**: una sola no
distingue una tendencia de un accidente. Y cuando las muestras están
dispersas, el sistema no ajusta — avisa de que las producciones no son
comparables y enlaza a las dos concretas, con su taller.

**El riesgo real no es técnico.** Si registrar el consumo real cuesta
trabajo, no se registra, y sin ese dato nada de lo anterior sirve. Por eso
la pantalla de cierre pide **un número por tela**, precargado con el
estimado, con todo lo demás plegado — y se abre por un enlace propio, sin
cuenta, que pesa 5 KB. Si la estimación acertó, cerrar una producción es
pulsar un botón.

---

## El eje del escalón

Es lo que hace que el argumento del proyecto se **vea** en la puerta de
entrada en vez de leerse.

Las cuatro opciones de corte no son categorías: son **48, 52, 56 y 60 cm**
de ancho de pecho. Puestas sobre una regla, debajo se dibuja el punto exacto
donde cada talla deja de caber a lo ancho del rollo.

```
                          XL    L   ●M      S
   ────○─────────○─────────┼────┼───●┼──────┼──○────
    Ajustada  Normal          Holgada        Oversize
     48 cm     52 cm           56 cm          60 cm
```

**Al cambiar de tela, los puntos no se mueven y las marcas sí.** En un rollo
de 1,50 m solo cruzan la M y la S, antes de la primera opción. En uno de
1,20 m cruzan las cuatro tallas, justo en medio de la decisión. Ninguna tabla
de recargos puede animar eso, porque en una tabla no hay nada que mover.

Dos decisiones de fondo en `src/Servicio/EjeEscalon.php`:

1. **El umbral no depende de la talla: la talla lo desplaza.** Es una
   propiedad de la fórmula de la pieza y del ancho del rollo. Si la XL suma
   6 cm al pecho, alcanza el mismo límite 6 cm antes en la escala que el
   usuario toca. Por eso basta **una** llamada a `umbralesDeMedida()` y
   restar el delta de cada talla, en vez de una llamada por talla.

2. **Las insignias hablan de tela, no de pesos.** El consumo es la causa y es
   barato de calcular; el costo es la consecuencia y es ruidoso. Pedirle el
   costo a las cuatro opciones dispararía cuatro costeos completos con su
   curva de escala detrás; así son dieciséis trazos de aritmética entera.
   La página sigue respondiendo en menos de 80 ms.

El servicio **no toca ningún motor**. Solo los usa. Y
`cli/pruebas_escalon.php` comprueba en cada ejecución que lo que dice la
pantalla coincida con lo que devuelve `Disenador::calcular()`.

---

## La agenda de talleres

Cierra D-10. Hasta la fase D, `producciones.taller_id` quedaba **siempre en
NULL** porque no existía forma de crear un taller: el nombre viajaba como
texto libre dentro de la columna `notas`, y por eso la pantalla de dispersión
no podía enlazar a nada.

Ahora cada producción puede apuntar a un taller de verdad. Cuando dos
producciones no cuadran, el sistema puede decir **en cuál de los dos talleres
pasó**, que es lo que D-18 exige.

**Aquí no hay estrellas ni reseñas.** La puntualidad no se pregunta: sale de
comparar la fecha pactada con la de entrega. Y con menos de dos entregas no se
dice nada — una entrega no distingue una costumbre de una casualidad, que es
la misma regla que gobierna la calibración.

Las columnas `es_patrocinado` y `trabajos_completados` siguen sin uso, por
D-10. `RepositorioTalleres` no las lee ni las escribe: una insignia
«Recomendado» respaldada por una columna llamada `es_patrocinado` sería
publicidad disfrazada de consejo.

Un taller con producciones **no se puede borrar**. Si desapareciera, el
histórico dejaría de decir dónde se hizo cada una.

## El tablero

Entrar con sesión llevaba a la lista de referencias, que es un archivador y no
un punto de entrada. Ahora lleva a `?r=panel`, y lo primero que aparece es lo
único que caduca: **las producciones cuya fecha pactada ya pasó**. Cada una es
un dato de consumo real que todavía no entró.

Ningún dato del tablero necesitó una consulta nueva.
