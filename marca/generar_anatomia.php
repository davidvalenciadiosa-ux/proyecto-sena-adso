<?php
/**
 * Dibuja el simbolo trazado con las llamadas que nombran cada rasgo de
 * patronaje. Las coordenadas salen de medir el contorno, no de estimarlas.
 */
preg_match('/ d="([^"]+)"/', file_get_contents(__DIR__ . '/MOLDE_Symbol_Green.svg'), $m);
$d = $m[1];

// [texto, x del rotulo, y del rotulo, x del punto senalado, y del punto, anclaje]
$llamadas = [
    ['Hombro',                -8,  10,  62,   6, 'end'],
    ['cae hacia afuera',      -8,  20,  null, null, 'end'],
    ['Sisa',                  -8,  52,  31,  52, 'end'],
    ['el hueco del brazo, en el', -8, 62, null, null, 'end'],
    ['canto exterior de la pieza', -8, 70, null, null, 'end'],
    ['Piquete de registro',   -8, 100,   4,  86, 'end'],
    ['marca de union real',   -8, 110,  null, null, 'end'],
    ['Vertice',              248, 120, 120, 122, 'start'],
    ['donde encajan',        248, 130,  null, null, 'start'],
    ['las dos piezas',       248, 138,  null, null, 'start'],
    ['Piquete de dobladillo',248, 178,  58, 194, 'start'],
    ['abajo, en el pie',     248, 188,  null, null, 'start'],
];
$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-118 -14 486 236" width="486" height="236">' . "\n";
$svg .= '  <style>.t{font:9.5px Manrope,sans-serif;font-weight:800;fill:#103E32}'
      . '.s{font:8.5px Manrope,sans-serif;fill:#5A6360}'
      . '.g{stroke:#8A6A1F;stroke-width:.9;fill:none}.pt{fill:#8A6A1F}</style>' . "\n";
$svg .= "  <path fill=\"#1F5C4A\" fill-rule=\"evenodd\" d=\"$d\"/>\n";
foreach ($llamadas as [$txt, $tx, $ty, $px, $py, $anc]) {
    $clase = $px === null ? 's' : 't';
    $svg .= "  <text class=\"$clase\" x=\"$tx\" y=\"$ty\" text-anchor=\"$anc\">$txt</text>\n";
    if ($px !== null) {
        $x0 = $anc === 'end' ? $tx + 4 : $tx - 4;
        $svg .= "  <path class=\"g\" d=\"M$x0,{$ty}L" . ($anc === 'end' ? $px - 8 : $px + 8) . ",$py L$px,$py\"/>\n";
        $svg .= "  <circle class=\"pt\" cx=\"$px\" cy=\"$py\" r=\"2.2\"/>\n";
    }
}
$svg .= "</svg>\n";
file_put_contents(__DIR__ . '/manual/anatomia.svg', $svg);
echo "anatomia.svg  " . strlen($svg) . " bytes\n";
