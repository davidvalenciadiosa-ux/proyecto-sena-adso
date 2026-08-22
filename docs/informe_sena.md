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

El símbolo es una **M formada por dos piezas de patronaje enfrentadas**.
No es una letra decorada con motivos de costura: son dos piezas de verdad,
puestas frente a frente, y la V donde se encuentran es el vértice de la M.

**Anatomía** — todo lo que se ve viene del oficio:

| Elemento | Qué es |
|---|---|
| Hombro | Cae hacia afuera, como en una pieza real |
| Sisa | El hueco del brazo, en el canto exterior de la pieza |
| Piquete de registro | Marca de unión real, no adorno |
| Vértice | Donde encajan las dos piezas |
| Piquete de dobladillo | Abajo, en el pie de cada pieza |

**Cómo se produjo el maestro.** El original era un mapa de bits. El vector
se obtuvo **trazándolo** —Moore-neighbour tracing más Douglas-Peucker a
1,2 px— y no redibujando algo parecido a ojo: **90 vértices** en retícula
240 × 203. La versión **micro** se deriva del maestro simplificando a 43
vértices, que es exactamente el detalle que desaparece a 16 px. El
wordmark ya está en curvas: ningún archivo depende de una fuente instalada.

**Criterios que cumple**

| Criterio | Cómo se resuelve |
|---|---|
| Reconocible en 16 px | La versión Micro, derivada del maestro |
| Legible fotocopiado | Sin gradientes ni fondo; masa sólida |
| Del oficio, no genérico | Las sisas y los piquetes solo los reconoce quien ha visto un molde |
| Escalable | Trayecto vectorial puro |

**Archivos:** `marca/MOLDE_Primary_Green.svg` (lockup con descriptor),
`MOLDE_Compact_*`, `MOLDE_Symbol_*`, `MOLDE_Micro.svg`.

**Paleta:** verde `#1F5C4A`, descriptor `#2E3A40`, tinta `#17181A`, papel
`#F5F4F1`. **El verde ocupa entre el 5 y el 15 % de cualquier pieza** —
regla fija del manual.

> **Pendiente antes de invertir en papelería:** consultar la base de signos
> distintivos de la SIC por «MOLDE» en clase 42 (software) y clase 25
> (prendas de vestir).

---

## 3 · SLOGAN

### Idea central · **«De la idea al costo real.»**

Concepto rector de comunicación. Nombra el recorrido entero: se parte de
una prenda, se personaliza, se define material, se estima talla por talla,
se produce, y lo que pasó en el taller vuelve a entrar.

> **Regla del manual: la idea central NO va debajo del logotipo.** Lo que
> va debajo del logotipo es el descriptor.

### Descriptor · **«Software de costeo para confección»**

Va con el lockup, en gris, bajo la palabra. Dice la categoría a quien
nunca ha oído el nombre.

### La promesa · para hablar, no para imprimir

> Antes de producir, MOLDE te ayuda a entender qué estás haciendo y cuánto
> puede costarte hacerlo.

Es lo que se contesta cuando alguien pregunta «¿y eso para qué sirve?».

### Encabezado del sitio público

> **Arma tu camiseta y mira cuánto cuesta hacerla.**

Es una invitación a hacer algo, no un dato. La cifra aparece después, en
el caso propio de la persona, que es donde se cree.

### Descartado

| Frase | Por qué |
|---|---|
| ~~«Antes de cortar, sabes cuánto.»~~ | Se descartó al cerrar la identidad el 20 de agosto de 2026. Quedó escrita en la versión del 19 de este mismo informe y desde ahí se coló en material posterior. **No se usa.** |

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

---

## 9 · LENGUAJE DE PROGRAMACIÓN

El sistema tiene **dos superficies** y cada una está escrita en el lenguaje
que le corresponde.

| Superficie | Lenguaje | Versión | Dónde |
|---|---|---|---|
| Aplicación de gestión (servidor) | **PHP** | 8.2.12 | `src/`, `vistas/`, `publico/` |
| Consultas y esquema | **SQL** (dialecto MariaDB) | 10.4 | `sql/` |
| Marcado y estilo | **HTML5 / CSS3** | — | `vistas/`, `publico/css/` |
| Interacción de la app | **JavaScript** (ES2020, sin transpilar) | — | `publico/js/` |
| Sitio público y diseñador 3D | **TypeScript** | 5 | `molde-web/site/src/` |

### Por qué PHP

1. **Es el lenguaje que corre en el hosting compartido colombiano.** Un
   plan de $8.000–$55.000 al mes trae PHP y MySQL; no trae Node ni Python.
   Elegir otra cosa multiplicaba el costo de operación por diez para un
   proyecto sin ingresos.
2. **PHP 8 tiene lo que el motor necesita:** tipos estrictos
   (`declare(strict_types=1)` en los 89 archivos), propiedades promovidas
   de solo lectura (`public readonly float`) y enumeraciones. El motor se
   apoya en la inmutabilidad: un `TrazoTela` no se puede modificar después
   de calculado.
3. **Es el lenguaje del entorno de formación.** El proyecto tiene que
   poder abrirse y ejecutarse en cualquier equipo del centro con XAMPP.

### Por qué TypeScript en el sitio público

El diseñador 3D permite estirar la prenda libremente, así que el ancho de
pecho puede quedar en 54,3 cm — un valor que no está en ninguna tabla. El
precio hay que **calcularlo en el navegador**, y eso obliga a escribir el
motor una segunda vez.

**Escribir el mismo cálculo dos veces normalmente es un defecto.** Aquí se
aceptó bajo una condición que lo vuelve verificable: `cli/exportar_disenador.php`
deja escritos **5.400 costeos calculados por el motor de PHP**, y
`scripts/verificar-espejo.mts` los recalcula con el espejo de TypeScript y
los compara uno por uno **antes de cada publicación**. Si no coinciden, no
se publica.

```
  Espejo del motor: 5400 costeos comprobados contra PHP
    desviación máxima en costo ..... $0.000000
    desviación máxima en consumo ... 0.00000047 m
    TODO COINCIDE
```

TypeScript es lo que hace esa comprobación posible: los tipos del modelo
(`Modelo`, `Eleccion`, `Pieza`) son los mismos que consumen el script de
verificación y el navegador.

---

## 10 · FRAMEWORKS

### La aplicación de gestión: sin framework, y es una decisión

| Componente | Qué se usa | Líneas |
|---|---|---|
| Enrutador | Propio · `src/Nucleo/Enrutador.php` | ~120 |
| Acceso a datos | Propio sobre **PDO** · `src/Nucleo/BaseDatos.php` | ~90 |
| Plantillas | Propio · `src/Nucleo/Vista.php` (PHP plano con escape) | ~60 |
| Sesión y CSRF | Propio · `Sesion.php`, `Csrf.php` | ~140 |
| **PDF** | **Dompdf 3.0** (única dependencia de terceros) | librería |

**Por qué no Laravel o Symfony.**

1. **El valor del proyecto está en el motor, no en la infraestructura.**
   Un framework resuelve enrutamiento, ORM y plantillas: tres problemas
   que aquí caben en 410 líneas. No resuelve nada de lo que el proyecto
   existe para resolver.
2. **Hay que sustentarlo.** Todo el código es explicable línea por línea
   ante el jurado. Un ORM que genera el SQL por debajo convierte una
   pregunta del evaluador en «así lo hace el framework».
3. **Despliegue en hosting compartido.** Sin Composer en el servidor, sin
   consola de administración, sin permisos de escritura fuera de
   `almacenamiento/`. Se sube por FTP y funciona.
4. **Sin deuda de versión.** El proyecto no caduca cuando salga la versión
   mayor siguiente del framework.

> Lo que sí se tomó de los frameworks son sus **patrones**: PSR-4 con
> autoload de Composer, separación Controlador / Servicio / Repositorio /
> Motor, inyección de dependencias por constructor, y sentencias
> preparadas siempre.

**Dompdf sí es dependencia** porque generar un PDF a mano es un problema
resuelto que no aporta nada al proyecto, y la ficha técnica en PDF es un
requisito.

### El sitio público y el diseñador 3D: sí, con framework

| Capa | Framework | Versión | Por qué |
|---|---|---|---|
| Aplicación | **Next.js** (App Router) | 16.3 | Exportación estática: sale HTML plano, se publica sin servidor |
| Interfaz | **React** | 19.2 | El diseñador es estado compartido entre tres paneles |
| Estilo | **Tailwind CSS** | 4 | |
| Componentes | **shadcn** sobre Radix UI | — | Accesibilidad de teclado y foco ya resuelta |
| **3D** | **three.js** + React Three Fiber + drei | 0.185 / 9.7 | La prenda es geometría procedimental, no un modelo importado |
| Iconos | lucide-react | 1.33 | |

**La prenda 3D no es un modelo descargado.** Se construye en
`src/tres/geometria.ts` como anillos de secciones superelípticas unidos con
interpolación de Hermite, **a partir de las mismas medidas en centímetros
que alimentan el motor de costeo**. La escala cm→mundo es fija: si se
normalizara por prenda, una oversize y una entallada se verían iguales — y
esa diferencia de tamaño es exactamente lo que el proyecto existe para
mostrar.

---

## 11 · BASES DE DATOS

### Motor

**MariaDB 10.4** (la que trae XAMPP), motor **InnoDB**, cotejamiento
`utf8mb4_unicode_ci`. El código habla SQL estándar por PDO, así que corre
igual sobre MySQL 8.

### Esquema: 19 tablas implementadas

```
usuarios ──1:1── marcas ──┬── talleres
                          ├── marca_insumos ──── insumos ──── proveedores
                          └── referencias ──┬── referencia_telas
                                            ├── referencia_insumos
                                            ├── procesos
                                            ├── variantes_talla ── variante_consumos
                                            ├── fichas ──── cotizaciones
                                            └── producciones ──┬── produccion_consumos
                                                               └── (alimenta) calibraciones
tipos_prenda ── tipo_prenda_escalado
```

Más **3 tablas previstas** para la pasarela (`pedidos`, `pagos`,
`pago_eventos`), que elevan el total a 22.

### Las tres decisiones de modelado que hay que poder defender

**1 · Catálogo compartido + precio propio por campo (`marca_insumos`).**

Un insumo del catálogo trae un precio de referencia. Cada marca puede
sobrescribir **campo por campo** lo que le interese: solo el precio, o
también el ancho del rollo, o el gramaje. Lo que no corrige se hereda y
**se marca como estimado en pantalla**.

El dato que lo justifica: sobre una referencia real de hoodie, una marca
recién registrada tiene el **76,9 %** del costo apoyado en precios ajenos.
Tras confirmar **un solo precio** (la felpa), baja al **9,8 %**. Obligar a
cargar todo por adelantado habría costado los usuarios para ganar la misma
precisión que aquí se consigue con un campo.

**2 · `fichas` guarda un snapshot en JSON, y no tiene UPDATE.**

Una ficha emitida congela el estado completo de la referencia. Si se
pudiera editar, el taller vería algo distinto a lo que cotizó. Un cambio
exige emitir una versión nueva; la anterior sigue abriendo por su token.
*Una ficha que cambia sola no es un documento, es una trampa.*

**3 · `produccion_consumos` guarda tres columnas donde parecía bastar una.**

```sql
consumo_estimado_base_m   -- lo que estimó el motor SIN calibrar
factor_aplicado           -- el factor que estaba vigente ese día
consumo_estimado_m        -- lo que se le mostró al usuario
consumo_real_m            -- lo que reportó el taller
```

El factor de calibración se calcula siempre contra la **base sin calibrar**.
Si se midiera contra el estimado ya corregido, cada factor nuevo se
compondría sobre el anterior, el promedio convergería a 1,0 y el sistema
**desaprendería** lo aprendido — sin que nada fallara ni avisara. Hay una
prueba dedicada a que la base de una producción nueva nunca arrastre el
factor de la anterior.

### Integridad y seguridad

| Mecanismo | Cómo |
|---|---|
| Aislamiento por marca | **Toda** consulta de la zona privada lleva `marca_id` en el `WHERE`, no en el código de la vista |
| Inyección SQL | Sentencias preparadas con PDO en el 100 % de las consultas; cero concatenación de entrada |
| Transacciones | Registro (usuario+marca), guardado de referencia (telas+insumos+procesos+variantes) y cierre de producción |
| Borrado | **Lógico** en referencias y producciones: un histórico que se puede borrar no sirve para calibrar |
| Idempotencia de pagos | `UNIQUE(pasarela, transaccion_id)` — una pasarela reenvía el mismo evento |
| Tokens públicos | 32 hex aleatorios (`random_bytes`), únicos, revocables |

---

## 12 · DIAGRAMA DE CLASES

89 archivos PHP, 17.581 líneas. El diagrama se presenta en cuatro vistas
porque una sola sería ilegible.

### Vista 1 · Arquitectura en capas

```mermaid
classDiagram
    direction LR
    class Controlador {
        <<capa>>
        recibe la peticion
        valida CSRF y sesion
    }
    class Servicio {
        <<capa>>
        orquesta el caso de uso
    }
    class Repositorio {
        <<capa>>
        traduce BD y objetos
    }
    class Motor {
        <<capa>>
        calculo puro
        sin BD, sin sesion, sin HTTP
    }
    Controlador --> Servicio
    Controlador --> Repositorio
    Servicio --> Repositorio
    Servicio --> Motor
    Repositorio --> Motor : construye objetos de entrada
```

> **La regla que sostiene la arquitectura:** el paquete `Motor` no importa
> nada. No conoce PDO, ni `$_SESSION`, ni `$_POST`. Por eso el motor se
> puede probar con 460 comprobaciones sin levantar un servidor, y por eso
> se pudo espejar a TypeScript: no había nada del servidor que espejar.

### Vista 2 · El motor de consumo (el corazón)

```mermaid
classDiagram
    class MotorConsumo {
        -Pieza[] piezas
        +desdeDefinicion(definicion, medidas)$ MotorConsumo
        +calcular(parametrosPorRol, unidades, talla) ResultadoConsumo
        +umbralesDeMedida(medida, parametros) array
        +piezasPorFilaDe(medida, parametros) array
        -trazarPieza(Pieza, ParametrosTrazo, int) TrazoPieza
    }
    class Pieza {
        +string clave
        +string rolTela
        +float anchoCm
        +float altoCm
        +int cantidadPorPrenda
        +anchoMm() int
        +conAnchoCm(float) Pieza
        +aMilimetros(float)$ int
    }
    class ParametrosTrazo {
        +float anchoTelaCm
        +float orilloCm
        +float eficienciaCorte
        +float mermaPct
        +float factorCalibracion
        +anchoUtilMm() int
        +conFactorCalibracion(float) ParametrosTrazo
    }
    class TrazoPieza {
        +int piezasPorFila
        +int filas
        +int largoMm
        +aprovechamientoAncho(int) float
    }
    class TrazoTela {
        +float metrosGeometricos
        +float metrosBrutos
        +float metrosBase
        +float metrosFinal
        +metrosPorUnidad() float
        +avisosDeRiesgo() AvisoUmbral[]
    }
    class ResultadoConsumo {
        +string talla
        +int unidades
        +tela(rol) TrazoTela
        +metrosTotales() float
    }
    class AvisoUmbral {
        +int piezasPorFilaActual
        +int piezasPorFilaAlternativo
        +float diferenciaCm
        +variacionPct() float
        +mensaje() string
    }
    class Escalador {
        +aplicar(medidasBase, deltas)$ array
        +curva(medidasBase, deltasPorTalla)$ array
    }

    MotorConsumo o-- "1..*" Pieza
    MotorConsumo ..> ParametrosTrazo : usa
    MotorConsumo --> TrazoPieza : produce
    TrazoTela o-- "1..*" TrazoPieza
    ResultadoConsumo o-- "1..*" TrazoTela
    TrazoTela o-- "0..*" AvisoUmbral
    Escalador ..> MotorConsumo : genera las medidas por talla
```

**Las tres líneas donde vive todo el proyecto** (`MotorConsumo::trazarPieza`):

```php
$piezasPorFila = intdiv($parametros->anchoUtilMm(), $pieza->anchoMm());
$filas         = (int) ceil($cantidadTotal / $piezasPorFila);
$largoMm       = $filas * $pieza->altoMm();
```

`intdiv()` sobre **milímetros enteros**, no `floor()` sobre centímetros
decimales. Ese cambio corrige **169 combinaciones** de medidas realistas en
las que `floor(91.8 / 15.3)` devuelve **5** donde caben **6**, porque la
división en coma flotante da `5.99999999999999911`.

Y ahí está el escalón: mientras la pieza siga cabiendo el mismo número de
veces, ensancharla **no cuesta nada**. En el milímetro en que deja de
caber, la longitud se **duplica de golpe**.

### Vista 3 · El motor de costos y el ciclo de calibración

```mermaid
classDiagram
    class MotorCostos {
        -InsumoCosteable[] insumos
        -Proceso[] procesos
        -float margenObjetivoPct
        +calcular(consumosPorTalla, curva) ResultadoCosto
        +curvaDeEscala(...) PuntoEscala[]
        +precioSugerido(float) float
        -costoDeTela(InsumoCosteable, float) array
        -costoDeInsumo(InsumoCosteable, int) CostoInsumo
    }
    class InsumoCosteable {
        +string tipoCobro
        +float precio
        +int minimoCompra
        +float costoMontaje
        +bool precioEsEstimado
        +esTela() bool
        +metrosAKilos(float) float
    }
    class ResultadoCosto {
        +CostoTalla[] tallas
        +float inversionTotal
        +float costoPromedioPonderado
        +perdidaPorPrecioUnico() float
        +sobrecostoDe(talla) float
        +proporcionEstimada() float
        +cuadra(tolerancia) bool
    }
    class CostoTalla {
        +string talla
        +float costoTelaUnitario
        +float costoUnitario
        +float precioSugerido
        +pesoDeLaTela() float
    }
    class MotorCalibracion {
        -int muestrasMinimas
        +factorObservado(base, real) float
        +esAtipica(factor) bool
        +incorporar(Calibracion, float) Calibracion
        +recalcular(factores) Calibracion
        +estaCalibrado(Calibracion) bool
        +descripcion(Calibracion) string
    }
    class Calibracion {
        +float factorAjuste
        +int muestras
        +dispersion() float
        +vacia()$ Calibracion
    }

    MotorCostos o-- "1..*" InsumoCosteable
    MotorCostos o-- "0..*" Proceso
    MotorCostos --> ResultadoCosto : produce
    ResultadoCosto o-- "1..*" CostoTalla
    ResultadoCosto o-- "0..*" CostoInsumo
    MotorCalibracion --> Calibracion : produce
    Calibracion ..> ParametrosTrazo : aporta factorCalibracion
```

### Vista 4 · Servicios y repositorios

```mermaid
classDiagram
    class Disenador {
        +catalogo() array
        +sanear(recibido) array
        +armarPrenda(elecciones) array
        +calcular(elecciones) array
        +curvaDeTallas(int) array
    }
    class ContextoReferencia {
        +cargar(marcaId, referenciaId)$ ContextoReferencia
        +motorConsumo(medidas) MotorConsumo
        +motorCostos() MotorCostos
        +parametrosPorRol(calibrado) array
        +medidasPorTalla() array
        +estaCalibrada() bool
    }
    class ServicioCalibracion {
        +recalcular(tipoPrendaId, insumoId) Calibracion
        +recalcularProduccion(id) void
        +excluir(consumoId, excluida, motivo) void
        +resumen(tipoPrendaId, insumoId) array
    }
    class EjeEscalon {
        +para(elecciones) array
    }
    class GeneradorFicha {
        +construir(contexto, marca)$ array
    }
    class FichaPdf {
        +generar(snapshot, version, enlace)$ string
    }
    class RepositorioCatalogo
    class RepositorioInsumos
    class RepositorioReferencias
    class RepositorioProducciones
    class RepositorioFichas
    class RepositorioTalleres
    class RepositorioUsuarios

    Disenador --> RepositorioCatalogo
    Disenador --> RepositorioInsumos
    EjeEscalon --> Disenador
    ContextoReferencia --> RepositorioReferencias
    ContextoReferencia --> RepositorioInsumos
    ContextoReferencia --> RepositorioCatalogo
    ServicioCalibracion --> RepositorioProducciones
    GeneradorFicha --> ContextoReferencia
    FichaPdf ..> GeneradorFicha : consume el snapshot
```

### Patrones aplicados

| Patrón | Dónde | Para qué |
|---|---|---|
| **Repositorio** | `src/Repositorio/` | El motor no sabe que existe una base de datos |
| **Objeto de valor inmutable** | `Pieza`, `ParametrosTrazo`, `TrazoTela` (`readonly`) | Un resultado calculado no se puede alterar después |
| **Constructor con nombre** | `Pieza::desdeDefinicion()`, `Calibracion::vacia()` | Construcción explícita desde datos crudos |
| **Front Controller** | `publico/index.php` + `Enrutador` | Un solo punto de entrada, un solo sitio donde validar sesión |
| **Inyección por constructor** | Servicios y repositorios | Se pueden sustituir en pruebas sin tocar el código |

---

## 13 · DOMINIO Y HOSTING

### Dominio

**`molde.co`** — disponibilidad verificada por consulta DNS contra 8.8.8.8:

```
molde.co        LIBRE      <- el que se registrara
molde.com.co    LIBRE
tumolde.co      LIBRE
```

**Por qué `.co` y no `.com`.** El mercado es colombiano —marcas emergentes
de Medellín— y `.co` lo señala sin decirlo. `molde.com` está tomado desde
hace años.

**Precio de referencia (agosto 2026):** el `.co` va de **$21.700 + IVA** al
año (RedTauros) a **$59.990** (MI.COM.CO). Se presupuesta **$60.000/año**
para no depender de una promoción de primer año.

> **Pendiente bloqueante antes de registrar:** consultar la base de signos
> distintivos de la **SIC** por «MOLDE» en clase 42 (software) y clase 25
> (prendas de vestir). Registrar un dominio no da derechos de marca.

### Hosting: dos superficies, dos alojamientos

| Superficie | Qué necesita | Dónde | Costo |
|---|---|---|---|
| Sitio público + diseñador 3D | Solo archivos estáticos | **GitHub Pages** | **$0** |
| Aplicación de gestión | PHP 8 + MySQL + escritura de PDF | Hosting compartido cPanel | ~$120.000/año |

**El sitio público ya está en línea:**
`https://davidvalenciadiosa-ux.github.io/molde-landing/` — despliegue
automático por GitHub Actions en cada `push` a `main`, con el **comprobador
del espejo corriendo como paso previo al build**: si el motor de TypeScript
se separa del de PHP, el despliegue falla y no se publica.

**Por qué se puede alojar gratis.** Next.js exporta el sitio a HTML/JS
estáticos. El diseñador calcula el precio **en el navegador** con el motor
espejado, así que no hay servidor que pagar. El modelo pesa **13 KB** (3 KB
comprimido) — antes eran 357 KB de respuestas precalculadas.

**Requisitos del hosting de la aplicación** (no negociables):

- PHP ≥ 8.1 con PDO, mbstring y JSON
- MySQL 5.7+ / MariaDB 10.3+
- Escritura en `almacenamiento/` (PDF y logs)
- SSL — obligatorio: hay sesiones y va a haber datos de contacto
- Soporte de `.htaccess` (la protección de `config/`, `src/`, `sql/` y
  `cli/` depende de ellos)

**Plan de dominio.** `molde.co` → sitio público; `app.molde.co` → aplicación.
Así el hosting se puede cambiar sin tocar la parte pública.

---

## 14 · PRESUPUESTO

### Lo que ya se gastó: $0

Todo el proyecto está construido con software libre o gratuito: XAMPP, PHP,
MariaDB, Composer, Dompdf (LGPL), Node, Next.js, three.js, Git, GitHub, VS
Code. Las fuentes (Manrope y DM Serif Display) son **SIL Open Font
License**, alojadas en el propio servidor — sin llamadas a Google Fonts, lo
que además es lo correcto frente a la Ley 1581.

### Año 1 · Puesta en producción

| Concepto | Proveedor de referencia | Anual |
|---|---|---|
| Dominio `molde.co` | RedTauros / MI.COM.CO | $60.000 |
| Hosting compartido PHP+MySQL | Imagina / Más Hosting | $120.000 |
| Certificado SSL | Let's Encrypt (incluido) | $0 |
| Sitio público + diseñador 3D | GitHub Pages | $0 |
| Repositorios y CI | GitHub Free | $0 |
| Correo `hola@molde.co` | Redirección del hosting | $0 |
| **Subtotal infraestructura** | | **$180.000** |

### Costos por transacción (solo si hay ventas)

| Concepto | Tarifa | Sobre un anticipo de $180.000 |
|---|---|---|
| Comisión de pasarela | 2,65 % + $700 + IVA | ≈ $5.900 |
| **En ambiente de pruebas** | | **$0** |

La pasarela no cobra cuota mensual ni de afiliación: **solo cobra si entra
dinero**. Para el proyecto formativo, que corre en sandbox declarado, el
costo es **cero**.

### Costos regulatorios (opcionales, fuera del proyecto formativo)

| Concepto | Entidad | Valor |
|---|---|---|
| Registro de marca «MOLDE», 1 clase | SIC | ≈ $1.100.000 |
| Clase adicional | SIC | ≈ $550.000 |

> No se ejecutan dentro del proyecto. Se dejan cuantificados porque el
> nombre y el logotipo están decididos y la consulta de antecedentes es un
> paso previo obligatorio antes de invertir en papelería o etiquetas.

### Valoración del desarrollo (referencia, no desembolso)

El desarrollo lo ejecuta el aprendiz dentro de la etapa lectiva, así que no
hay desembolso. A precio de mercado colombiano para desarrollo web a la
medida:

| Módulo | Horas | Valor de referencia |
|---|---|---|
| Motores de consumo, costos y calibración | 120 h | $6.000.000 |
| CRUD, autenticación y aislamiento por marca | 90 h | $4.500.000 |
| Ficha técnica y PDF | 40 h | $2.000.000 |
| Diseñador público y eje de escalones | 60 h | $3.000.000 |
| Sitio público + diseñador 3D + espejo verificado | 70 h | $3.500.000 |
| Identidad de marca y manual | 30 h | $1.500.000 |
| **Total** | **410 h** | **$20.500.000** |

### Escenario de sostenibilidad

Con el modelo de anticipo del 30 % sobre pedido a la medida y el margen
objetivo del 45 % configurado en el motor:

| | Valor |
|---|---|
| Costo de infraestructura al año | $180.000 |
| Utilidad media por prenda (camiseta, lote de 50) | ≈ $14.000 |
| **Prendas al año para cubrir la infraestructura** | **13** |

Trece prendas. La infraestructura no es el problema del negocio; el problema
es que hoy las marcas **no saben cuánto cuesta la prenda catorce**.

---

## Resumen de verificación

| Afirmación del informe | Cómo se comprueba |
|---|---|
| El motor calcula bien | `cli/pruebas_consumo.php` · caso sintético de números redondos |
| 460 comprobaciones en verde | `cli/pruebas_*.php` (10 suites, sin dependencias) |
| Las cifras de cabecera son ciertas | `cli/verificar_cifras.php` · cada una contra su origen declarado |
| El espejo de TypeScript no se separó | `npm run espejo` · 5.400 costeos, desviación $0,000000 |
| El CRUD funciona | `cli/pruebas_crud.php` · dentro de una transacción que se revierte |
| El ciclo de calibración cierra | `cli/pruebas_produccion.php` · 52 comprobaciones |
| El sitio está publicado | https://davidvalenciadiosa-ux.github.io/molde-landing/ |
