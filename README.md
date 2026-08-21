# MOLDE

**Software de costeo para confección.** Proyecto formativo del SENA —
Tecnólogo en Análisis y Desarrollo de Software.

Calcula cuánto cuesta producir una prenda **trazando las piezas sobre el
ancho real del rollo**, no sumando recargos de una tabla. Genera la ficha
técnica para el taller, y —lo que lo separa de cualquier otra calculadora de
costeo— **captura el consumo real de la producción y corrige sus estimaciones
futuras con ese histórico**.

> La carpeta se llama `trazo` porque ese era el nombre de trabajo.

---

## El hallazgo que sostiene el proyecto

El costo de una prenda **no sube en línea recta: sube a escalones.**

Una pieza cabe cierto número de veces a lo ancho del rollo. Cuando crece lo
suficiente para caber una vez menos, el consumo de esa pieza salta de golpe. Y
dónde cae ese salto **lo decide el ancho del rollo, no el diseño**.

El mismo cambio —pasar una camiseta de normal a oversize— cuesta esto:

| | Rollo de 1,50 m | Rollo de 1,20 m |
|---|---|---|
| Tela adicional | **+2,1 %** | **+80,7 %** |

Treinta y ocho veces más caro por el mismo cambio de diseño.

Los configuradores del mercado (Zakeke, PrintXpand, Konfiwear, DesignO) cobran
ese cambio con un recargo fijo: el mismo número para los dos casos. No se
equivocan por poco — no están calculando lo mismo.

Consecuencia práctica: **las tallas grandes cruzan el escalón antes que las
pequeñas.** Un lote de 50 vendido todo al mismo precio deja de ganar
**$218.517**, porque las grandes se venden por debajo de su costo y las
pequeñas pagan la diferencia.

Las tres cifras se recalculan con
[`cli/verificar_cifras.php`](cli/verificar_cifras.php), cada una contra su
origen: el salto sale del diseñador público y la pérdida de una referencia
guardada. La verificación completa está en
[docs/verificacion_cifras.md](docs/verificacion_cifras.md).

---

## El eje del escalón

Es lo que hace que ese argumento se **vea** en la puerta de entrada en vez de
leerse.

Las cuatro opciones de corte no son categorías: son **48, 52, 56 y 60 cm** de
ancho de pecho. Puestas sobre una regla, debajo se dibuja el punto exacto donde
cada talla deja de caber a lo ancho del rollo.

```
   rollo de 1,50 m                    rollo de 1,20 m
        M  S                              XL   L  M   S
   ──┼──┼──○────○────●────○──      ──○────○──┼──┼●─┼───┼──○──
     Ajustada Normal Holgada Oversize    Ajustada Normal Holgada Oversize
```

**Al cambiar de tela los puntos no se mueven y las marcas sí.** Con 1,50 m solo
cruzan la M y la S, antes de la primera opción. Con 1,20 m cruzan las cuatro,
justo en medio de la decisión. Ninguna tabla de recargos puede animar eso,
porque en una tabla no hay nada que mover.

Y un hoodie tiene sus propias coordenadas —56, 60, 64 y 68 cm— sobre el rollo
de felpa de 1,80 m. El eje es el mismo componente; la prenda decide qué mide.

Dos decisiones de fondo en [`src/Servicio/EjeEscalon.php`](src/Servicio/EjeEscalon.php):

1. **El umbral no depende de la talla: la talla lo desplaza.** Es una propiedad
   de la fórmula de la pieza y del ancho del rollo. Si la XL suma 6 cm al
   pecho, alcanza el mismo límite 6 cm antes en la escala que toca el usuario.
   Por eso basta **una** llamada a `umbralesDeMedida()` y restar el delta de
   cada talla, en vez de una llamada por talla.

2. **Las insignias hablan de tela, no de pesos.** El consumo es la causa y es
   barato de calcular; el costo es la consecuencia y es ruidoso. Pedirle el
   costo a las cuatro opciones dispararía cuatro costeos completos con su curva
   de escala detrás; así son dieciséis trazos de aritmética entera. La página
   responde en menos de 80 ms.

El servicio **no toca ningún motor**: solo los usa.

---

## Stack

PHP 8.2 orientado a objetos **sin framework**, HTML/CSS/JS vanilla **sin build
step**, MariaDB 10.4, Dompdf. Autoload PSR-4, front controller único,
enrutamiento por `?r=` para no depender de `mod_rewrite`.

No es minimalismo por gusto: es un proyecto formativo que hay que sustentar
línea por línea ante un jurado. Todo lo que hace el sistema está escrito en el
repositorio.

```
src/
├── Nucleo/        Base de datos, sesión, CSRF, enrutador, vistas
├── Motor/         Consumo, costos y calibración — aritmética pura, sin BD
├── Dominio/       Insumo resuelto contra los precios de la marca
├── Servicio/      Contexto, diseñador, eje del escalón, ficha, calibración
├── Repositorio/   Acceso a datos, siempre acotado por marca
└── Controlador/   Auth, panel, referencias, insumos, talleres, fichas, producciones
```

---

## Instalación

Requiere XAMPP con PHP 8.1+ y MariaDB 10.4.

```
git clone https://github.com/<usuario>/proyecto-sena-adso.git trazo
cd trazo

C:\xampp\php\php.exe C:\xampp\php\composer.phar install
copy config\config.example.php config\config.php

C:\xampp\mysql\bin\mysql.exe -u root < sql\00_crear_bd.sql
C:\xampp\mysql\bin\mysql.exe -u root trazo < sql\01_esquema.sql
C:\xampp\mysql\bin\mysql.exe -u root trazo < sql\02_semillas.sql
```

El proyecto tiene que vivir en `C:\xampp\htdocs\trazo`. Abrir
`http://localhost/trazo/publico/`: sin sesión cae en el **diseñador público**;
con sesión, en el tablero de la marca.

Usuario de prueba: `demo@trazo.local` / `trazo1234`

### Seguridad de la instalación

Los `.htaccess` de `config/`, `cli/`, `sql/`, `docs/`, `src/`, `vistas/`,
`marca/`, `almacenamiento/` y `vendor/` niegan el acceso por HTTP. **Sin
ellos**, `config.php` con las credenciales y las suites de `cli/` —que
ejecutan contra la base de datos— quedan alcanzables desde el navegador.

---

## Pruebas

**460 comprobaciones en 10 suites**, sin dependencias de testing: son scripts
CLI que imprimen lo que comprueban y por qué.

```
C:\xampp\php\php.exe cli\verificar_instalacion.php
C:\xampp\php\php.exe cli\pruebas_consumo.php        69
C:\xampp\php\php.exe cli\pruebas_costos.php        105
C:\xampp\php\php.exe cli\pruebas_umbrales.php       40
C:\xampp\php\php.exe cli\pruebas_crud.php           60
C:\xampp\php\php.exe cli\pruebas_ficha.php          25
C:\xampp\php\php.exe cli\pruebas_produccion.php     55
C:\xampp\php\php.exe cli\pruebas_disenador.php      18
C:\xampp\php\php.exe cli\pruebas_escalon.php        53
C:\xampp\php\php.exe cli\pruebas_talleres.php       35
```

Las que tocan datos corren dentro de una transacción que se revierte al final:
se pueden ejecutar tantas veces como haga falta sin dejar basura.

Lo que comprueban no es que el SQL «funcione», sino las reglas que **si se
rompen no dan error visible**: el aislamiento entre marcas, que el factor de
calibración se mida contra el estimado sin calibrar, que cerrar una producción
con una nota no borre el nombre del taller.

---

## Cómo funciona el motor de consumo

Cada tipo de prenda declara sus piezas y cómo se derivan de las medidas. Cada
eje se evalúa como `medida × factor + holgura`. Para cada rol de tela, y talla
por talla dentro del lote:

```
ancho_util      = ancho_tela − orillo
piezas_por_fila = ancho_util ÷ ancho_pieza        → 0 significa que no cabe
filas           = ⌈total_piezas_de_esa_talla ÷ piezas_por_fila⌉
largo           = filas × alto_pieza

metros_brutos   = (Σ largo ÷ 100) ÷ eficiencia_corte
metros_finales  = metros_brutos × (1 + merma_pct ÷ 100) × factor_calibracion
```

Las dos divisiones del encaje se hacen con **aritmética entera sobre
milímetros**, nunca con `floor()` sobre decimales: hay 169 combinaciones de
medidas realistas en las que `floor()` devuelve un resultado equivocado y
sobreestima esa pieza en un 20 %. El análisis está en
[docs/hallazgo_precision.md](docs/hallazgo_precision.md).

> No hubo que programar el escalón. Hubo que **no promediarlo**.

---

## El ciclo cerrado

Es lo único que MOLDE tiene y no tiene el software de costeo del mercado.

```
MOLDE estima  →  el taller produce  →  alguien escribe un número
                                              ↓
              la siguiente estimación sale corregida
```

El factor se calcula como `consumo_real ÷ consumo_estimado_BASE`, contra el
estimado **sin calibrar**. Si se midiera contra el ya corregido, cada factor se
compondría sobre el anterior y el promedio volvería a 1,0: el sistema
desaprendería sin que nada fallara.

No se aplica ningún ajuste hasta tener **dos producciones**: una sola no
distingue una tendencia de un accidente. Y cuando las muestras están dispersas,
el sistema no ajusta — avisa de que las producciones no son comparables y
enlaza a las dos concretas, con su taller.

**El riesgo real no es técnico.** Si registrar el consumo real cuesta trabajo,
no se registra, y sin ese dato nada de lo anterior sirve. Por eso la pantalla
de cierre pide **un número por tela**, precargado con el estimado, con todo lo
demás plegado, y se abre por un enlace propio sin cuenta que pesa 5 KB. Si la
estimación acertó, cerrar una producción es pulsar un botón.

---

## Las superficies del taller

Tres pantallas no se parecen al resto del sistema, y tienen que seguir sin
parecerse.

| Superficie | Peso | Carga |
|---|---|---|
| Enlace público de la ficha | **9,7 KB** | 34 ms |
| Cierre de producción | **5 KB** | 33 ms |

CSS embebido, cero JavaScript, cero fuentes de marca, cero imágenes. Las abre
un taller con datos móviles en un teléfono viejo. Si tardan, cierra la pestaña
y llama por WhatsApp — y entonces el dato no entra al sistema.

La ficha **no lleva precios**: va al taller para que cotice, no es un extracto
de la estructura de costos. Cada emisión **congela** medidas, tela y curva en
un snapshot con su propio token: si la marca cambia algo después, el taller que
ya tiene el enlace sigue viendo lo que cotizó. Una ficha que cambia sola no es
un documento.

El PDF está pensado para **fotocopia**, no para pantalla: negro sobre blanco,
jerarquía por peso, reglas y espaciado. Que Dompdf no soporte flex ni grid deja
de ser un obstáculo — una ficha es tabular, y las tablas son la maquetación
correcta.

---

## De dónde salen los precios

El catálogo de insumos es compartido y sirve de punto de partida. Cuando una
marca corrige un precio, ese valor es **solo suyo**: se guarda en
`marca_insumos` y el catálogo no cambia. Lo que no corrige se hereda, y la
interfaz lo marca como **estimado**.

No es una comodidad: si una marca registra el consumo real de sus producciones
pero costea con precios de otro, el histórico deja de medir su realidad y la
calibración se vuelve ruido. Por eso `ResultadoCosto::proporcionEstimada()`
declara qué parte del costo todavía es prestada.

**Los precios del repositorio son referencias del mercado de Medellín, no
cotizaciones.** Hay que llamar a proveedores: la guía está en
[docs/proveedores.md](docs/proveedores.md).

### El precio de venta

```
precio = costo ÷ (1 − margen)
```

Margen sobre **precio de venta**, un solo número. No se ofrece markup: un
markup del 60 % suena a 60 % de ganancia y deja 37,5 %. Ese malentendido es el
que hace que una marca venda por debajo de lo que cree — que es el problema que
este sistema existe para resolver.

---

## La agenda de talleres

Cada producción puede apuntar a un taller de verdad, así que cuando dos
producciones no cuadran el sistema puede decir **en cuál de los dos talleres
pasó**.

**Aquí no hay estrellas ni reseñas.** La puntualidad no se pregunta: sale de
comparar la fecha pactada con la de entrega. Y con menos de dos entregas no se
dice nada — una entrega no distingue una costumbre de una casualidad, que es la
misma regla que gobierna la calibración.

Las columnas `es_patrocinado` y `trabajos_completados` existen en el esquema y
**siguen sin uso**. `RepositorioTalleres` no las lee ni las escribe: una
insignia «Recomendado» respaldada por una columna llamada `es_patrocinado`
sería publicidad disfrazada de consejo.

Un taller con producciones **no se puede borrar**. Si desapareciera, el
histórico dejaría de decir dónde se hizo cada una.

---

## Estado

| Fase | Contenido | Comprobaciones |
|---|---|---|
| 0 | Estructura, esquema, semillas, conexión | — |
| 1 | Motor de consumo, aislado y probado en CLI | 69 |
| 2 | Motores de costos y de calibración | 105 |
| 3 | Autenticación, precios propios y CRUD de referencias | 60 |
| 4 | Configurador con recálculo en vivo y umbrales en el riel | 40 |
| 5 | Resultados: curva de escala, costo por talla, inversión | — |
| 6 | Ficha en PDF y enlace público con token | 25 |
| 7 | Producción, consumo real y calibración | 55 |
| — | Diseñador público | 18 |
| A | Sistema de marca aplicado y cierre del docroot | — |
| B | El eje del escalón en la puerta de entrada | 34 |
| D | Tablero, agenda de talleres y cierre de D-10 | 35 |
| C | El hoodie: dos telas sobre dos rollos distintos | 19 |

**Pendiente:** el pedido con anticipo por pasarela en sandbox, que es el
punto 8 del informe del SENA.

Las decisiones de diseño y las correcciones al brief original están en
[docs/decisiones.md](docs/decisiones.md).

---

## Marca

La identidad está en [`marca/`](marca): ocho SVG, el manual de marca y el
análisis de la interfaz. El símbolo —una M construida con dos piezas de
patronaje— se obtuvo **trazando el bitmap original** con seguimiento de
contorno Moore-neighbour y simplificación Douglas-Peucker, no redibujándolo. El
trazador está en [`marca/trazador/`](marca/trazador) y sirve para cualquier
logotipo.

---

## Licencia

Proyecto formativo. Sin licencia declarada por ahora: si quieres usar algo,
escríbeme.

---

## El hoodie: dos telas, dos rollos

Hasta la fase C el tipo de prenda estaba **quemado en el código**:
`Disenador` llamaba a `tipoPrenda(1)`, `medidasBase(1)`, `piezas(1)` y
`deltasPorTalla(1)`. Solo existía la camiseta.

Ahora cada prenda declara en `config/disenador.php` con qué tipo del catálogo
se corresponde, **qué preguntas se le hacen** y qué roles de tela lleva sin
preguntar:

| | Camiseta | Hoodie |
|---|---|---|
| Preguntas | corte, largo, **manga**, bolsillo, decoración, tela | corte, largo, bolsillo, decoración, tela |
| Telas que se ofrecen | jersey de 1,50 m o de 1,20 m | felpa de 1,80 m |
| Telas que trae sin preguntar | — | **rib de 0,90 m** en puños y pretina |
| Ancho de pecho | 48 / 52 / 56 / 60 cm | 56 / 60 / 64 / 68 cm |
| Costo por unidad, 50 u | $17.158 | $46.188 |

**El rib no se elige: viene con la prenda.** Pero se traza sobre su propio
rollo, la mitad de ancho que la felpa, así que aporta sus propios metros:
77,94 m de felpa más 16,98 m de rib para un lote de 50.

Un hoodie no pregunta por la manga porque siempre es de manga larga, y un
hoodie holgado no mide lo mismo que una camiseta holgada. Por eso
`sanear()` resuelve la prenda **primero**: de ella depende qué preguntas
existen. Pedir un hoodie con manga de camiseta no es un error que haya que
reportar — es una opción que no existe.
