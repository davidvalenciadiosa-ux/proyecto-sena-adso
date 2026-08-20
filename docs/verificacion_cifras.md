# Verificación de las cifras de cabecera

**20 de agosto de 2026.** Al construir el eje del escalón hubo que calcular
los saltos de tela con el motor, y aparecieron dos discrepancias con los
números que este proyecto lleva escritos en la portada de todos sus
documentos.

Este archivo dice qué reproduce y qué no. Se regenera con:

```
C:\xampp\php\php.exe cli\verificar_cifras.php
```

---

## Resumen

| Cifra documentada | ¿Reproduce? | Qué dice el motor hoy |
|---|---|---|
| **+2,1 %** de tela en rollo de 1,50 m | **Sí** | +1,0 a +2,2 % según la cantidad. Con 50 unidades: **+1,6 %** |
| **+80,7 %** de tela en rollo de 1,20 m | **No, a nivel de lote** | +28,5 a +35,5 %. Con 50 unidades: **+33,9 %** |
| **$218.517** de pérdida por precio único | **No con la configuración por defecto** | De $23.861 a $159.071 según el corte y el rollo |

Ninguna de las dos discrepancias invalida el argumento del proyecto. Las dos
lo hacen **más preciso**.

---

## 1 · El salto de tela

### Lo que reproduce

El **+2,1 %** del rollo ancho es correcto: el motor da entre +1,0 % y +2,2 %
según la cantidad del lote, y +1,6 % en el caso de 50 unidades. La cifra
documentada cae dentro del rango.

### Lo que no

El **+80,7 %** no sale a nivel de lote con ninguna cantidad:

| Cantidad | Rollo de 1,50 m | Rollo de 1,20 m |
|---|---|---|
| 10 | +2,2 % | +35,5 % |
| 25 | +1,0 % | +28,5 % |
| **50** | **+1,6 %** | **+33,9 %** |
| 100 | +1,3 % | +32,9 % |
| 200 | +1,3 % | +33,6 % |

### De dónde salía

Es una cifra **por talla**, presentada como si fuera del lote. Desglosando el
mismo cambio talla por talla en el rollo de 1,20 m:

| Talla | Holgada | Oversize | Salto |
|---|---|---|---|
| **S** | 11,000 m | 20,609 m | **+87,4 %** |
| **M** | 11,285 m | 21,159 m | **+87,5 %** |
| L | 21,709 m | 21,709 m | +0,0 % |
| XL | 22,259 m | 22,259 m | +0,0 % |

Las tallas que cruzan el escalón suben cerca del **+87 %**. Las que ya lo
habían cruzado —la L y la XL, que en «holgada» ya iban a una pieza por
fila— no se mueven ni un centímetro. El promedio del lote sale +33,9 %.

En el rollo de 1,50 m ninguna talla cruza: las cuatro dan +0,0 %.

---

## 2 · La pérdida por precio único

El **$218.517** no reproduce. Pero lo que hay debajo es mejor que el número:

| Rollo | Corte | Pérdida |
|---|---|---|
| 1,50 m | entallada | **$93.509** |
| 1,50 m | normal | $35.218 |
| 1,50 m | holgada | $25.714 |
| 1,50 m | oversize | $33.053 |
| 1,20 m | entallada | $23.861 |
| 1,20 m | normal | $27.632 |
| 1,20 m | **holgada** | **$159.071** |
| 1,20 m | oversize | $26.648 |

**La pérdida no es constante: se dispara cuando el corte elegido deja unas
tallas a un lado del escalón y otras al otro.** En el rollo de 1,20 m con
corte holgado, la L y la XL ya cruzaron y la S y la M no: seis veces más
pérdida que con cualquier otro corte del mismo rollo. Lo mismo pasa en el
rollo de 1,50 m con corte entallado, donde la S y la M quedan justo encima de
sus umbrales de 47,3 y 49,3 cm.

Un solo número no podía decir eso. La tabla sí.

---

## 3 · Qué se puede afirmar en una sustentación

Estas cuatro frases están calculadas y se pueden reproducir en pantalla:

1. **El mismo cambio de diseño cuesta +1,6 % o +33,9 % de tela según el
   ancho del rollo.** Veinte veces más caro por el mismo cambio.
2. **Las tallas que cruzan el escalón suben +87 %; las que ya lo cruzaron no
   se mueven.** Ese es el escalón, en una frase.
3. **La talla XL cruza primero y la S última**, porque la XL suma más
   centímetros al pecho: XL a los 53 cm, L a los 55, M a los 57, S a los 59.
4. **Vender todas las tallas al mismo precio cuesta entre $24.000 y
   $159.000 en un lote de 50**, y lo que decide en qué extremo caes es si el
   corte parte la curva de tallas por un escalón.

---

## 4 · Por qué esto ya no va a volver a pasar

Las cifras dejaron de estar escritas a mano. El eje del escalón las calcula
en vivo con `EjeEscalon`, y `cli\pruebas_escalon.php` comprueba en cada
ejecución que lo que dice la pantalla coincida con lo que da
`Disenador::calcular()`. Si alguna vez dejan de coincidir, la suite falla.

Los números de este archivo salen de `cli\verificar_cifras.php`, que se
vuelve a correr cuando cambie el catálogo, la curva de tallas o los anchos
de rollo de las semillas.

---

## 5 · Qué hacer con los documentos ya impresos

- **`docs/decisiones.md`** es un registro histórico. No se reescribe: se le
  añadió una nota de corrección al final. Un log que se edita deja de servir
  como log.
- **El manual de marca y el análisis** son documentos vivos que afirman cosas
  hacia afuera. Ahí las cifras sí se corrigieron.
- **La sustentación** debe usar las cuatro frases de la sección 3.
