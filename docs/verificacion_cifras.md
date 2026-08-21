# Verificación de las cifras de cabecera

**20 de agosto de 2026.** Este proyecto lleva tres números en la portada de
todos sus documentos. Los va a preguntar un jurado, así que hay un script que
los recalcula con el motor:

```
C:\xampp\php\php.exe cli\verificar_cifras.php
```

## Las tres cifras están bien

| Cifra | Origen | Verificado |
|---|---|---|
| **+2,1 %** de tela | Diseñador público · camiseta · 50 u · **normal → oversize** en rollo de 1,50 m | exacto |
| **+80,7 %** de tela | Lo mismo, en rollo de **1,20 m** | exacto |
| **$218.517** de pérdida | Referencia guardada **«Oversize negra»**, 50 u, zona con sesión | exacto |

El mismo cambio de diseño cuesta **treinta y ocho veces más tela** en un rollo
que en el otro. Eso es lo que una tabla de recargos no puede representar: no
depende de la opción, depende de si las piezas siguen cabiendo.

---

## Lo que salió mal en la primera auditoría

La primera versión de este archivo concluía que **dos de las tres cifras no
reproducían**. Era falso, y el error merece quedar escrito porque es fácil de
repetir.

### El salto de tela: comparé desde el sitio equivocado

Medí el salto **desde «holgada»**, y el proyecto lo mide **desde «normal»**,
que es el corte por defecto y el punto de partida natural. La diferencia entre
las dos lecturas es enorme:

| Rollo | normal → oversize | holgada → oversize |
|---|---|---|
| 1,50 m | **+2,1 %** | +1,6 % |
| 1,20 m | **+80,7 %** | +33,9 % |

En el rollo angosto, «holgada» **ya cruzó** el escalón. Medir desde ahí es
medir el segundo tramo de una escalera y concluir que el escalón no existe.

La matriz completa está en la sección 2 del script, precisamente para que no
haya que elegir un par de memoria.

### La pérdida: la busqué en la pantalla equivocada

Barrí 800 configuraciones del **diseñador público** buscando los $218.517 y el
más cercano quedó a $5.144. La cifra no sale de ahí: sale de la referencia
guardada **«Oversize negra»** por la **zona con sesión**, que usa
`ContextoReferencia` y los precios de la marca. Es anterior al diseñador
público.

### La lección

**Una cifra sin su procedencia no se puede verificar: se puede refutar por
accidente.** Cada número de la tabla de arriba dice ahora de dónde sale, y el
script comprueba cada uno contra su origen real.

---

## Qué se puede afirmar en una sustentación

Las cuatro frases están calculadas y se reproducen en pantalla:

1. **El mismo cambio de diseño cuesta +2,1 % o +80,7 % de tela según el ancho
   del rollo.** Treinta y ocho veces más caro por el mismo cambio.
2. **La talla XL cruza el escalón primero y la S última**, porque la XL suma
   más centímetros al pecho. En el rollo de 1,20 m: XL a los 53 cm, L a los 55,
   M a los 57, S a los 59.
3. **Un lote de 50 vendido todo al mismo precio deja de ganar $218.517**,
   porque las tallas grandes se venden por debajo de su costo.
4. **Un hoodie consume dos telas sobre dos rollos distintos**: 77,94 m de felpa
   de 1,80 m y 16,98 m de rib de 0,90 m. El costo por unidad es de $46.188.

---

## Por qué esto ya no depende de que nadie se acuerde

Las cifras dejaron de estar escritas a mano en la interfaz. El eje del escalón
las calcula en vivo, y dos suites lo vigilan:

- `cli/pruebas_escalon.php` comprueba que lo que dice la pantalla coincida con
  lo que devuelve `Disenador::calcular()`.
- `cli/verificar_cifras.php` comprueba que las cifras de los documentos salgan
  del motor, cada una desde su origen declarado.

Si alguna deja de cuadrar, falla la suite.
