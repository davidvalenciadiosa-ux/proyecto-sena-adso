# Puntos de sustentación

> Argumentos y hallazgos del proyecto TRAZO que conviene tener a mano al
> momento de sustentar. Cada uno está respaldado por código y por una
> prueba que se puede ejecutar delante del jurado.

---

## 1. La herencia del catálogo no es un parche: es lo que hace que el sistema sirva

**El problema de producto.** Una herramienta de costeo que exige cargar
veinte precios antes de mostrar un número se abandona en la primera
sesión. Pero una que costea con precios ajenos no sirve para nada, y
además rompe la calibración: si el consumo real viene de mi producción y
el precio del catálogo de otro, el histórico mezcla dos fuentes y deja de
medir mi realidad.

**La solución.** Catálogo compartido más precio propio por campo. Lo que
la marca no corrige se hereda y se marca como *estimado*.

**El dato que lo demuestra.** Sobre una referencia real de hoodie
—dos telas, dos insumos, un proceso, lote de 50 unidades—:

| Estado | Parte del costo apoyada en precios ajenos |
|---|---|
| Marca recién registrada, sin cargar nada | **76,9 %** |
| Tras confirmar **un solo precio** (la felpa) | **9,8 %** |

Un precio corregido. De 76,9 % a 9,8 %.

Eso es lo que prueba que el modelo no es una comodidad: el sistema
entrega valor desde el primer minuto y la precisión llega por
incrementos, cada uno pequeño y cada uno útil. Obligar a cargar todo por
adelantado habría costado el 100 % de los usuarios para ganar la misma
precisión que aquí se consigue con un campo.

**Cómo demostrarlo.** `cli/pruebas_crud.php`, sección 6. La prueba corre
dentro de una transacción que se revierte: se puede ejecutar delante de
quien sea, las veces que haga falta.

---

## 2. Los errores que gritan se arreglan solos; los que susurran quiebran a alguien

Durante la construcción aparecieron dos defectos reales. La comparación
entre ellos es la lección técnica del proyecto.

### El que gritó

En `RepositorioInsumos::porIds()`, una sustitución de texto reemplazaba
el marcador `:marca` antes que `:marca2` y convertía el segundo en `?2`.

- **Síntoma:** error de sintaxis SQL, inmediato y ruidoso.
- **Tiempo hasta detectarlo:** la primera ejecución.
- **Costo:** diez minutos.

### El que susurró

En el motor de consumo, `floor($anchoUtil / $anchoPieza)` sobre números
decimales devuelve el resultado equivocado en **169 combinaciones** de
medidas realistas. Con 91,8 cm útiles y una pieza de 15,3 cm, la
división da 5,99999999999999911 y `floor()` responde **5** donde caben
**6**.

- **Síntoma:** ninguno. No hay excepción, no hay advertencia. Sale un
  número y parece un número.
- **Tiempo hasta detectarlo:** indefinido. Solo aparece al comparar
  contra una producción real.
- **Costo:** 20 % de tela de más en esa pieza, lote tras lote, en un
  sistema cuyo propósito declarado es decirle a una marca cuánta tela
  comprar.

### La lección

Un error que interrumpe la ejecución es barato: se manifiesta, se
localiza y se corrige. Un error que devuelve un resultado plausible pero
falso se propaga hasta una decisión de compra y nadie lo cuestiona,
porque no se ve.

Por eso la prueba de regresión del `floor()` no se limita a afirmar el
resultado correcto: **imprime el valor crudo de la división** al lado,
para que quien la lea vea el problema en vez de creerse la afirmación.

```
Referencia · floor(91.8 / 15.3) en PHP = 5
Referencia · 91.8 / 15.3               = 5.99999999999999911182

[ OK ]  piezas por fila (el motor usa enteros)   esperado 6   obtenido 6
```

El análisis completo está en [hallazgo_precision.md](hallazgo_precision.md).

---

## 3. El método de validación: casos sintéticos, no comparaciones contra estimaciones

La tentación era validar el motor contra una ficha técnica real. Se
descartó: de una producción que aún no se ha hecho solo se tiene un
consumo **estimado**, y comparar una estimación contra otra no demuestra
nada — si ambas están mal, coinciden igual.

La prueba de correctitud es un caso sintético con dimensiones elegidas
para que toda la cadena dé números redondos y se pueda verificar en una
hoja de papel:

| Paso | Cuenta | Resultado |
|---|---|---|
| Cuerpo | 100 ÷ 50 = 2 por fila · 20 piezas · 10 filas × 60 cm | 600 cm |
| Manga | 100 ÷ 25 = 4 por fila · 20 piezas · 5 filas × 40 cm | 200 cm |
| Cuello | 100 ÷ 100 = 1 por fila · 10 piezas · 10 filas × 10 cm | 100 cm |
| Geométrico | suma | **9,00 m** |
| Brutos | 9,00 ÷ 0,90 | **10,00 m** |
| Base | 10,00 × 1,10 | **11,00 m** |
| Por prenda | 11,00 ÷ 10 | **1,10 m** |

Las fichas reales del catálogo se usan al final del banco de pruebas como
**verificación de sensatez**, con rangos amplios: sirven para detectar un
disparate, no para validar un acierto.

Corolario que conviene decir en voz alta: hasta que no entre un consumo
real medido en taller, el sistema no tiene contra qué compararse. **La
calibración de la fase 7 no es una función más: es el único mecanismo de
validación empírica que el proyecto va a tener.**

---

## 4. Un milímetro cuesta $124.633

El configurador permite medir el efecto exacto de cruzar un umbral. Sobre
una camiseta oversize en tela de 1,20 m, lote de 50 unidades repartido en
cuatro tallas, moviendo el ancho de pecho de **57,0 a 57,1 cm**:

| | 57,0 cm | 57,1 cm |
|---|---|---|
| Tela del lote | 76,94 m | **96,61 m** |
| Talla M · m por prenda | 1,197 | **2,181** |
| Costo por prenda | $17.509 | **$20.002** |
| Inversión del lote | $875.462 | **$1.000.095** |

Un milímetro. Diecinueve metros y medio de tela, y $124.633 de
diferencia. El delantero de la talla M pasó de caber dos veces por fila a
caber una sola, y su longitud se duplicó de golpe.

**Por qué esto es el corazón del proyecto.** Ninguna herramienta de
costeo del mercado muestra esto, porque todas calculan desde el molde
terminado. La persona que diseña la prenda toma esa decisión de un
milímetro sin ninguna información, y la paga lote tras lote sin saber
nunca de dónde venía.

**Y por qué el umbral se dibuja en el riel y no se avisa con un mensaje.**
El mismo umbral cae en un punto distinto según la talla:

| Talla | Cruza el borde en |
|---|---|
| XL | 51,0 cm |
| L | 54,0 cm |
| M | 57,0 cm |
| S | 60,0 cm |

La XL cruza nueve centímetros antes que la S. Con el pecho en 58 cm ya se
cruzaron tres de los cuatro bordes. Un mensaje solo puede decir «cruzaste
uno»; cuatro marcas fijas en el riel muestran el mapa completo, dejan ver
que los bordes se separan a medida que la pieza crece, y —lo esencial—
están visibles **antes** de que el usuario se acerque.

Un mensaje que aparece de golpe se lee como error. Una marca que lleva
ahí desde el principio se lee como información.

---

## 5. $218.517 que nadie cobra

Sobre el mismo lote de 50 unidades, con una curva de tallas normal
(S 15 · M 20 · L 10 · XL 5):

| Talla | Und | Tela | Costo | vs S |
|---|---|---|---|---|
| S | 15 | $7.872 | $18.892 | base |
| M | 20 | $13.816 | $24.836 | **+$5.945** |
| L | 10 | $14.267 | $25.287 | **+$6.396** |
| XL | 5 | $15.005 | $26.025 | **+$7.134** |

Vendiendo las cuatro tallas al mismo precio —que es lo que hace
absolutamente todo el mundo— este lote **deja de ganar $218.517**.

Dos cosas explican la diferencia, y solo la primera es obvia:

1. Una XL lleva más tela que una S.
2. **Las tallas grandes cruzan antes los umbrales de ancho de rollo.**
   En esta referencia, con tela de 1,20 m, la S todavía permite dos
   piezas de cuerpo por fila y la M ya no. Ese salto no es proporcional:
   duplica la longitud de esa pieza de golpe.

Por eso una curva cargada a tallas grandes sale mucho más cara de lo que
la gente cree, y por eso el costeo tiene que ser **por talla** y no un
promedio. Un promedio esconde exactamente la información que hay que ver.

---

## 6. El costo por talla no crece suave: crece a escalones

> Este es el hallazgo conceptual del proyecto. Los demás puntos son
> buenas decisiones de diseño; este es una afirmación sobre cómo
> funciona el negocio que hoy nadie hace.

### Lo que todo el mundo asume

Que una talla más grande cuesta un poco más que la anterior, de forma
proporcional. Si la XL lleva un 8 % más de tela que la L, cuesta un 8 %
más. Bajo ese supuesto, un promedio describe bien el lote y un precio
único es una aproximación razonable.

### Lo que realmente pasa

El costo por talla es una **función escalonada**, y los escalones los
pone el **ancho del rollo**.

Mientras una pieza siga cabiendo el mismo número de veces a lo ancho de
la tela, ensancharla no cuesta absolutamente nada: la fila ya estaba
pagada. En el milímetro en que deja de caber, la longitud de esa pieza
**se duplica de golpe**.

En la referencia de ejemplo —camiseta oversize, tela de 1,20 m, escalado
de +3 cm de pecho por talla— el delantero cruza el umbral entre la S y
la M:

| Talla | Pecho | Piezas por fila | Costo | Salto |
|---|---|---|---|---|
| S | 55 cm | **2** | $18.892 | — |
| M | 58 cm | **1** | $24.836 | **+$5.945** |
| L | 61 cm | 1 | $25.287 | +$451 |
| XL | 64 cm | 1 | $26.025 | +$738 |

De S a M el costo sube **$5.945**. De M a L, con el mismo incremento de
3 cm de pecho, sube **$451**. Trece veces menos, por el mismo cambio de
medida.

El salto no está donde la talla es más grande: está donde la pieza deja
de caber.

### Tres consecuencias que se derivan de esto

1. **Un promedio esconde exactamente la información que hay que ver.**
   El costo promedio de este lote es $23.262, un número que no describe a
   ninguna de las cuatro tallas.

2. **La curva de tallas importa más de lo que parece.** Cargar el lote a
   tallas grandes no encarece un poco: puede meter la mitad de la
   producción del otro lado de un escalón.

3. **El ancho del rollo es una decisión de costo, no de disponibilidad.**
   La misma prenda en tela de 1,50 m pone el escalón en 72 cm de pecho
   —fuera de toda la curva— y ninguna talla lo cruza. Elegir la tela por
   precio por kilo sin mirar el ancho puede salir carísimo.

### Por qué nadie lo ve hoy

Porque el dato solo existe si alguien calcula el trazo **por talla** y
contra un **ancho de rollo concreto**. El software de costeo del mercado
parte del consumo por prenda como un dato de entrada —lo escribe una
persona— y ahí el escalón ya se perdió: entró como un promedio.

TRAZO lo calcula desde la geometría, así que el escalón emerge solo. No
hubo que programarlo: hubo que **no promediarlo**.

---

## 7. Margen sobre precio de venta, y por qué solo se muestra uno

```
precio = costo ÷ (1 − margen)
```

Un markup del 60 % suena a 60 % de ganancia y deja **37,5 %**. Ese
malentendido es el mecanismo exacto por el que una marca vende por debajo
de lo que cree — el problema que TRAZO existe para resolver.

Mostrar los dos números rotulados *markup* y *margen* es correcto
matemáticamente y equivocado como producto: obliga a una marca emergente
sin formación financiera a tomar una decisión técnica justo en la
pantalla donde define su precio.

La prueba fija la identidad que define la fórmula:
`(precio − costo) ÷ precio` tiene que dar exactamente el margen pedido.

---

## 8. El ciclo cerrado, y la línea base que impide desaprenderlo

Todo lo anterior calcula desde la geometría. Eso, a su manera, lo hace el
software del mercado. Lo único que TRAZO tiene y nadie más es esto:

```
TRAZO estima  →  el taller produce  →  alguien escribe un número
                                              ↓
              la siguiente estimación sale corregida
```

**El detalle que hace que funcione.** El factor se calcula como

```
factor = consumo_real ÷ consumo_estimado_BASE
```

contra el estimado **sin calibrar**, nunca contra el que ya venía
corregido. Si se midiera contra el corregido, cada factor nuevo se
compondría sobre el anterior y el promedio convergería a 1,0: el sistema
**desaprendería** lo que había aprendido, sin que nada fallara ni avisara.

Por eso `produccion_consumos` guarda tres columnas donde parecía bastar
una: `consumo_estimado_base_m`, `factor_aplicado` y `consumo_estimado_m`.
Hay una prueba dedicada a que la base de una producción nueva **nunca**
arrastre el factor de la anterior.

**Lo verificado sobre el ciclo completo** (`cli/pruebas_produccion.php`,
52 comprobaciones):

| Momento | Qué hace el sistema |
|---|---|
| Sin histórico | estima en crudo y lo declara |
| 1 producción cerrada (+10 %) | registra la muestra pero **no ajusta**: una sola no distingue tendencia de accidente |
| 2 producciones (+10 % y +6 %) | aplica **+8,0 %** y lo declara: *"Ajustado con base en 2 producciones anteriores"* |
| 3ª producción muy distinta (−18 %) | avisa de que **no son comparables** y enlaza a las dos producciones concretas, con su taller |
| Muestra excluida | el promedio se reconstruye sin ella; la muestra sigue en el histórico con su motivo |
| Consumo × 10 | **rechazado**, no recortado: *"casi siempre es un cero de más al digitar"* |

**Y el riesgo real, que no es técnico.** Si registrar ese número cuesta
trabajo, no se registra. La pantalla de cierre pide **un dato por tela**,
precargado con el estimado, con todo lo demás plegado. Se abre por un
enlace propio —sin cuenta, sin sesión— que pesa 5 KB y responde en 33 ms.
Si la estimación acertó, cerrar una producción es pulsar un botón.

Ninguna cantidad de ingeniería en el motor compensa que ese número no
entre.
