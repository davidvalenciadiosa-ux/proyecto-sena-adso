# TRAZO — Registro de decisiones

Este documento existe para poder sustentar el proyecto. Cada decisión
dice qué se decidió, por qué, y qué alternativa se descartó.

---

## D-01 · El trazo se calcula por talla dentro del lote

**Decisión.** El motor de consumo agrupa las piezas de una misma talla y
las anida a lo largo del rollo. No calcula una prenda aislada.

**Por qué.** Si el trazo se calcula prenda por prenda, `ceil(1/2)` y
`ceil(1/1)` valen ambos 1: se reserva ancho para dos delanteros pero solo
existe uno, y el sobrante se pierde. Contrastado contra una ficha técnica
real de producción (hoodie en felpa francesa, consumo de referencia
1,10 m en talla M), las dos lecturas dan:

| Ámbito del trazo | Resultado | Diferencia |
|---|---|---|
| Por prenda aislada | 2,29 m | +108 % |
| Por talla dentro del lote | 1,08 m | −2 % |

Además, con el trazo por prenda el aviso de umbral de ancho de tela
nunca se dispararía en las piezas de cuerpo, porque el consumo sería
idéntico antes y después del salto.

**Descartado.** Un solo tendido mezclando todas las tallas. Es lo que
hace la industria y daría un número aún más ajustado, pero rompe la
salida «consumo estimado por talla» y con ella la curva de escala.

**Sesgo conocido.** Agrupar por talla es conservador: estima algo por
encima del tendido real que mezcla tallas. Se declara a propósito —
quedarse corto de tela es peor que sobrar.

---

## D-02 · Una sola variable absorbe el error empírico

**Decisión.** El error se corrige con el **factor de calibración**.
La `eficiencia_corte` queda como constante documentada del modelo
geométrico (0,85) y la `merma_pct` pasa a ser reserva declarada por el
usuario, no un comodín de ajuste.

**Por qué.** Los tres modelan el mismo fenómeno de forma multiplicativa.
Si el usuario sube la merma porque su taller desperdicia, la calibración
detectará que ahora sobra tela y bajará el factor: los dos ajustes se
pelean y el sistema oscila sin converger.

---

## D-03 · Se guardan estimado base, factor y estimado final por separado

**Decisión.** `variante_consumos` y `produccion_consumos` guardan
`consumo_estimado_base_m`, `factor_aplicado` y `consumo_estimado_m`. El
factor de una producción siempre se calcula como **real / base**, nunca
real / final.

**Por qué.** Si solo se guardara el estimado final (que ya venía
calibrado), el siguiente factor se mediría contra una línea base móvil.
Los factores se compondrían unos sobre otros y el promedio terminaría
convergiendo a 1,0, borrando exactamente lo que el sistema había
aprendido.

---

## D-04 · El consumo real se captura por tela, no por lote

**Decisión.** `produccion_consumos` guarda un consumo real por cada rol
de tela.

**Por qué.** Un hoodie usa felpa en el cuerpo y rib en puños y pretina.
Un solo número mezclaría ambas y el factor resultante no tendría
significado físico. `producciones.consumo_real_m` se conserva como
resumen agregado, pero la calibración usa el detalle.

---

## D-05 · `referencias.tela_id` se sustituye por `referencia_telas`

**Decisión.** Cada pieza declara un rol de tela (`principal`, `rib`,
`forro`, `contraste`) y la referencia resuelve qué insumo cumple cada
rol. El motor ejecuta un trazo independiente por rol.

**Por qué.** Un campo `tela_id` singular no puede representar un hoodie.
Y cada tela tiene su propio ancho de rollo, así que ni siquiera se
pueden sumar en el mismo trazo.

---

## D-06 · `piezas` es JSON estructurado, nunca una fórmula en texto

**Decisión.** Cada eje de cada pieza se declara como
`{"medida": ..., "factor": ..., "holgura_cm": ...}` y se evalúa como
`medidas[medida] * factor + holgura_cm`.

**Por qué.** Dos razones:

1. **Seguridad.** Evaluar una cadena de texto con `eval()` sobre un
   campo editable es ejecución de código arbitrario.
2. **Funcionalidad.** El aviso de umbral necesita *invertir* la fórmula
   («¿con qué ancho de pecho deja de caber la pieza?»). Con una
   estructura es aritmética directa; con una cadena de texto es
   intratable.

---

## D-07 · El escalado es una tabla por talla, no un incremento fijo

**Decisión.** `tipo_prenda_escalado` guarda una fila por talla con los
deltas de cada medida respecto de la talla base.

**Por qué.** El escalado real no es uniforme. En una ficha técnica de
producción verificada, el pecho sube +3 cm constante mientras el largo
sube +2 en una talla y +2,5 en la siguiente. Un único incremento por
medida no puede representar eso.

---

## D-08 · Los insumos se pueden vender por kilo

**Decisión.** `insumos.unidad_venta` distingue metro, kilo, unidad y
lote. Para las telas vendidas por kilo se guarda `gramaje_g_m2` y el
motor de costos convierte:

```
kg = metros × (ancho_tela_cm / 100) × (gramaje_g_m2 / 1000)
```

**Por qué.** En Medellín la tela de punto —jersey, felpa, rib, las tres
familias que usan las prendas del catálogo— se comercializa por kilo. Sin
esta conversión el usuario tendría que hacer a mano justamente la cuenta
que TRAZO existe para eliminar.

---

## D-09 · Los JSON no se consultan desde SQL

**Decisión.** Los campos JSON se declaran `LONGTEXT`, se leen completos y
se decodifican en PHP.

**Por qué.** XAMPP distribuye **MariaDB 10.4**, no MySQL 8. En MariaDB el
tipo `JSON` es un alias de `LONGTEXT` y `JSON_TABLE` no existe. Tratando
los JSON como texto opaco, el mismo esquema corre sin cambios en ambos
motores.

---

## D-10 · Se separan proveedores y talleres

**Decisión.** `proveedores` vende insumos; `talleres` presta el servicio
de confección. Son tablas distintas.

**Por qué.** Solo el taller tiene historial de puntualidad
(`fecha_pactada` vs `fecha_entregada`), y el brief exige que el nombre
del taller sea agregable. Con texto libre —«Confecciones López» frente a
«confecciones lopez»— no hay histórico posible.

Los campos `es_patrocinado` y `trabajos_completados` quedan creados pero
**sin funcionalidad asociada**: son fase futura, fuera de alcance.

---

## D-11 · La ficha congela un snapshot

**Decisión.** `fichas.snapshot` guarda en JSON el costeo completo al
momento de emitir la ficha.

**Por qué.** Si mañana cambia el precio de la tela o una medida, el PDF
ya entregado y el enlace que el taller tiene abierto mostrarían números
distintos a los cotizados. `fichas.revocada_en` permite además invalidar
un enlace filtrado sin borrar el histórico.

---

## D-12 · Cada observación de calibración se conserva, sin tabla aparte

**Decisión.** Cada fila de `produccion_consumos` con `consumo_real_m`
diligenciado **es** una observación de calibración: el factor observado
es `consumo_real_m / consumo_estimado_base_m`. Se añaden dos columnas,
`incluida_en_calibracion` y `motivo_exclusion`, para descartar valores
atípicos sin perderlos.

**Por qué.** Permite auditar de dónde salió el factor —indispensable para
sustentar el proyecto—, recalcular todo si se corrige un dato mal
digitado, y proteger el histórico de un `consumo_real` mal tecleado.

**Descartado.** Una tabla `calibracion_observaciones` aparte. Habría
duplicado `consumo_base` y `consumo_real`, que ya viven en
`produccion_consumos`, para aportar únicamente dos columnas.

---

## D-13 · Las constantes del modelo no viven en la base de datos

**Decisión.** El orillo, la eficiencia de corte por defecto, la
proximidad del umbral y la política de calibración están en
`config/parametros.php`, no en una tabla.

**Por qué.** No son datos de la aplicación sino decisiones de diseño: no
se editan desde ninguna pantalla y no cambian entre una referencia y
otra. Una tabla obligaría a pagar una consulta en cada cálculo a cambio
de nada. El objetivo —que no haya números sueltos dentro de los motores—
lo cumple igual un archivo de configuración con nombres y comentarios.

**Descartado.** Una tabla `parametros_sistema`. El único argumento a su
favor era una pantalla de ajustes, y eso es «panel de administración
elaborado», explícitamente fuera de alcance.

---

## D-14 · El motor calcula en milímetros enteros

**Decisión.** Toda la aritmética de encaje (`piezas_por_fila`, `filas`)
usa `intdiv()` sobre milímetros enteros, nunca `floor()` sobre flotantes.

**Por qué.** No es una precaución teórica. Recorriendo los anchos
realistas de tela (80–198 cm) y de pieza (15–90 cm) con un decimal, hay
**169 combinaciones** donde `floor()` da un resultado distinto al
correcto. Ejemplo: con 91,8 cm útiles y una pieza de 15,3 cm,
`floor(91.8 / 15.3)` devuelve 5 porque la división da 5,99999999999999911;
la respuesta correcta es 6. Ese error mete una fila de más y sobreestima
esa pieza en un 20 %.

Está cubierto por una prueba de regresión en `cli/pruebas_consumo.php`.
El análisis completo, con la tabla de casos y las consecuencias sobre el
cálculo, está en [hallazgo_precision.md](hallazgo_precision.md).

---

## D-15 · Precio de venta por margen sobre precio, nunca markup

**Decisión.** Un solo número, rotulado «margen»:

```
precio = costo ÷ (1 − margen)
```

**Por qué.** Es la definición que usa el usuario cuando piensa «de cada
$100 que me entran, ¿cuánto me queda?». La alternativa —markup,
`costo × (1 + m)`— produce un número que *suena* igual y no lo es: un
markup del 60 % deja un margen real del **37,5 %**.

Ese malentendido es exactamente el mecanismo por el que una marca vende
por debajo de lo que cree, que es el problema que TRAZO existe para
resolver. Reproducirlo en la salida sería contradecir el propósito del
sistema.

**Descartado.** Mostrar ambos rotulados como *markup* y *margen*. Es
correcto matemáticamente y equivocado como producto: obliga al usuario
—una marca emergente sin formación financiera— a tomar una decisión
técnica que no está en condiciones de tomar, justo en la pantalla donde
define su precio. Dos números con dos etiquetas técnicas es el tipo de
fricción que hace cerrar la página.

La prueba `pruebas_costos.php` deja fijada la identidad que define la
fórmula: `(precio − costo) ÷ precio` tiene que dar exactamente el margen
pedido.

---

## D-16 · Las muestras atípicas se rechazan, no se recortan

**Decisión.** Una observación de calibración fuera del rango aceptable
`[0,70 – 1,50]` no se incorpora recortada al límite: se rechaza con un
mensaje que pide revisarla.

**Por qué.** Recortar en silencio metería un dato falso en el promedio y
lo daría por bueno. Un factor de 5,0 casi nunca es un taller que gastó
cinco veces la tela: es un cero de más al digitar. Lo que corresponde es
que una persona lo mire, no que el sistema lo disimule. Si el dato
resulta ser cierto, se marca como excluido —queda en el histórico, con
su motivo— y `MotorCalibracion::recalcular()` reconstruye el promedio
sin él.

El recorte final sobre el promedio se conserva como red de seguridad,
pero es matemáticamente redundante: si toda muestra incorporada está
dentro del rango, el promedio también lo está.

---

## Correcciones al brief original

Detectadas durante el análisis y aplicadas al construir el esquema.

| # | Qué decía el brief | Qué se corrigió |
|---|---|---|
| C-01 | «Con ancho de pecho de 64 cm ya no caben 2 piezas en tela de 1,50 m» | Falso. Con 148 cm útiles y pieza de 66 cm, `floor(148/66) = 2`: sí caben. El umbral real está en pecho ≥ 73 cm. |
| C-02 | «El consumo sube 19%» | No es alcanzable. Cuando una pieza de cuerpo baja de 2 a 1 por fila, su longitud se duplica: el salto medido es ≈ +89 %. El porcentaje lo debe calcular el motor, nunca ir en texto fijo. |
| C-03 | Falta la tabla de cotizaciones | Se creó `cotizaciones`. El brief pide que el taller cotice desde el enlace público y no había dónde guardarlo. |
| C-04 | `trabajos_completados` exigido pero ausente del modelo | Se creó en `talleres`, sin funcionalidad. |
| C-05 | `tipos_prenda` sin dónde guardar el escalado | Se creó `tipo_prenda_escalado` (ver D-07). |
| C-06 | Faltaba `talla_base` en `referencias` | Añadido. Sin saber a qué talla corresponden las medidas, el escalado es incalculable. |
| C-07 | `por_unidad_con_minimo` y `montaje_mas_unidad` ignoran `cantidad_por_unidad` | Corregido en el diseño del motor de costos: la comparación es `unidades × cantidad_por_unidad` contra `minimo_compra`. Ejemplo: marquilla $380, mínimo 100, **2 por prenda**, lote de 60 → el brief daba $633; lo correcto son 120 marquillas = $760 por prenda. |
| C-08 | No existía un cobro por lote | Se añadió `tipo_cobro = 'por_lote'`. Un cono de hilo se compra una vez por lote, no por prenda. |
| C-09 | `merma_pct` sin unidad definida | Se define como **porcentaje** (10.00 = 10 %). El código divide entre 100 antes de operar. Sin esta regla el costeo se equivoca por un factor de 10. |
| C-10 | Faltaba `margen_objetivo` | Añadido a `referencias` como `margen_objetivo_pct`. |
| C-11 | Faltaban `composicion` en insumos y `especificacion` en procesos | Añadidos. La ficha técnica los exige explícitamente. |
| C-12 | `eficiencia_corte` era una constante escondida en el código | Es una columna de `referencias`, con valor por defecto en `parametros_sistema`. Auditable y sustentable. |
| C-13 | «Promedio móvil» no era implementable con el esquema propuesto | Se guardan `suma_factores`, `muestras`, `factor_min` y `factor_max`, más el histórico completo de observaciones. |

---

## Método de validación de los motores

**Decisión.** La prueba de correctitud es un **caso sintético** con
dimensiones elegidas para que toda la cadena dé números redondos y se
pueda verificar en una hoja de papel:

| Paso | Cuenta | Resultado |
|---|---|---|
| Cuerpo | 100 ÷ 50 = 2 por fila · 20 piezas · 10 filas × 60 cm | 600 cm |
| Manga | 100 ÷ 25 = 4 por fila · 20 piezas · 5 filas × 40 cm | 200 cm |
| Cuello | 100 ÷ 100 = 1 por fila · 10 piezas · 10 filas × 10 cm | 100 cm |
| Geométrico | suma | **9,00 m** |
| Brutos | 9,00 ÷ 0,90 | **10,00 m** |
| Base | 10,00 × 1,10 | **11,00 m** |
| Por prenda | 11,00 ÷ 10 | **1,10 m** |

**Por qué no se usa una ficha técnica real como prueba de correctitud.**
De una producción que aún no se ha hecho solo se tiene un consumo
*estimado*. Comparar una estimación contra otra estimación no demuestra
nada: si ambas están mal, coinciden igual. Las prendas del catálogo real
se usan al final del banco de pruebas como **verificación de sensatez**,
con rangos amplios: sirven para detectar que el motor devuelva un
disparate, no para validar que acierte.

Esa distinción es también la razón de ser de la fase 7: hasta que no
entre un consumo real medido en taller, el sistema no tiene contra qué
compararse. La calibración no es un añadido, es el único mecanismo de
validación empírica que el proyecto va a tener.

---

## D-17 · Catálogo compartido con precio propio de la marca

**Decisión.** El insumo semilla queda como referencia visible y la marca
sobrescribe solo los campos que sí conoce (`marca_insumos`). Cada columna
`NULL` significa «heredar del catálogo». Si la marca no sobrescribe nada,
costea con el catálogo y la interfaz marca esos valores como
**estimados**.

**Por qué no es opcional.** Sin precio propio, TRAZO cuesta con precios
de otro. Y hay un problema peor que la imprecisión: **rompe la
calibración**. Si el consumo real registrado viene de la producción de
esta marca pero el precio viene del catálogo semilla, el histórico deja
de medir su realidad y mezcla su taller con precios genéricos. La
calibración es el diferenciador del proyecto entero; alimentarla con
datos de dos orígenes distintos la convierte en ruido.

**Por qué sobrescritura y no copia.** Copiar el insumo obligaría a
declarar también el ancho y el gramaje, que no cambian. Con
sobrescritura por campo, la marca corrige el precio de la tela que sí
conoce y hereda el resto.

**Por qué no se obliga a cargarlo antes de usar el sistema.** Exigir
veinte precios antes de ver un número es lo que hace abandonar una
herramienta en la primera sesión. El usuario costea con las semillas, ve
el resultado, y corrige cuando quiera precisión. Cada corrección mejora
su costeo y no toca el catálogo de nadie más.

**Consecuencia en los motores: ninguna.** `MotorCostos` recibe objetos
`InsumoCosteable` y nunca supo de dónde salieron. La resolución
catálogo/propio ocurre en el repositorio. Lo único que se añadió es la
bandera `precioEsEstimado`, que se propaga al desglose para que
`ResultadoCosto::proporcionEstimada()` pueda declarar qué parte del costo
todavía es prestada.

---

## D-18 · La dispersión se investiga, no se ajusta

**Decisión.** Cuando las muestras de calibración están muy dispersas, el
motor no recomienda ajustar: avisa de que las producciones **no son
comparables entre sí**.

**Por qué.** Una dispersión grande casi nunca significa medición
imprecisa. Significa que las muestras vinieron de dos telas distintas,
dos talleres distintos, o dos formas de cortar. Promediar 0,80 y 1,36
para obtener 1,08 produce un número que no describe ninguna de las dos
producciones.

**Requisito pendiente para la fase 7.** La pantalla no puede limitarse a
mostrar el texto del aviso: tiene que **enlazar a las producciones
concretas** de donde salieron el mínimo y el máximo, con su taller y su
tela. El usuario tiene que poder ver la causa, no que se le informe un
síntoma. El dato ya está disponible: cada observación queda por
producción en `produccion_consumos`.

---

## D-19 · Las transacciones se anidan con un contador

**Decisión.** `BaseDatos::transaccion()` lleva un contador de
profundidad: solo la llamada más externa abre y confirma de verdad.

**Por qué.** PDO no soporta transacciones anidadas — un segundo
`beginTransaction()` lanza excepción. Pero registrar un usuario y
guardar una referencia ya son operaciones transaccionales por su cuenta,
y hace falta poder invocarlas dentro de una operación mayor. Salió a la
luz al escribir las pruebas de la fase 3, que envuelven todo en una
transacción para revertirla al final; sin el contador, cualquier código
futuro que combinara dos repositorios habría chocado igual.

---

## D-20 · El control de acceso vive en el enrutador

**Decisión.** Cada ruta declara si exige sesión, y el enrutador lo
comprueba antes de invocar al controlador.

**Por qué.** Sin framework no hay nada que lo imponga por debajo. Si la
comprobación estuviera repartida por los controladores, bastaría
olvidarla una vez para dejar una página abierta, y ese olvido no produce
ningún error visible.

Complementariamente, **toda** consulta de datos lleva `marca_id` en el
`WHERE`, incluso cuando ya se tiene el id del registro. Cambiar un número
en la URL no sirve para leer ni borrar lo de otra marca. Está cubierto
por pruebas explícitas en `cli/pruebas_crud.php`.

---

## D-21 · El recálculo en vivo es sobre el consumo, no sobre el costo

**Decisión.** Al mover un control, lo que cambia al instante son los
**metros de tela** (120 ms). El costo se actualiza después (700 ms), y
solo cuando el consumo ya respondió. Son dos endpoints distintos:
`api/consumo` no toca el motor de costos.

**Por qué.** Dos razones, y la segunda pesa más que la primera:

1. El consumo depende solo de geometría y ancho de rollo. El costo
   depende además de insumos, mínimos de compra y curva de tallas: es más
   pesado.
2. El costo es mucho más **ruidoso**. Ver el precio total saltando
   mientras se arrastra un control invita a jugar con el número en vez de
   diseñar la prenda.

El momento de aprendizaje que vale es el geométrico: que el usuario vea
que dos milímetros le agregan medio metro de tela. Esa intuición no la
tiene y ninguna otra herramienta se la da. **El costo es la consecuencia;
la geometría es la causa.** La interfaz refleja esa jerarquía: los metros
van arriba y en grande, el costo al lado y más pequeño.

Mientras el consumo recalcula, la cifra se atenúa apenas —no se vacía,
para que no parpadee. El costo sí se marca claramente como
desactualizado en cuanto se mueve algo: es peor leer un precio viejo que
no leer ninguno.

---

## D-22 · El umbral es un estado del control, no un mensaje

**Decisión.** Los umbrales se dibujan como **marcas fijas sobre el riel**
del control, en la posición exacta donde cada pieza deja de caber. Se
calculan una sola vez al cargar la página y no se mueven.

**Por qué.** Un mensaje que aparece y desaparece se lee como error: algo
se rompió, hice algo mal. Una marca que lleva ahí desde que cargó la
página se lee como información: ahí hay un borde. El usuario tiene que
**ver el borde antes de cruzarlo**, no enterarse después de haberlo
pisado.

Al acercarse no aparece nada nuevo: se **resalta la marca que ya
estaba**. Al cruzarla, cambia de color. Es un cambio de estado sobre un
elemento permanente, no la irrupción de un elemento nuevo.

**Capacidad de motor que exigió.** Hizo falta un método distinto del
aviso de la fase 1:

| Método | Pregunta que responde |
|---|---|
| `avisoDeUmbral()` | ¿estás cerca de un borde? |
| `umbralesDeMedida()` | ¿dónde están todos los bordes? |

No se calcula probando milímetro a milímetro: los umbrales son exactos.
Para que quepan `k` piezas por fila, la más ancha posible mide
`ancho_util ÷ k` (división entera). Basta recorrer los valores de `k` del
rango.

**Lo que el modelo hace visible y nadie podría intuir.** Un mismo umbral
cae en un punto distinto según la talla. En una camiseta oversize sobre
tela de 1,20 m, con el pecho en 58 cm, el riel muestra:

| Talla | Cruza en | Estado con el pecho en 58 cm |
|---|---|---|
| XL | 51,0 cm | ya cruzado |
| L | 54,0 cm | ya cruzado |
| M | 57,0 cm | ya cruzado |
| S | 60,0 cm | todavía no |

La XL cruza **nueve centímetros antes** que la S. Con un solo número en
pantalla eso es invisible; con cuatro marcas en el riel es obvio.

Y el efecto de cruzar uno, medido contra el servidor real: pasar el
pecho de 57,0 a **57,1 cm** —un milímetro— lleva el lote de 50 unidades
de 76,94 m a 96,61 m de tela, y la inversión de $875.462 a $1.000.095.

---

## D-23 · La curva de escala va arriba

**Decisión.** En la pantalla de resultados, la curva de escala aparece
**antes** del desglose por talla.

**Por qué.** Es lo único de toda la pantalla que le enseña algo nuevo a
alguien que ya cree saber cuánto cuesta su prenda. El desglose por talla
**confirma** lo que el usuario ya sospecha; la curva **revela** algo que
no sabía. Lo que revela va primero.

---

## D-24 · La curva se corta en la realidad del usuario

**Decisión.** Los puntos de la curva son relativos al lote actual —la
mitad, el lote, el doble y el triple— y no cifras fijas. Para ver más
lejos hay que pedirlo.

| Lote actual | Curva por defecto |
|---|---|
| 10 | 5 · **10** · 20 · 30 |
| 30 | 15 · **30** · 60 · 90 |
| 50 | 25 · **50** · 100 · 150 |
| 200 | 100 · **200** · 400 · 600 |

**Por qué.** Mostrarle a alguien que produce 30 unidades el costo a 200
es enseñarle un ahorro que no puede tomar: para llegar ahí necesita
capital, bodega y demanda que no tiene. El objetivo de la curva es que
decida mejor su **próxima** producción, no que se sienta pequeño.

Las cantidades se redondean a cifras que una persona diría en voz alta
—25, 50, 100— porque «un lote de 63 unidades» no es una decisión que
nadie tome.

---

## D-25 · El costo por talla se muestra contra la más barata

**Decisión.** La tabla de costo por talla lleva una columna con la
diferencia frente a la talla más barata del lote, y debajo el total de lo
que se pierde vendiendo todas las tallas al mismo precio.

**Por qué.** Que la M cueste $24.836 no dice nada sin referencia. Que
cueste **$5.945 más que la S** lo dice todo, porque esa es exactamente la
plata que se pierde vendiendo todas las tallas al mismo precio — que es
lo que hace absolutamente todo el mundo.

Sobre el lote de ejemplo (50 unidades, curva S15/M20/L10/XL5), la cifra
es **$218.517 por lote**. No es un número teórico: sale de que las tallas
grandes llevan más tela y de que cruzan antes los umbrales de ancho de
rollo.

En celular esta columna es la única que no se sacrifica: se ocultan
«Tela» y «Precio» antes que ella.

---

## D-26 · La ficha impresa no imita al tech pack de pantalla

**Decisión.** El PDF es negro sobre blanco, sin un solo fondo de color ni
gradiente. La jerarquía la dan **peso tipográfico, reglas horizontales y
espaciado**.

**Por qué.** Este documento no se ve en un monitor calibrado: se imprime,
se fotocopia y termina arrugado al lado de una máquina plana. En una
fotocopia un gris claro se convierte en ruido o desaparece, y en las dos
formas la información que dependía de él se pierde. Peso, reglas y
espaciado sobrevierten a cualquier fotocopiadora.

**Consecuencia sobre Dompdf.** Que no soporte flex ni grid deja de ser un
obstáculo. Una ficha técnica es tabular por naturaleza —medidas por
talla, insumos, curva— y las tablas son la maquetación correcta, no un
apaño para esquivar la herramienta.

**Detalles que salen de la misma lógica.** `isRemoteEnabled` en false: el
documento no puede traer nada de internet, ni una fuente ni una imagen.
El código de referencia y la versión van en el pie de **todas** las
páginas, porque en un taller las hojas se separan y una hoja suelta tiene
que poder identificarse sola.

**Lo que NO se persigue: que quepa en una hoja.** El número de páginas
depende de cuántos insumos y procesos tenga cada referencia; apretarla
para que quepa hoy produce un documento que se rompe con la siguiente. Lo
que sí se controla es dónde corta: ninguna tabla se parte y ningún título
queda huérfano al final de una hoja.

---

## D-27 · La ficha no lleva precios

**Decisión.** El snapshot incluye especificaciones y cantidades —medidas
por talla, tela con ancho y composición, insumos, procesos, curva y
metros de tela— y **ningún precio ni costo**. Hay una prueba que lo
verifica sobre el JSON serializado.

**Por qué.** Es un documento que va al taller para que cotice, no un
extracto de la estructura de costos de la marca. Mandar el costeo sería
regalar la posición negociadora.

---

## D-28 · El enlace público es un documento autónomo

**Decisión.** La vista pública no hereda de la plantilla de la
aplicación. Lleva el CSS embebido, cero JavaScript, cero fuentes
externas, cero imágenes y cero peticiones adicionales. Pesa **9,7 KB** y
responde en **34 ms**.

**Por qué.** La abre un taller satélite con datos móviles, en un celular
viejo, entre dos trabajos. Si tarda o le pide algo raro, cierra la
pestaña y escribe por WhatsApp preguntando — y entonces el enlace no
sirvió de nada. La plantilla de la aplicación traería una barra de
navegación y una hoja de estilos aparte, y ninguna de las dos le sirve a
quien solo viene a cotizar.

**Superficie de ataque.** Es lo único del sistema abierto a internet, así
que: token de 256 bits de `random_bytes()`, validación de forma antes de
tocar la base de datos, `noindex`, token CSRF en el formulario, trampa
para robots, y un tope de cotizaciones por hora y por IP. Un enlace
inválido, uno revocado y uno inventado responden exactamente igual:
distinguirlos le diría a quien prueba tokens cuándo acertó la forma.

---

## Pendientes de decisión (no bloquean la fase 1)

- **Margen objetivo:** ¿`costo × (1 + m)` o `costo / (1 − m)`? Con costo
  $20.000 y «40 %» dan $28.000 y $33.333. Se mostrarán ambos rotulados
  como *markup* y *margen* para que el usuario no confunda uno con otro.
- **Compra de tela:** si se redondea al alza a metro o kilo entero, y si
  el proveedor impone un mínimo de compra de tela.
- **Sentido de hilo y tela tubular:** el modelo actual no rota piezas y
  toma `ancho_tela_cm` como ancho útil de trabajo. Queda declarado como
  supuesto de la versión 1.

---

## D-29 · El registro del consumo real pide UN número

**Decisión.** La pantalla de cierre exige un solo dato por tela: metros
gastados. Viene **precargado con el estimado**. Unidades conformes,
defectos, fecha y notas son opcionales y van plegados.

**Por qué.** Es la decisión que determina si el proyecto vale. Si
registrar el consumo real toma más de diez segundos, no se registra; y
sin ese dato la calibración no existe y TRAZO es una calculadora más.
Todo lo demás del sistema —el trazo, los umbrales, la curva de escala—
depende de que ese número entre.

Precargar el estimado convierte el gesto en «corregir dos dígitos» en
vez de «digitar desde cero». Y si la estimación acertó, es pulsar un
botón.

**Defecto que solo apareció al probarlo.** El valor precargado salía
como `96,6` con coma decimal. Un `input[type=number]` solo acepta punto:
el navegador lo consideraba inválido y pintaba el campo **vacío** —
exactamente lo que el precargado existía para evitar. El texto explicativo
sigue usando coma, que es lo correcto para leerlo en español; el atributo
`value` usa punto. Son dos formatos distintos para dos propósitos
distintos y confundirlos anulaba la función.

---

## D-30 · La producción nace con su propio enlace

**Decisión.** Cada producción se crea con un `token_cierre` que abre
directamente el formulario de registro, sin sesión.

**Por qué.** El momento importa tanto como el formulario. La fecha
pactada ya está en el sistema: ese día se manda el enlace y solo hay que
escribir un número. Un dato que hay que acordarse de ir a registrar es un
dato que no se registra.

El panel además lista las producciones **vencidas** —abiertas cuya fecha
pactada ya pasó— para que el sistema se acuerde solo.

---

## D-31 · La calibración se reconstruye desde cero, siempre

**Decisión.** Al entrar una observación nueva no se actualiza el promedio
de forma incremental: se relee todo el histórico del par (tipo de prenda,
insumo) y se reconstruye.

**Por qué.** Es más caro y es correcto. Permite corregir un consumo mal
digitado, o excluir una muestra que no era comparable, y que el factor se
arregle solo. Con un promedio incremental el error quedaría dentro para
siempre. Son unas pocas decenas de filas por par: el costo es irrelevante
frente a la propiedad que da.

Una muestra excluida **no se borra**: sigue en el histórico, visible, con
su motivo escrito. La exclusión tiene que ser auditable, si no es
maquillaje.

---

## D-32 · El diseñador público: la misma máquina, otra piel

**Decisión.** La puerta de entrada del sitio es un diseñador donde
cualquiera arma una camiseta y ve el precio, sin cuenta y sin una sola
palabra técnica. Corre sobre los mismos `MotorConsumo` y `MotorCostos`
que usa una marca registrada.

**Por qué no es una tabla de recargos.** Todos los configuradores del
mercado —Zakeke, PrintXpand, Konfiwear, DesignO— calculan el precio con
recargos por opción: «bolsillo, tanto más». Son números que alguien
escribió a mano una vez.

Aquí, elegir «oversize» no suma nada: reconstruye la prenda con 8 cm más
de pecho, la vuelve a trazar sobre el ancho real del rollo y mide los
metros. La diferencia se ve en un solo dato:

| Pasar de «holgada» a «oversize» | La tela sube |
|---|---|
| En rollo de 1,50 m | **+2,1 %** |
| En rollo de 1,20 m | **+80,7 %** |

El mismo cambio. Ninguna tabla de recargos puede representar eso, porque
no depende de la opción: depende de si las piezas siguen cabiendo.

**Cómo se traduce.** `config/disenador.php` mapea lenguaje llano
(«holgada», «con bolsillo», «bordado») a medidas en centímetros, piezas
de patrón e identificadores de insumo. Ese archivo es toda la
traducción; de ahí para abajo el sistema ya no sabe que alguien dijo
«holgada».

**El dibujo no es una imagen por variante.** Es un trazado SVG que se
reconstruye con las mismas medidas que alimentan el motor. Si el precio
dice 60 cm de pecho, el dibujo tiene 60 cm de pecho: no hay forma de que
se contradigan.

**Lo que sigue siendo estimado.** Los precios son referencias del mercado
de Medellín, no cotizaciones, y la página lo dice. Reemplazarlos por los
reales no es trabajo de software: hay que llamar a los proveedores. Lo
que sí resuelve el sistema es que **corregir uno solo ya cambia mucho** —
ver [proveedores.md](proveedores.md).

---

## Corrección · 20 de agosto de 2026

Al construir el eje del escalón (fase B) se recalcularon con el motor las dos
cifras de cabecera de este documento. **El +80,7 % y los $218.517 no
reproducen.**

No se edita lo escrito arriba: un registro de decisiones que se reescribe
deja de servir como registro. Se anota aquí lo que se midió.

| Cifra de arriba | Qué da el motor hoy |
|---|---|
| +2,1 % en rollo de 1,50 m | **Correcta.** +1,0 a +2,2 % según cantidad; +1,6 % con 50 unidades |
| +80,7 % en rollo de 1,20 m | **+33,9 %** a nivel de lote. El +80,7 % es una cifra POR TALLA: las tallas que cruzan suben +87 % y las que ya habían cruzado no se mueven |
| $218.517 de pérdida | Entre **$23.861 y $159.071** según el corte y el rollo |

El argumento no se cae, se afina: la pérdida por precio único **no es
constante**, se dispara justo cuando el corte elegido parte la curva de
tallas por un escalón. Eso es más difícil de decir y más difícil de refutar.

La auditoría completa, con las tablas y el método, está en
[verificacion_cifras.md](verificacion_cifras.md). Se regenera con
`cli\verificar_cifras.php`.

**Lo que cambia hacia adelante:** las cifras dejan de escribirse a mano. El
eje las calcula en vivo y `cli\pruebas_escalon.php` comprueba que la pantalla
y el motor digan lo mismo.
