# MOLDE · Informe de proyecto

> Proyecto formativo SENA — Tecnólogo en Análisis y Desarrollo de Software
> Documento de los 14 puntos requeridos.

---

## 1 · NOMBRE

### **MOLDE**

El molde es el patrón de papel del que se corta la tela. No es una
metáfora: es el objeto con el que trabaja todo el que confecciona.

**Por qué este y no otro.** Se evaluaron nombres del oficio y se
descartaron con evidencia:

| Candidato | Motivo del descarte |
|---|---|
| Hilván | Lo usan cinco confeccionistas en Latinoamérica (Ecuador, Paraguay, España, México). Sector saturado. |
| Tiza | Ya existe en tecnología: plataforma educativa `tizateach.com` y una aplicación en App Store. `tiza.co` parqueado. |
| Trama, Aplomo, Calibre, Escuadra, Fibra, Piqué, Urdimbre, Talle, Retazo | Dominio `.co` ocupado (verificado por consulta DNS). |

**Disponibilidad verificada** (consulta DNS contra 8.8.8.8):

```
molde.co        LIBRE      ← extensión colombiana, la que se usará
molde.com.co    LIBRE
tumolde.co      LIBRE
```

**Ventajas adicionales**

- Lo entiende un patronista y también alguien que nunca ha cosido — algo
  necesario ahora que el sitio tiene una zona pública.
- Doble sentido aprovechable: *molde* como patrón de corte y *molde*
  como plantilla de la que sale todo. La expresión «romper el molde» ya
  existe en el idioma.
- Dos sílabas, sin tildes, sin ambigüedad al deletrear por teléfono.

> **Pendiente antes de encargar el logo:** consultar la base de datos de
> signos distintivos de la Superintendencia de Industria y Comercio (SIC)
> para descartar una marca registrada en clase 42 (servicios de software)
> o clase 25 (prendas de vestir).

---

## 2 · LOGO

Los moldes de papel llevan un **ojal reforzado** por el que se cuelgan
del gancho en el taller. Ese detalle es el logotipo:

```
M ⊙ L D E
```

La **O de MOLDE es ese ojal**: un círculo con su anillo de refuerzo.

**Criterios que cumple**

| Criterio | Cómo se resuelve |
|---|---|
| Reconocible en 16 px (favicon) | El ojal solo, sin la palabra |
| Legible fotocopiado en blanco y negro | Sin gradientes ni color de fondo; solo trazo |
| Del oficio, no genérico | El ojal solo lo reconoce quien ha visto un molde real |
| Escalable | Trazado vectorial, sin imagen de mapa de bits |

**Paleta**: verde profundo `#1F5C4A` (el color de los moldes industriales
y del hilo de referencia), tinta `#17181A`, papel `#F5F4F1`.

---

## 3 · SLOGAN

### **«Antes de cortar, sabes cuánto.»**

Recoge la verdad del oficio —la tela cortada no se descorta— y la
promesa del producto en una sola línea.

**Alternativas evaluadas**

| Slogan | Uso recomendado |
|---|---|
| «Diseña. Mira el precio real. Mándala a hacer.» | Encabezado del sitio público (descriptivo) |
| «El precio sale de la tela, no de una lista.» | Sustentación y material técnico (el diferenciador literal) |

---

## 4 · PROPÓSITO

> Que cualquier persona o marca pueda saber **cuánto cuesta realmente**
> producir una prenda antes de mandarla a hacer, calculándolo desde la
> geometría de las piezas del patrón y el ancho real del rollo de tela
> —no desde una lista de precios estimados— y que ese cálculo **se
> corrija solo** con el consumo que realmente registró el taller en cada
> producción.

**El problema que resuelve.** Las marcas emergentes de confección no
saben cuánta tela necesitan. El dato lo produce un patronista con
software de patronaje que ellas no tienen. Entonces adivinan: compran de
menos, recompran tela de otro lote que no empata en color, y venden por
debajo del costo sin darse cuenta.

**Lo que nadie más hace.** Todo el software de costeo del mercado calcula
desde el molde teórico y ahí se detiene. MOLDE además captura lo que pasó
de verdad en el taller y se corrige con el histórico.

---

## 5 · OBJETIVOS

### Objetivo general

> **Desarrollar** una aplicación web para el costeo de prendas de
> confección tercerizada que calcule el consumo de tela y el costo
> unitario **por talla** a partir de la geometría de las piezas del
> patrón y del ancho real del rollo, y que corrija sus estimaciones con
> el consumo real registrado en producción, permitiendo a marcas
> emergentes de Medellín conocer el costo diferenciado de cada talla
> antes de comprar la tela; verificado mediante ocho suites de pruebas
> automatizadas y una desviación no superior al 10 % frente al consumo
> real de al menos dos producciones registradas.

### Objetivo específico 1

> **Implementar** un diseñador público de acceso libre que traduzca las
> elecciones del usuario expresadas en lenguaje cotidiano (corte, largo,
> manga, bolsillo, decoración, tela y cantidad) en un precio calculado en
> tiempo real por el motor de costeo —sin tabla de recargos por opción—,
> y que permita confirmar el pedido mediante el pago de un anticipo a
> través de una pasarela integrada en ambiente de pruebas, en un flujo de
> máximo cuatro pantallas y sin requerir registro previo.

### Objetivo específico 2

> **Construir** el módulo de gestión autenticado, con aislamiento de
> datos por marca, que administre insumos, referencias, fichas técnicas y
> producciones mediante operaciones CRUD completas, genere la ficha
> técnica en PDF y su enlace público con token para cotización del
> taller, y registre el consumo real de cada producción para alimentar el
> motor de calibración.

**Nota de redacción.** El objetivo general conserva el diferenciador (la
calibración) y no lo cede a un específico. Los dos específicos reparten
las dos superficies del sistema —la pública y la privada— y cada uno
absorbe uno de los requisitos que el SENA exige por separado: la pasarela
en el primero, el CRUD y el PDF en el segundo.

---

## 6 · DISEÑO Y NAVEGACIÓN DEL SITIO

### Zona pública · sin cuenta

```
/  →  redirige al diseñador
│
├── ?r=disenar ..................... DISEÑADOR · puerta de entrada
│     ├── ?r=disenar/calcular ....... [API JSON]
│     └── ?r=pedido/resumen ......... [nueva] Resumen y datos de contacto
│           └── ?r=pago/iniciar ..... [nueva] Redirección a la pasarela
│                 ├── ?r=pago/retorno  [nueva] «Estamos confirmando…»
│                 └── ?r=pago/webhook  [nueva] POST, sin interfaz
│
├── ?r=pedido/estado&t=TOKEN ....... [nueva] Estado del pedido
├── ?r=ficha&t=TOKEN ............... Ficha del taller · 9,7 KB · 34 ms
│     ├── ?r=ficha/cotizar
│     └── ?r=ficha/pdf
├── ?r=produccion/cierre&t=TOKEN ... Consumo real · 5 KB · 33 ms
│     └── ?r=produccion/registrar
├── ?r=entrar   ?r=registro
└── ?r=legal/privacidad ............ [nueva · obligatoria, Ley 1581/2012]
```

### Zona privada · con sesión, aislada por marca

```
?r=panel [nueva] ─ Tablero: producciones vencidas, pedidos, calibraciones
│
├── ?r=pedidos [nueva] ............. Bandeja de pedidos pagados
│     └── /detalle [nueva] ......... Convertir pedido en producción
├── ?r=referencias ................. Lista
│     ├── /crear /editar /guardar /eliminar
│     ├── /configurador ............ Controles con umbrales en el riel
│     │     └── api/consumo · api/costo
│     ├── /resultados .............. Costo por talla, curva de escala
│     ├── /fichas ................. /emitir /revocar
│     ├── /producciones
│     └── /calibracion ............ Qué ha aprendido el sistema
├── ?r=insumos ..................... Catálogo + precio propio
│     ├── /precio /crear
│     └── /editar [nueva]
├── ?r=talleres [nueva] ............ CRUD de talleres
├── ?r=producciones ................ /abrir /cancelar /excluir
├── ?r=cuenta [nueva] .............. Datos de la marca, cambio de clave
└── ?r=salir
```

### Criterios de diseño

| Criterio | Decisión |
|---|---|
| Punto de entrada | El diseñador, no un login. El sitio se explica usándolo. |
| Profundidad | Máximo 3 clics desde el panel a cualquier acción. |
| Progresión | Público → resultado → cuenta. Nunca se pide cuenta antes de mostrar valor. |
| Peso | Las tres superficies públicas por token son documentos autónomos: CSS embebido, cero JavaScript, cero fuentes externas. Verificado: 9,7 KB y 5 KB. |
| Consistencia | Una sola plantilla para la zona privada; las públicas por token, deliberadamente independientes. |
| Accesibilidad | Contraste verificado, `<label>` explícitos, navegación por teclado en los controles. |
| Responsive | Mobile-first, CSS propio sin framework de rejilla. Verificado sin desbordamiento a 320 y 360 px. |

### Pantallas pendientes de construir

| Prioridad | Pantalla | Motivo |
|---|---|---|
| Alta | `pedido/resumen`, `pago/iniciar`, `pago/retorno`, `pago/webhook` | Sin ellas no hay punto 8 |
| Alta | `pedidos` + `pedidos/detalle` | CRUD del pedido (punto 7) |
| Alta | `legal/privacidad` | Ley 1581 de 2012 al recolectar datos |
| Media | `panel` | Hoy el inicio no es un tablero |
| Media | `talleres` (CRUD) | Completa la matriz del punto 7 |
| Baja | `cuenta`, `pedido/estado` | Esperables, no bloqueantes |

---

## 7 · CRUD

### Lo implementado

| Entidad | C | R | U | D | Observación |
|---|:-:|:-:|:-:|:-:|---|
| usuarios / marcas | ✔ | ✔ | ✖ | ✖ | Registro crea ambas en una transacción |
| insumos propios | ✔ | ✔ | ✖ | ✖ | Falta edición |
| **precio propio por marca** | ✔ | ✔ | ✔ | ✔ | CRUD completo sobre sobrescritura por campo |
| **referencias** | ✔ | ✔ | ✔ | ✔ | Borrado lógico |
| referencia_telas | ✔ | ✔ | ✔ | ✔ | Dentro del guardado, en transacción |
| referencia_insumos | ✔ | ✔ | ✔ | ✔ | ídem |
| procesos | ✔ | ✔ | ✔ | ✔ | ídem |
| variantes_talla | ✔ | ✔ | ✔ | ✔ | Derivadas del motor de escalado |
| fichas | ✔ | ✔ | — | ✔ | Sin UPDATE **por diseño** (ver abajo) |
| cotizaciones | ✔ | ✔ | ✖ | ✖ | Falta aceptar/descartar |
| **producciones** | ✔ | ✔ | ✔ | ✔ | Cancelación lógica |
| produccion_consumos | ✔ | ✔ | ✔ | — | Incluye excluir muestra con motivo |
| calibraciones | — | ✔ | ✔ | — | Agregado calculado, no editable **por diseño** |
| proveedores / talleres | ✖ | ✔ | ✖ | ✖ | Solo datos semilla |

### Las ausencias que son decisiones, no huecos

**`fichas` no tiene UPDATE.** Una ficha emitida congela un snapshot en
JSON. Modificarla haría que el taller viera algo distinto a lo que
cotizó; un cambio exige emitir una versión nueva, y la anterior sigue
abriendo. *Una ficha que cambia sola no es un documento, es una trampa.*

**`calibraciones` no se edita a mano.** Es un agregado calculado desde el
histórico. Permitir editar el factor destruiría la trazabilidad. Lo que
sí se puede es **excluir una muestra con su motivo**, que es la operación
auditable correcta: la muestra no se borra, queda visible y el promedio
se reconstruye desde cero.

**`pagos` no tendrá DELETE ni edición manual.** Es un registro contable:
borrar un pago destruye la evidencia de una transacción.

### Lo que falta, por costo/beneficio

| Falta | Costo | Por qué |
|---|---|---|
| CRUD completo de `talleres` | Bajo | Tabla y clave foránea ya existen |
| UPDATE/DELETE de insumo propio | Bajo | Hoy se crea y no se puede corregir: hueco real |
| `cotizaciones` → aceptar/descartar | Muy bajo | El `ENUM estado` ya está en el esquema, sin acción |
| Editar perfil / cambiar contraseña | Bajo | Lo espera cualquier evaluador |

### CRUD que aporta la pasarela

| Entidad | C | R | U | D | Quién |
|---|:-:|:-:|:-:|:-:|---|
| pedidos | ✔ público | ✔ token + privado | ✔ estado | ✔ anular lógico | Cliente / marca |
| pagos | ✔ al iniciar | ✔ privado | ✔ **solo el webhook** | ✖ nunca | Sistema |
| pago_eventos | ✔ webhook | ✔ privado | ✖ | ✖ | Sistema |

**Balance final:** 8 entidades con CRUD completo, 4 con CRUD restringido
por razones documentadas, 0 huecos por descuido.

---

## 8 · PASARELA DE PAGOS

### El modelo: anticipo sobre pedido a la medida

> El visitante arma su prenda en el diseñador, ve el precio calculado por
> los motores, confirma cantidad y datos de contacto, y **paga un
> anticipo del 30 %** para que el pedido entre a producción. El saldo se
> paga contra entrega, fuera del sistema.

### Por qué este modelo y no una tienda

| Modelo | Lo que obliga a construir |
|---|---|
| Venta de prenda terminada | Inventario, tallas disponibles, logística, garantía legal, derecho de retracto |
| Marketplace marca↔taller | Custodia de dinero de terceros, facturación por cuenta ajena, disputas |
| Suscripción al software | Cobro recurrente, tokenización de tarjeta, ciclos, cancelaciones |
| **Anticipo sobre pedido** | **Un solo pago, una redirección** |

**Cinco razones concretas:**

1. **El monto sale del motor.** El valor que va a la pasarela lo produce
   `Disenador::calcular()` → `MotorCostos`. Es el mismo número que
   produjo el trazo sobre el rollo de tela. Ningún otro modelo permite
   afirmar eso.
2. **No hay inventario por definición.** La prenda no existe hasta que el
   pago la manda a producir.
3. **No hay devoluciones, con base legal.** La Ley 1480 de 2011
   (Estatuto del Consumidor) excluye del derecho de retracto los bienes
   confeccionados conforme a especificaciones del consumidor.
4. **Cierra el ciclo que ya existe.** Un pedido pagado **abre una
   producción**, que ya emite ficha, ya tiene token de cierre y ya
   alimenta la calibración. El pago no es un módulo colgado al lado: es
   el disparador del flujo que el sistema ya sabe ejecutar.
5. **Un solo pago, no recurrente.** Sin tokenización ni ciclos, que es
   donde vive el 80 % de la complejidad de una integración de pagos.

### Pasarela y modo de operación

**Wompi (Bancolombia)**, en **ambiente de pruebas declarado**.

| Criterio | Razón |
|---|---|
| Sandbox abierto sin trámite | No exige RUT ni cuenta empresarial |
| Documentación en español | |
| Sin cuota mensual | |
| Firma de integridad SHA-256 documentada | Se puede explicar en la sustentación |
| Eventos por webhook | |

> Se declara en el informe: *integración funcional verificada en ambiente
> de pruebas; el paso a producción requiere únicamente sustituir llaves y
> URL base*. Es una afirmación técnica cierta y suficiente para un
> proyecto formativo, y evita mover dinero real de un tercero.

**Comisiones de referencia** (para el punto 14): Wompi ≈ 2,65 % + $700 +
IVA por transacción aprobada. Sobre un anticipo de $180.000 ≈ $5.900.
**En pruebas: $0.**

### Entidades nuevas

Tres tablas y una columna. Nada más.

- **`pedidos`** — token público, snapshot congelado del costeo, cantidad,
  curva, valores, datos de contacto, estado.
- **`pagos`** — pasarela, referencia externa, id de transacción, valor,
  método, estado, firma verificada. `UNIQUE(pasarela, transaccion_id)`
  para idempotencia.
- **`pago_eventos`** — bitácora cruda de lo que manda la pasarela,
  solo-añadir.
- **`producciones.pedido_id`** — el pago abre la producción.

> **Por qué `pago_eventos` va aparte.** Una pasarela reenvía el mismo
> evento varias veces y los manda fuera de orden. Si el webhook escribe
> directo sobre `pagos`, un reintento tardío puede revertir un estado ya
> resuelto. La bitácora cruda permite además reconstruir qué pasó.

### Las tres reglas de seguridad

1. **El precio nunca viene del navegador.** El formulario manda las
   elecciones; el servidor recalcula y congela el resultado. Igual que
   `Disenador::sanear()` ya hace con las opciones.
2. **El webhook verifica firma y monto.** Si el evento dice «aprobado»
   por $50.000 y el pedido dice $180.000, se marca `error`.
3. **El retorno del usuario no confirma nada.** La URL a la que vuelve el
   navegador es informativa; la única fuente de verdad es el webhook.
   Es el error clásico de las integraciones de pago.
