/* =====================================================================
   TRAZO — Diseñador público
   ---------------------------------------------------------------------
   El dibujo NO es una imagen por variante. Es un trazado que se
   reconstruye con las mismas medidas en centímetros que alimentan el
   motor de costos. Si el precio dice que la prenda tiene 60 cm de pecho,
   el dibujo tiene 60 cm de pecho. No hay forma de que se contradigan.
   ===================================================================== */

(function () {
    'use strict';

    var datos = JSON.parse(document.getElementById('datos').textContent);
    var elecciones = datos.elecciones;

    var RETARDO = 160;
    var temporizador = null;
    var peticion = 0;
    var color = '#1F5C4A';

    var $ = function (id) { return document.getElementById(id); };

    function pesos(v) { return '$' + Math.round(v).toLocaleString('es-CO'); }

    /* -----------------------------------------------------------------
       EL DIBUJO
       Coordenadas en centímetros reales, centradas en x=0. El viewBox se
       ajusta a la prenda, así que una camiseta más larga se ve más larga.
       ----------------------------------------------------------------- */

    function dibujar(m, piezas) {
        var pecho  = m.ancho_pecho;
        var largo  = m.largo_total;
        var mangaL = m.largo_manga;
        var mangaA = m.ancho_manga;
        /* Si la prenda no declara contorno de cuello —un hoodie no lo
           tiene, porque su escote lo define la capucha— se deriva del
           pecho. Antes de esto el dibujo salía en blanco: NaN. */
        var cuello = m.contorno_cuello || pecho * 0.86;
        var conCapucha = piezas.indexOf('capucha') !== -1;

        var medioCuerpo = pecho / 2;
        var medioCuello = Math.min(medioCuerpo * 0.42, cuello / 4.6);
        var hondoCuello = Math.max(4.5, cuello / 6.5);

        if (conCapucha) {
            /* El escote de un hoodie es más abierto y más hondo: por ahí
               entra la cabeza con la capucha puesta. */
            medioCuello = medioCuerpo * 0.34;
            hondoCuello = Math.max(6, (m.alto_capucha || 34) * 0.22);
        }

        /* El hombro cae un poco, como en una prenda de verdad. En corte
           oversize cae más: es lo que se ve como "hombro caído". */
        var hombro   = medioCuerpo * 0.90;
        var caida    = 1.5 + medioCuerpo * 0.045;

        /* Cuanto más larga la manga, más cae. Una manga corta sale casi
           horizontal; una larga baja cerca de 45 grados. */
        var ang = 0.30 + Math.min(0.35, mangaL / 160);
        var mdx = mangaL * (1 - ang * 0.55);
        var mdy = mangaL * ang;

        var puno = { x: hombro + mdx, y: caida + mdy };

        /* La boca de la manga es perpendicular a su eje. */
        var norma = Math.sqrt(mdx * mdx + mdy * mdy) || 1;
        var px = (-mdy / norma) * mangaA;
        var py = (mdx / norma) * mangaA;

        var sisaY  = Math.max(caida + mdy * 0.55, largo * 0.30);
        var ruedo  = medioCuerpo * 1.02;

        var n = function (v) { return v.toFixed(2); };

        var d = [
            /* medio cuello, hombro izquierdo */
            'M', n(-medioCuello), 0,
            'Q', n(-medioCuello - (hombro - medioCuello) * 0.45), n(caida * 0.30),
                 n(-hombro), n(caida),
            /* manga izquierda */
            'L', n(-puno.x), n(puno.y),
            'L', n(-(puno.x + px)), n(puno.y + py),
            /* de la boca de la manga a la axila */
            'Q', n(-(hombro * 0.86)), n(sisaY - 2), n(-medioCuerpo), n(sisaY),
            /* costado y ruedo */
            'L', n(-ruedo), n(largo),
            'Q', 0, n(largo + medioCuerpo * 0.07), n(ruedo), n(largo),
            /* subiendo por el otro costado */
            'L', n(medioCuerpo), n(sisaY),
            'Q', n(hombro * 0.86), n(sisaY - 2), n(puno.x + px), n(puno.y + py),
            'L', n(puno.x), n(puno.y),
            'L', n(hombro), n(caida),
            'Q', n(medioCuello + (hombro - medioCuello) * 0.45), n(caida * 0.30),
                 n(medioCuello), 0,
            /* escote */
            'Q', 0, n(hondoCuello), n(-medioCuello), 0,
            'Z'
        ].join(' ');

        $('cuerpo').setAttribute('d', d);
        $('cuerpo').setAttribute('fill', color);

        /* El rib del cuello va POR DENTRO del escote, siguiéndolo. */
        var r = 1.8;
        $('cuello').setAttribute('d',
            'M ' + n(-medioCuello + r * 0.5) + ' ' + n(r * 0.35)
            + ' Q 0 ' + n(hondoCuello - r) + ' ' + n(medioCuello - r * 0.5) + ' ' + n(r * 0.35));
        $('cuello').setAttribute('stroke', contraste(color));
        $('cuello').setAttribute('stroke-width', '1.6');

        /* La capucha: dos paneles vistos de frente, así que se dibuja
           su silueta con el ancho y el alto que declara la pieza. Es
           la misma medida que el motor usa para trazarla en la felpa. */
        var cap = $('capucha');

        if (conCapucha) {
            var cw = (m.ancho_capucha || 27) * 1.6;
            var ch = (m.alto_capucha  || 34) * 0.55;
            cap.style.display = '';
            cap.setAttribute('fill', color);
            cap.setAttribute('stroke', contraste(color));
            cap.setAttribute('d',
                'M ' + n(-cw / 2) + ' ' + n(hondoCuello * 0.5)
                + ' C ' + n(-cw / 2) + ' ' + n(-ch)
                + ' ' + n(cw / 2) + ' ' + n(-ch)
                + ' ' + n(cw / 2) + ' ' + n(hondoCuello * 0.5));
        } else {
            cap.style.display = 'none';
        }

        /* La pretina de rib: la franja de abajo. Va en otro rollo (0,90 m)
           y por eso tiene su propio escalón, aunque no se elija. */
        var pre = $('pretina');

        if (piezas.indexOf('pretina') !== -1) {
            var ap = m.alto_pretina || 6;
            pre.style.display = '';
            pre.setAttribute('stroke', contraste(color));
            pre.setAttribute('stroke-width', '1.2');
            pre.setAttribute('d',
                'M ' + n(-ruedo * 0.99) + ' ' + n(largo - ap)
                + ' L ' + n(ruedo * 0.99) + ' ' + n(largo - ap));
        } else {
            pre.style.display = 'none';
        }

        /* Bolsillo: solo si la pieza existe de verdad en el patrón. */
        var conBolsillo = piezas.indexOf('bolsillo') !== -1;
        var bolsillo = $('bolsillo');
        bolsillo.style.display = conBolsillo ? '' : 'none';

        if (conBolsillo) {
            var bw = m.ancho_bolsillo || 13;
            var bh = m.alto_bolsillo || 14;

            /* El canguro va centrado y abajo; el de pecho, arriba a un
               lado. Se distinguen por el ancho que declara la pieza. */
            var canguro = bw > medioCuerpo * 0.8;

            bolsillo.setAttribute('x', n(canguro ? -bw / 2 : -medioCuerpo * 0.60));
            bolsillo.setAttribute('y', n(canguro
                ? largo - bh - Math.max(4, largo * 0.09)
                : hondoCuello + largo * 0.16));
            bolsillo.setAttribute('width', n(bw));
            bolsillo.setAttribute('height', n(bh));
            bolsillo.setAttribute('stroke', contraste(color));
        }

        /* El cuadro se ajusta a la prenda: una manga larga necesita más
           ancho, un largo mayor necesita más alto. */
        var anchoTotal = 2 * (puno.x + Math.abs(px)) + 10;
        var altoTotal  = Math.max(largo + medioCuerpo * 0.09, puno.y + Math.abs(py)) + 14;

        /* Si hay capucha, el dibujo se sale por arriba: hay que darle
           sitio o queda cortada. */
        var arriba = conCapucha ? -((m.alto_capucha || 34) * 0.55) - 6 : -8;

        $('dibujo').setAttribute('viewBox',
            n(-anchoTotal / 2) + ' ' + n(arriba) + ' ' + n(anchoTotal)
            + ' ' + n(altoTotal - arriba - 8));

        $('medidaViva').textContent =
            Math.round(pecho) + ' cm de ancho · ' + Math.round(largo) + ' cm de largo';
    }
    /* Blanco o negro según lo oscuro que sea el color de la prenda. */
    function contraste(hex) {
        var r = parseInt(hex.substr(1, 2), 16);
        var g = parseInt(hex.substr(3, 2), 16);
        var b = parseInt(hex.substr(5, 2), 16);
        return (r * 299 + g * 587 + b * 114) / 1000 > 140 ? '#1a1a1a' : '#ffffff';
    }

    /* -----------------------------------------------------------------
       LA DECORACIÓN
       Cada técnica se dibuja distinta, porque se ven distinto de verdad:
       la serigrafía es plana, el alto relieve tiene volumen, el bordado
       tiene textura de hilo.
       ----------------------------------------------------------------- */

    function dibujarDecoracion(tipo, m, conBolsillo) {
        var g = $('deco');
        g.innerHTML = '';
        g.style.display = tipo === 'ninguna' ? 'none' : '';

        if (tipo === 'ninguna') { return; }

        /* Si hay bolsillo, el estampado baja al centro del pecho:
           es donde va en la vida real y evita que se pisen. */
        var cy = m.largo_total * (conBolsillo ? 0.50 : 0.34);
        var r  = Math.min(m.ancho_pecho * 0.20, 11);
        var ns = 'http://www.w3.org/2000/svg';
        var tinta = contraste(color);

        function nodo(tag, atrs) {
            var el = document.createElementNS(ns, tag);
            for (var k in atrs) { el.setAttribute(k, atrs[k]); }
            return el;
        }

        if (tipo === 'relieve') {
            /* Volumen: una sombra desplazada bajo la forma. */
            g.appendChild(nodo('circle', { cx: 0.9, cy: cy + 0.9, r: r, fill: tinta, opacity: 0.35 }));
            g.appendChild(nodo('circle', { cx: 0, cy: cy, r: r, fill: tinta }));
            g.appendChild(nodo('circle', { cx: -r * 0.28, cy: cy - r * 0.3, r: r * 0.22,
                fill: color, opacity: 0.55 }));
        } else if (tipo === 'bordado') {
            /* Textura de puntada: trazo discontinuo. */
            g.appendChild(nodo('circle', { cx: 0, cy: cy, r: r,
                fill: 'none', stroke: tinta, 'stroke-width': 2.4, 'stroke-dasharray': '2.2 1.6' }));
            g.appendChild(nodo('circle', { cx: 0, cy: cy, r: r * 0.55,
                fill: 'none', stroke: tinta, 'stroke-width': 1.8, 'stroke-dasharray': '1.8 1.4' }));
        } else if (tipo === 'dtf') {
            /* A todo color: degradado. */
            var defs = nodo('defs', {});
            var lg = nodo('linearGradient', { id: 'gdtf', x1: '0', y1: '0', x2: '1', y2: '1' });
            lg.appendChild(nodo('stop', { offset: '0%', 'stop-color': '#e8a33d' }));
            lg.appendChild(nodo('stop', { offset: '55%', 'stop-color': '#c94f7c' }));
            lg.appendChild(nodo('stop', { offset: '100%', 'stop-color': '#4a6fd4' }));
            defs.appendChild(lg);
            g.appendChild(defs);
            g.appendChild(nodo('circle', { cx: 0, cy: cy, r: r, fill: 'url(#gdtf)' }));
        } else {
            /* Serigrafía: plana, un solo color. */
            g.appendChild(nodo('circle', { cx: 0, cy: cy, r: r, fill: tinta }));
        }
    }

    /* -----------------------------------------------------------------
       PINTAR EL RESULTADO
       ----------------------------------------------------------------- */

    function pintar(d) {
        dibujar(d.medidas, d.piezas);
        dibujarDecoracion(elecciones.decoracion, d.medidas, d.piezas.indexOf('bolsillo') !== -1);

        $('costo').textContent = pesos(d.costo);
        $('inversion').textContent = pesos(d.inversion);
        $('cantidadTxt').textContent = elecciones.cantidad;

        /* En qué se va la plata, en palabras corrientes. */
        var etiquetas = {
            tela: 'La tela',
            decoracion: 'Lo que le pusiste encima',
            detalles: 'Marquilla, hilo y empaque',
            confeccion: 'Que te la cosan'
        };

        var ul = $('desglose');
        ul.innerHTML = '';

        Object.keys(etiquetas).forEach(function (k) {
            if (!d.grupos[k]) { return; }
            var li = document.createElement('li');
            li.innerHTML = '<span>' + etiquetas[k] + '</span><b>' + pesos(d.grupos[k]) + '</b>';
            ul.appendChild(li);
        });

        var liTela = document.createElement('li');
        liTela.className = 'sutil';
        liTela.innerHTML = '<span>Se gastan ' + d.metros_und.toString().replace('.', ',')
            + ' m por camiseta</span><b>' + d.metros.toString().replace('.', ',') + ' m en total</b>';
        ul.appendChild(liTela);

        pintarEscala(d.escala);
        pintarTallas(d.tallas, d.perdida, d.eje);
        pintarEje(d.eje);
        pintarSaltos(d.eje);
        pintarAviso(d.aviso);
    }

    function pintarEscala(escala) {
        var caja = $('escala');
        caja.innerHTML = '';

        var mayor = Math.max.apply(null, escala.map(function (p) { return p.costo; }));

        escala.forEach(function (p) {
            var fila = document.createElement('div');
            fila.className = 'escala-fila' + (p.actual ? ' escala-actual' : '');
            fila.innerHTML =
                '<span class="escala-n">' + p.unidades + '</span>' +
                '<span class="escala-barra"><i style="width:' +
                    ((p.costo / mayor) * 100).toFixed(1) + '%"></i></span>' +
                '<span class="escala-p">' + pesos(p.costo) + '</span>';
            caja.appendChild(fila);
        });
    }

    function pintarTallas(tallas, perdida, eje) {
        var caja = $('tallas');
        caja.innerHTML = '';

        /* Dónde cruza cada talla, según el eje del escalón, y si con la
           elección de ahora ya lo cruzó. Es la mitad que faltaba del
           argumento: no basta con decir que las grandes cuestan más — hay
           que decir POR QUÉ y desde cuándo. */
        var cruce = {};
        var fuera = (eje && eje.fuera_de_regla) || {};
        var elegido = null;

        if (eje && eje.fichas) {
            eje.fichas.forEach(function (f) {
                if (f.elegida) { elegido = f.valor_cm; }
            });

            eje.marcas.forEach(function (m) {
                /* Si una talla cruza varias veces, manda el primer cruce
                   que ya se pasó; si no se pasó ninguno, el más cercano. */
                var previo = cruce[m.talla];
                if (previo === undefined || m.medida_cm < previo) {
                    cruce[m.talla] = m.medida_cm;
                }
            });
        }

        tallas.forEach(function (t) {
            var d = document.createElement('div');
            d.className = 'talla';

            var linea = '';
            var corte = cruce[t.talla];

            if (corte !== undefined && elegido !== null) {
                var ya = elegido >= corte;
                d.className += ya ? ' talla-cruzada' : '';
                linea = '<span class="talla-u' + (ya ? ' cruzada' : '') + '">'
                    + (ya ? 'ya saltó · ' : 'salta en ')
                    + corte.toString().replace('.', ',') + ' cm</span>';
            } else if (fuera[t.talla] === 'antes') {
                /* Su escalón queda a la izquierda de la primera opción:
                   ya lo cruzó desde antes de empezar. Es el caso de la XL,
                   que es la que más pecho suma. Callarlo sería peor que
                   decirlo: la talla más cara se quedaba sin explicación. */
                d.className += ' talla-cruzada';
                linea = '<span class="talla-u cruzada">saltó desde la primera</span>';
            } else if (fuera[t.talla] === 'despues') {
                linea = '<span class="talla-u">no salta con ninguna</span>';
            }

            d.innerHTML =
                '<span class="talla-n">' + t.talla + '</span>' +
                '<span class="talla-c">' + pesos(t.costo) + '</span>' +
                '<span class="talla-d">' + (t.sobrecosto > 0
                    ? '+' + pesos(t.sobrecosto)
                    : 'la más barata') + '</span>' +
                linea;

            caja.appendChild(d);
        });

        /* La pérdida, y por qué es la que es. Un número solo no explica
           nada; con la causa al lado, sí. */
        var texto = '';

        if (perdida > 0) {
            texto = 'Si vendes todas al mismo precio, en este pedido dejas de ganar <strong>'
                + pesos(perdida) + '</strong>.';

            var cruzadas = 0;
            var total = 0;

            tallas.forEach(function (t) {
                total++;
                if (fuera[t.talla] === 'antes'
                    || (cruce[t.talla] !== undefined && elegido !== null && elegido >= cruce[t.talla])) {
                    cruzadas++;
                }
            });

            if (cruzadas > 0 && cruzadas < total) {
                texto += ' Es tanto porque el corte que elegiste deja '
                    + (cruzadas === 1 ? 'una talla' : cruzadas + ' tallas')
                    + ' al otro lado del escalón y '
                    + (total - cruzadas === 1 ? 'la otra no' : 'las demás no') + '.';
            }
        }

        $('perdida').innerHTML = texto;
    }

    /* -----------------------------------------------------------------
       EL EJE DEL ESCALÓN
       Las cuatro fichas de corte son coordenadas: 48, 52, 56 y 60 cm de
       ancho de pecho. Debajo se pinta la regla con el punto exacto donde
       cada talla deja de caber a lo ancho del rollo.

       Lo que hay que mirar: al cambiar de tela, los puntos NO se mueven y
       las marcas SÍ. Ahí queda demostrado que dónde cae el salto lo
       decide el ancho del rollo, no el diseño.
       ----------------------------------------------------------------- */

    function pintarEje(eje) {
        var caja = $('eje');

        if (!eje || !eje.fichas || !eje.fichas.length) {
            caja.hidden = true;
            return;
        }

        caja.hidden = false;

        /* Los puntos de cada opción. */
        var puntos = $('ejePuntos');
        puntos.innerHTML = '';

        eje.fichas.forEach(function (f) {
            var p = document.createElement('span');
            p.className = 'eje-punto' + (f.elegida ? ' elegido' : '');
            p.style.left = f.posicion + '%';
            p.title = f.nombre + ' · ' + f.valor_cm + ' cm de ancho de pecho';
            puntos.appendChild(p);

            /* El nombre debajo. Sin esto el eje no se conecta con las
               fichas de arriba cuando estas van en dos filas. */
            var n = document.createElement('span');
            n.className = 'eje-nombre';
            n.style.left = f.posicion + '%';
            n.innerHTML = '<b>' + f.nombre + '</b><span class="cm">' + f.valor_cm + ' cm</span>';
            puntos.appendChild(n);
        });

        /* Las marcas de umbral. */
        var marcas = $('ejeMarcas');
        marcas.innerHTML = '';

        var ultimoRotulo = -99;

        eje.marcas.forEach(function (m) {
            var raya = document.createElement('span');
            raya.className = 'eje-marca';
            raya.style.left = m.posicion + '%';
            raya.title = m.talla + ': ' + m.piezas.join(' y ') + ' pasan de '
                + m.piezas_antes + ' a ' + m.piezas_despues + ' por fila';
            marcas.appendChild(raya);

            var rot = document.createElement('span');
            rot.className = 'eje-marca-rotulo';
            rot.style.left = m.posicion + '%';
            rot.textContent = m.talla;

            /* Si dos rótulos se encabalgan, se calla el segundo: la raya
               sigue ahí, que es el dato. */
            if (m.posicion - ultimoRotulo < 5.5) {
                rot.className += ' muda';
            } else {
                ultimoRotulo = m.posicion;
            }

            marcas.appendChild(rot);
        });

        /* El pie explica la regla sin jerga. */
        var pie = $('ejePie');
        var rollo = (eje.ancho_rollo_cm / 100).toFixed(2).replace('.', ',');

        if (!eje.marcas.length) {
            pie.innerHTML = 'En un rollo de <b>' + rollo + ' m</b> ninguna talla cambia de '
                + 'escalón entre estas cuatro opciones. Puedes moverte con libertad.';
            return;
        }

        var tallas = [];
        eje.marcas.forEach(function (m) {
            if (tallas.indexOf(m.talla) === -1) { tallas.push(m.talla); }
        });

        pie.innerHTML = 'Cada raya es el punto donde una talla deja de caber igual a lo ancho '
            + 'del rollo de <b>' + rollo + ' m</b>. Pasado ese punto la tela de esa talla no '
            + 'sube un poco: <b>salta</b>. Aquí cruzan '
            + (tallas.length === 1 ? 'la talla ' : 'las tallas ') + tallas.join(', ') + '.';
    }

    /* La insignia de cada ficha: cuánta tela más gasta esa opción.
       Dice TELA y no pesos a propósito — el consumo es la causa y es
       barato de calcular; el costo es la consecuencia y es ruidoso. */

    function pintarSaltos(eje) {
        var radio = document.querySelector('input[name="corte"]');
        if (!radio) { return; }

        var fs = radio.closest('fieldset');

        fs.querySelectorAll('.ficha-salto').forEach(function (n) { n.remove(); });

        if (!eje || !eje.fichas) { return; }

        eje.fichas.forEach(function (f) {
            if (f.elegida || f.salto_pct === null || Math.abs(f.salto_pct) < 1) { return; }

            var input = fs.querySelector('input[value="' + f.clave + '"]');
            if (!input) { return; }

            var s = document.createElement('span');
            s.className = 'ficha-salto' + (f.salto_pct < 0 ? ' baja' : '');
            s.textContent = (f.salto_pct > 0 ? '+' : '')
                + f.salto_pct.toString().replace('.', ',') + ' % tela';
            input.closest('.ficha').appendChild(s);
        });
    }

    function pintarAviso(aviso) {
        var caja = $('avisoSalto');

        if (!aviso) { caja.hidden = true; return; }

        caja.hidden = false;
        caja.innerHTML =
            '<strong>Ojo con el siguiente escalón.</strong> Si la pides <em>'
            + aviso.siguiente.toLowerCase() + '</em>, en esta tela ya no caben igual las piezas: '
            + 'la tela sube <strong>' + aviso.salto_pct.toString().replace('.', ',')
            + ' %</strong> y el pedido te costaría <strong>' + pesos(aviso.diferencia_lote)
            + ' más</strong>.';
    }

    /* -----------------------------------------------------------------
       RECALCULAR
       ----------------------------------------------------------------- */

    function recalcular() {
        var mio = ++peticion;
        document.body.classList.add('calculando');

        fetch(datos.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(elecciones)
        })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (mio !== peticion) { return; }   // llegó tarde, ya no vale
                document.body.classList.remove('calculando');
                if (d.ok) { pintar(d); }
            })
            .catch(function () {
                document.body.classList.remove('calculando');
            });
    }

    function programar() {
        clearTimeout(temporizador);
        temporizador = setTimeout(recalcular, RETARDO);
    }

    /* -----------------------------------------------------------------
       CONTROLES
       ----------------------------------------------------------------- */

    $('controles').addEventListener('change', function (ev) {
        var campo = ev.target;

        if (campo.type !== 'radio') { return; }

        elecciones[campo.name] = campo.name === 'cantidad' || campo.name === 'tela'
            ? parseInt(campo.value, 10)
            : campo.value;

        /* La ficha elegida se marca al instante, sin esperar al servidor:
           el control tiene que responder aunque el precio tarde. */
        campo.closest('fieldset').querySelectorAll('.ficha').forEach(function (f) {
            f.classList.toggle('elegida', f.contains(campo));
        });

        programar();
    });

    $('paleta').addEventListener('click', function (ev) {
        var boton = ev.target.closest('.tono');

        if (!boton) { return; }

        color = boton.dataset.color;

        $('paleta').querySelectorAll('.tono').forEach(function (b) {
            b.classList.toggle('elegido', b === boton);
        });

        /* El color no cambia el precio: la tela cuesta lo mismo teñida de
           lo que sea. Así que se repinta sin ir al servidor. */
        if (ultimo) {
            dibujar(ultimo.medidas, ultimo.piezas);
            dibujarDecoracion(elecciones.decoracion, ultimo.medidas, ultimo.piezas.indexOf('bolsillo') !== -1);
        }
    });

    /* -----------------------------------------------------------------
       COMPARTIR
       La URL lleva la configuración entera, así que el enlace ES el
       diseño. No hace falta guardar nada en ningún sitio ni pedirle una
       cuenta a nadie.
       ----------------------------------------------------------------- */

    function urlDelDiseno() {
        var p = new URLSearchParams();
        p.set('r', 'disenar');

        Object.keys(elecciones).forEach(function (k) {
            p.set(k, elecciones[k]);
        });

        return location.origin + location.pathname + '?' + p.toString();
    }

    $('copiar').addEventListener('click', function () {
        var boton = this;
        var url = urlDelDiseno();

        function acusar(texto) {
            boton.textContent = texto;
            boton.classList.add('hecho');
            setTimeout(function () {
                boton.textContent = 'Copiar el enlace de este diseño';
                boton.classList.remove('hecho');
            }, 2400);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(
                function () { acusar('Copiado. Pégalo donde quieras.'); },
                function () { acusar('No se pudo copiar'); }
            );
            return;
        }

        /* Sin portapapeles —navegador viejo, o sin HTTPS— se selecciona
           para que la persona copie a mano. Peor, pero no roto. */
        var caja = document.createElement('input');
        caja.className = 'copiar-crudo';
        caja.value = url;
        boton.parentNode.insertBefore(caja, boton);
        caja.select();

        try {
            document.execCommand('copy');
            caja.remove();
            acusar('Copiado. Pégalo donde quieras.');
        } catch (e) {
            acusar('Cópialo de aquí arriba');
        }
    });

    /* -----------------------------------------------------------------
       ARRANQUE
       La página llega ya calculada desde el servidor: se ve el precio
       antes de que este archivo termine de ejecutarse.
       ----------------------------------------------------------------- */

    var ultimo = null;
    var pintarOriginal = pintar;

    pintar = function (d) { ultimo = d; pintarOriginal(d); };

    $('paleta').querySelector('.tono').classList.add('elegido');

    if (datos.inicial) {
        pintar(datos.inicial);
    } else {
        recalcular();
    }
})();
