/* =====================================================================
   TRAZO — Configurador en vivo
   ---------------------------------------------------------------------
   DOS RITMOS DISTINTOS, A PROPÓSITO
   ---------------------------------------------------------------------
   Consumo:  se pide a los 120 ms de dejar de mover. Es geometría pura,
             es barato, y es lo que tiene que responder al instante.

   Costo:    se pide a los 700 ms, y solo cuando el consumo ya se
             actualizó. Depende de mínimos de compra y curva de tallas,
             pesa más y sobre todo es más ruidoso: ver el precio saltando
             mientras se arrastra un control invita a jugar con el número
             en vez de diseñar la prenda.

   El aprendizaje que vale es el geométrico — que dos milímetros agregan
   medio metro de tela. El costo es la consecuencia, no la causa.

   Sin dependencias externas ni paso de compilación.
   ===================================================================== */

(function () {
    'use strict';

    var nodoDatos = document.getElementById('datos-configurador');

    if (!nodoDatos) {
        return;
    }

    var config = JSON.parse(nodoDatos.textContent);

    var RETARDO_CONSUMO = 120;
    var RETARDO_COSTO   = 700;

    /* Distancia, en cm, a la que una marca se considera «cerca». */
    var CERCANIA_CM = 1.0;

    var panel        = document.getElementById('panel-consumo');
    var cuerpoTallas = document.querySelector('#tabla-tallas tbody');
    var notaEstimados = document.getElementById('nota-estimados');

    /* Valor actual de cada medida. Arranca en lo que hay guardado. */
    var medidas = {};
    config.controles.forEach(function (control) {
        medidas[control.medida] = control.valor;
    });

    var temporizadorConsumo = null;
    var temporizadorCosto   = null;
    var peticionConsumo     = 0;
    var peticionCosto       = 0;

    /* ---------------------------------------------------------------
       Formato
       --------------------------------------------------------------- */

    function metros(valor) {
        return valor.toLocaleString('es-CO', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function pesos(valor) {
        return '$' + Math.round(valor).toLocaleString('es-CO');
    }

    /* ---------------------------------------------------------------
       Peticiones
       --------------------------------------------------------------- */

    function pedir(url, alTerminar, marcador) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': config.token
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                referencia_id: config.referenciaId,
                medidas: medidas
            })
        })
            .then(function (respuesta) { return respuesta.json(); })
            .then(function (datos) {
                /* Una respuesta que llegó tarde y ya no corresponde al
                   estado actual del control se descarta: si no, el
                   número parpadearía hacia atrás. */
                if (marcador() ) { return; }
                alTerminar(datos);
            })
            .catch(function () {
                panel.dataset.estado = 'error';
            });
    }

    function pedirConsumo() {
        var mio = ++peticionConsumo;
        panel.dataset.estado = 'calculando';

        pedir(config.urlConsumo, function (datos) {
            panel.dataset.estado = datos.ok ? 'listo' : 'error';

            if (!datos.ok) {
                mostrarError(datos.error);
                return;
            }

            pintarConsumo(datos);
            programarCosto();
        }, function () { return mio !== peticionConsumo; });
    }

    function pedirCosto() {
        var mio = ++peticionCosto;
        var caja = document.getElementById('consumo-costo');
        caja.dataset.estado = 'calculando';

        pedir(config.urlCosto, function (datos) {
            caja.dataset.estado = datos.ok ? 'listo' : 'error';

            if (datos.ok) {
                pintarCosto(datos);
            }
        }, function () { return mio !== peticionCosto; });
    }

    function programarConsumo() {
        clearTimeout(temporizadorConsumo);
        clearTimeout(temporizadorCosto);

        /* El costo se marca como desactualizado en cuanto se mueve algo,
           para que nadie lea un precio que ya no corresponde. */
        document.getElementById('consumo-costo').dataset.estado = 'pendiente';

        temporizadorConsumo = setTimeout(pedirConsumo, RETARDO_CONSUMO);
    }

    function programarCosto() {
        clearTimeout(temporizadorCosto);
        temporizadorCosto = setTimeout(pedirCosto, RETARDO_COSTO);
    }

    /* ---------------------------------------------------------------
       Pintado
       --------------------------------------------------------------- */

    function pintarConsumo(datos) {
        Object.keys(datos.telas).forEach(function (rol) {
            var caja = document.querySelector('.consumo-tela[data-rol="' + rol + '"]');

            if (!caja) { return; }

            var tela = datos.telas[rol];
            caja.querySelector('[data-campo="metros"]').textContent = metros(tela.metros);
            caja.querySelector('[data-campo="por_unidad"]').textContent = metros(tela.metros_por_unidad);
        });

        var campoUnidades = document.querySelector('[data-campo="unidades"]');
        if (campoUnidades) { campoUnidades.textContent = datos.unidades; }

        pintarTallas(datos.por_talla);
    }

    var ultimasTallas = [];

    function pintarTallas(porTalla) {
        ultimasTallas = porTalla;
        cuerpoTallas.innerHTML = '';

        porTalla.forEach(function (fila) {
            var tr = document.createElement('tr');
            tr.appendChild(celda(fila.talla));
            tr.appendChild(celda(String(fila.cantidad)));

            config.roles.forEach(function (rol) {
                var tela = fila.telas[rol];
                tr.appendChild(celda(tela ? metros(tela.metros_por_unidad) : '—'));
            });

            var tdCosto = celda('—');
            tdCosto.dataset.talla = fila.talla;
            tdCosto.className = 'celda-costo';
            tr.appendChild(tdCosto);

            cuerpoTallas.appendChild(tr);
        });
    }

    function celda(texto) {
        var td = document.createElement('td');
        td.textContent = texto;
        return td;
    }

    function pintarCosto(datos) {
        document.querySelector('[data-campo="costo"]').textContent  = pesos(datos.costo_promedio);
        document.querySelector('[data-campo="precio"]').textContent = pesos(datos.precio_sugerido);

        datos.tallas.forEach(function (fila) {
            var celdaCosto = cuerpoTallas.querySelector('.celda-costo[data-talla="' + fila.talla + '"]');
            if (celdaCosto) { celdaCosto.textContent = pesos(fila.costo_unitario); }
        });

        if (datos.proporcion_estimada > 0) {
            notaEstimados.textContent =
                'El ' + (datos.proporcion_estimada * 100).toFixed(1).replace('.', ',') +
                ' % de este costo usa precios del catálogo compartido, no confirmados por tu marca.';
        } else {
            notaEstimados.textContent = '';
        }
    }

    function mostrarError(texto) {
        var telas = document.getElementById('consumo-telas');
        telas.querySelectorAll('[data-campo="metros"]').forEach(function (nodo) {
            nodo.textContent = '—';
        });
        notaEstimados.textContent = texto || '';
    }

    /* ---------------------------------------------------------------
       Cercanía a un umbral

       No se muestra un mensaje que aparece y desaparece: eso se lee como
       error. Se resalta la marca del riel que se tiene al lado, que ya
       estaba ahí desde que cargó la página.
       --------------------------------------------------------------- */

    function actualizarCercania(bloque, control, valor) {
        var marcas = bloque.querySelectorAll('.marca-umbral');
        var aviso  = bloque.querySelector('[data-campo="cercania"]');
        var masCerca = null;
        var distanciaMinima = Infinity;

        control.marcas.forEach(function (marca, indice) {
            var distancia = Math.abs(marca.valor - valor);

            if (marcas[indice]) {
                marcas[indice].classList.toggle('marca-cruzada', valor > marca.valor);
                marcas[indice].classList.toggle('marca-cerca', distancia <= CERCANIA_CM);
            }

            if (distancia < distanciaMinima) {
                distanciaMinima = distancia;
                masCerca = marca;
            }
        });

        if (!aviso) { return; }

        if (masCerca && distanciaMinima <= CERCANIA_CM) {
            /* Texto corto: en un celular cualquier frase larga envuelve y
               descoloca la fila. El detalle completo está en la marca. */
            var quien = 'talla ' + masCerca.tallas.join('/') + ' · ' + masCerca.piezas.join(' y ');

            aviso.textContent = valor > masCerca.valor
                ? '✕ ' + quien + ': ' + masCerca.a + ' por fila'
                : '→ a ' + distanciaMinima.toFixed(1).replace('.', ',') + ' cm del borde · ' + quien;
            aviso.classList.add('visible');
        } else {
            aviso.textContent = '';
            aviso.classList.remove('visible');
        }
    }

    /* ---------------------------------------------------------------
       Enlazado de los controles
       --------------------------------------------------------------- */

    config.controles.forEach(function (control) {
        var bloque = document.querySelector('.control-medida[data-medida="' + control.medida + '"]');

        if (!bloque) { return; }

        var rango  = bloque.querySelector('[data-rol-control="rango"]');
        var numero = bloque.querySelector('[data-rol-control="numero"]');

        function aplicar(valor, origen) {
            valor = parseFloat(valor);

            if (isNaN(valor)) { return; }

            valor = Math.min(control.max, Math.max(control.min, valor));
            medidas[control.medida] = valor;

            if (origen !== 'rango')  { rango.value = valor; }
            if (origen !== 'numero') { numero.value = valor.toFixed(1); }

            actualizarCercania(bloque, control, valor);
            programarConsumo();
        }

        rango.addEventListener('input', function () { aplicar(this.value, 'rango'); });
        numero.addEventListener('input', function () { aplicar(this.value, 'numero'); });

        actualizarCercania(bloque, control, control.valor);
    });

    document.getElementById('restablecer').addEventListener('click', function () {
        config.controles.forEach(function (control) {
            var bloque = document.querySelector('.control-medida[data-medida="' + control.medida + '"]');
            medidas[control.medida] = control.valor;
            bloque.querySelector('[data-rol-control="rango"]').value = control.valor;
            bloque.querySelector('[data-rol-control="numero"]').value = control.valor.toFixed(1);
            actualizarCercania(bloque, control, control.valor);
        });

        programarConsumo();
    });

    /* Primer cálculo al abrir la página. */
    pedirConsumo();
})();
