# El error de precisión que habría falseado todo el motor

> Documento de sustentación · Proyecto TRAZO
> Fase 1 — motor de consumo

---

## Resumen

El motor de consumo de TRAZO decide cuántas piezas de patrón caben a lo
ancho de un rollo de tela. Es una división con parte entera:

```
piezas_por_fila = ancho_útil ÷ ancho_pieza
```

Escrita de la forma obvia —`floor($anchoUtil / $anchoPieza)` sobre
números decimales— **esa línea devuelve el resultado equivocado en 169
combinaciones de medidas realistas**, y en cada una de ellas el sistema
sobreestima el consumo de esa pieza en un 20 % o más.

La corrección consiste en trabajar en milímetros enteros y usar división
entera: `intdiv($anchoUtilMm, $anchoPiezaMm)`.

---

## Por qué falla

Los computadores guardan los números decimales en binario, y la mayoría
de los decimales que escribimos no tienen representación binaria exacta.
El valor almacenado es el más cercano posible, no el que escribimos.

Cuando esos errores minúsculos se acumulan en una división, el resultado
puede quedar apenas **por debajo** de un número entero:

```
91.8 / 15.3  =  5.99999999999999911182...
```

Matemáticamente son 6 exactos. En punto flotante, no. Y `floor()` hace
lo único que puede hacer: descarta la parte decimal y devuelve **5**.

El error es de una diezmilbillonésima. La consecuencia no.

---

## Consecuencia sobre el cálculo

Supongamos una pieza de 15,3 cm de ancho y 20 cm de alto, 60 piezas en
el lote, sobre una tela cuyo ancho útil es 91,8 cm.

| | Con `floor()` sobre decimales | Con `intdiv()` sobre milímetros |
|---|---|---|
| Piezas por fila | 5 | **6** |
| Filas necesarias | ⌈60 ÷ 5⌉ = 12 | ⌈60 ÷ 6⌉ = **10** |
| Longitud de tela | 12 × 20 = 240 cm | **200 cm** |
| Diferencia | **+20 %** | — |

Veinte por ciento de tela de más en esa pieza, en un sistema cuyo
propósito declarado es decirle a una marca cuánta tela comprar. Y como
el error es silencioso —no hay excepción, no hay advertencia, el número
simplemente sale mal— nadie lo detectaría hasta comparar contra una
producción real.

---

## Cuántos casos hay

No es un caso de laboratorio construido a propósito. Se recorrieron
todas las combinaciones de:

- ancho útil de tela entre **80,0 y 198,0 cm** (los anchos comerciales)
- ancho de pieza entre **15,0 y 90,0 cm**
- ambos con **un decimal**, que es la precisión de una tabla de medidas

Sobre ese espacio, `floor()` y `intdiv()` discrepan en **169
combinaciones**. Algunas caen justo en el rango de trabajo del catálogo
de TRAZO:

| Ancho útil | Ancho de pieza | `floor()` | Correcto | Error |
|---|---|---|---|---|
| 91,8 cm | 15,3 cm | 5 | **6** | +20 % |
| 81,3 cm | 27,1 cm | 2 | **3** | +50 % |
| 94,8 cm | 15,8 cm | 5 | **6** | +20 % |
| 90,3 cm | 30,1 cm | 2 | **3** | +50 % |

Los anchos cercanos a 90 cm son precisamente los del **rib** con que se
rematan puños y pretinas de un hoodie, y los anchos de pieza de 15 a 30
cm son precisamente los de esos puños y pretinas. El error no está en un
rincón exótico del dominio: está en el centro.

---

## La corrección

Todas las medidas se convierten una sola vez a milímetros enteros, y
toda la aritmética de encaje se hace sobre enteros.

```php
// Único punto de conversión. Se usa round() y no un casteo directo,
// porque (int) (9.1 * 10) devuelve 90: 9.1 * 10 vale 90.99999999999999.
public static function aMilimetros(float $centimetros): int
{
    return (int) round($centimetros * 10);
}
```

```php
// División entera: no hay decimales, no hay error de representación.
$piezasPorFila = intdiv($anchoUtilMm, $anchoPiezaMm);

// Techo con aritmética entera:  ⌈a/b⌉ = (a + b − 1) div b
$filas = intdiv($cantidadTotal + $piezasPorFila - 1, $piezasPorFila);
```

Nótese que el techo también se calcula con enteros. `ceil()` sobre una
división de flotantes tiene el problema simétrico: puede devolver una
fila de más cuando el cociente queda apenas por encima de un entero.

---

## Cómo queda protegido

El caso está fijado como prueba de regresión en
`cli/pruebas_consumo.php`. La prueba imprime el valor crudo de la
división al lado del resultado del motor, para que quien la lea vea el
problema y no solo la afirmación:

```
Referencia · floor(91.8 / 15.3) en PHP = 5
Referencia · 91.8 / 15.3               = 5.99999999999999911182

[ OK ]  piezas por fila (el motor usa enteros)   esperado 6   obtenido 6
```

Si alguien reescribe esa parte del motor con flotantes por parecerle más
natural, la prueba falla de inmediato y explica por qué.

---

## Qué se aprende de esto

Tres cosas que valen más allá de este proyecto:

1. **El tipo de dato es una decisión de diseño, no un detalle de
   implementación.** «Centímetros con un decimal» y «milímetros enteros»
   representan la misma realidad física y se comportan distinto. Elegir
   el entero cuando el dominio lo permite elimina una clase entera de
   errores en lugar de tener que perseguirlos uno por uno.

2. **Los errores silenciosos son los caros.** Una excepción se ve y se
   corrige. Un número que sale mal sin avisar se propaga hasta la
   decisión de compra. Este error no habría hecho fallar nada: habría
   hecho que una marca comprara tela de más, lote tras lote, sin saber
   por qué sus márgenes no daban.

3. **Probar con casos redondos no basta.** El caso dorado del motor usa
   dimensiones como 100 ÷ 50, que son exactas en binario y pasan con
   cualquier implementación. El error solo aparece con medidas de
   apariencia igual de inocente pero que en binario no son exactas. Por
   eso el banco de pruebas incluye deliberadamente valores «feos» además
   de los redondos.
