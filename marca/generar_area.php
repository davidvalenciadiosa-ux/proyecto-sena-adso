<?php
/**
 * Diagrama del area de seguridad. X = ancho del asta medido sobre el
 * contorno real (80 unidades de 240). El margen libre es 0,5 X.
 */
preg_match('/ d="([^"]+)"/', file_get_contents(__DIR__ . '/MOLDE_Symbol_Green.svg'), $m);
$d = $m[1];
$X = 80; $mg = $X / 2;                       // 40 unidades
$W = 240; $H = 203;
$svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="-76 -66 392 366" width="392" height="366">
  <style>
    .caja{fill:none;stroke:#1F5C4A;stroke-width:1.2;stroke-dasharray:6 4}
    .prohibido{fill:#DCE8E2;opacity:.55}
    .cota{stroke:#8A6A1F;stroke-width:1}
    .et{font:11px Manrope,sans-serif;font-weight:800;fill:#8A6A1F}
    .es{font:9px Manrope,sans-serif;fill:#5A6360}
  </style>
  <rect class="prohibido" x="-$mg" y="-$mg" width="320" height="283"/>
  <rect x="0" y="0" width="$W" height="$H" fill="#fff"/>
  <path fill="#1F5C4A" fill-rule="evenodd" d="$d"/>
  <rect class="caja" x="-$mg" y="-$mg" width="320" height="283"/>
  <rect class="caja" x="0" y="0" width="$W" height="$H" stroke="#A9B5B0" stroke-dasharray="3 3"/>

  <!-- cota de X: se proyecta el ancho del asta fuera del dibujo -->
  <line class="cota" x1="0" y1="170" x2="0" y2="238" stroke-dasharray="3 3"/>
  <line class="cota" x1="80" y1="170" x2="80" y2="238" stroke-dasharray="3 3"/>
  <line class="cota" x1="0" y1="232" x2="80" y2="232"/>
  <line class="cota" x1="0" y1="226" x2="0" y2="238"/>
  <line class="cota" x1="80" y1="226" x2="80" y2="238"/>
  <text class="et" x="40" y="250" text-anchor="middle">X</text>

  <!-- cota del margen superior -->
  <line class="cota" x1="120" y1="-40" x2="120" y2="0"/>
  <line class="cota" x1="114" y1="-40" x2="126" y2="-40"/>
  <line class="cota" x1="114" y1="0" x2="126" y2="0"/>
  <text class="et" x="130" y="-16">0,5 X</text>

  <line class="cota" x1="-40" y1="100" x2="0" y2="100"/>
  <line class="cota" x1="-40" y1="94" x2="-40" y2="106"/>
  <text class="et" x="-72" y="96">0,5 X</text>

  <text class="es" x="-70" y="272">X = ancho del asta = 80 de 240 unidades</text>
  <text class="es" x="-70" y="286">nada entra en la zona clara: ni texto, ni foto, ni borde, ni otro logo</text>
</svg>

SVG;
file_put_contents(__DIR__ . '/manual/area.svg', $svg);
echo "area.svg " . strlen($svg) . " bytes\n";
