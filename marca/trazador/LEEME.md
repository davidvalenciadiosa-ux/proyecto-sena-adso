# Trazador de logotipo

Convierte un logo en bitmap en SVG de contorno real. No redibuja: sigue los
píxeles.

1. Copiar el PNG a una carpeta servida por Apache junto a `traza.html`
   y `guardar.php`, con el nombre `original.png`.
2. Abrir `traza.html` en el navegador. Escribe `salida.txt` con las rutas.
3. `php armar.php` arma los SVG finales.

Cómo funciona: clasifica los píxeles por matiz (verde de marca / gris del
descriptor), sigue cada contorno con **Moore-neighbour tracing** y lo
simplifica con **Douglas-Peucker** a 1,2 px. Los anillos internos que
encuentra el mismo recorrido hacen las contras de las letras, por eso los
trazados llevan `fill-rule="evenodd"` y no hace falta una pasada de huecos.

Resultado sobre el logo de MOLDE: 8 contornos verdes (símbolo + M O L D E)
y 43 grises (el descriptor), a partir de 265.875 píxeles de tinta.
