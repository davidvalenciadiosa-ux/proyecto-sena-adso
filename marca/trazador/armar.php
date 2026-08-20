<?php
/**
 * Arma los SVG maestros de MOLDE a partir del contorno trazado del bitmap
 * original. No redibuja: cada punto sale de un pixel del archivo de David.
 */
$rutas = ['verde' => [], 'gris' => []];
foreach (file('salida.txt', FILE_IGNORE_NEW_LINES) as $l) {
    if (preg_match('/^(verde|gris)#(\d+)\|(.*)$/', $l, $m)) $rutas[$m[1]][] = $m[3];
}

/** Caja envolvente de un conjunto de rutas. */
function caja(array $ds): array {
    $x1 = $y1 = INF; $x2 = $y2 = -INF;
    foreach ($ds as $d) {
        preg_match_all('/(-?\d+),(-?\d+)/', $d, $p, PREG_SET_ORDER);
        foreach ($p as $q) {
            $x1 = min($x1, +$q[1]); $x2 = max($x2, +$q[1]);
            $y1 = min($y1, +$q[2]); $y2 = max($y2, +$q[2]);
        }
    }
    return [$x1, $y1, $x2, $y2];
}

/** Traslada y escala una ruta a un nuevo origen. */
function mover(string $d, float $dx, float $dy, float $k = 1): string {
    return preg_replace_callback('/(-?\d+),(-?\d+)/',
        fn($m) => round(($m[1] - $dx) * $k, 2) . ',' . round(($m[2] - $dy) * $k, 2), $d);
}

function svg(array $capas, array $caja, string $titulo, float $k = 1): string {
    [$x1, $y1, $x2, $y2] = $caja;
    $w = round(($x2 - $x1) * $k, 2); $h = round(($y2 - $y1) * $k, 2);
    $cuerpo = '';
    foreach ($capas as $color => $ds) {
        if (!$ds) continue;
        $d = implode(' ', array_map(fn($x) => mover($x, $x1, $y1, $k), $ds));
        $cuerpo .= "  <path fill=\"$color\" fill-rule=\"evenodd\" d=\"$d\"/>\n";
    }
    return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 $w $h\" width=\"$w\" height=\"$h\"\n"
         . "     role=\"img\" aria-label=\"MOLDE\">\n  <title>$titulo</title>\n$cuerpo</svg>\n";
}

// El simbolo es la ruta verde mas larga; el wordmark, el resto.
$simbolo  = [$rutas['verde'][0]];
$wordmark = array_slice($rutas['verde'], 1);
$desc     = $rutas['gris'];

$VERDE = '#1F5C4A'; $TINTA = '#2E3A40'; $BLANCO = '#FFFFFF'; $NEGRO = '#000000';
$dest = __DIR__ . '/svg/';
@mkdir($dest);

// escala: el simbolo original mide 499 px de ancho -> lo llevamos a 240
$cs = caja($simbolo);
$k  = 240 / ($cs[2] - $cs[0]);

$archivos = [
  'MOLDE_Symbol_Green.svg' => [[$VERDE => $simbolo], $cs, 'Simbolo MOLDE', $k],
  'MOLDE_Symbol_White.svg' => [[$BLANCO => $simbolo], $cs, 'Simbolo MOLDE negativo', $k],
  'MOLDE_Symbol_Black.svg' => [[$NEGRO => $simbolo], $cs, 'Simbolo MOLDE una tinta', $k],
  'MOLDE_Compact_Green.svg' => [[$VERDE => array_merge($simbolo, $wordmark)],
                                caja(array_merge($simbolo, $wordmark)), 'MOLDE compacto', 0.42],
  'MOLDE_Compact_White.svg' => [[$BLANCO => array_merge($simbolo, $wordmark)],
                                caja(array_merge($simbolo, $wordmark)), 'MOLDE compacto negativo', 0.42],
  'MOLDE_Primary_Green.svg' => [[$VERDE => array_merge($simbolo, $wordmark), $TINTA => $desc],
                                caja(array_merge($simbolo, $wordmark, $desc)), 'MOLDE principal', 0.42],
  'MOLDE_Primary_White.svg' => [[$BLANCO => array_merge($simbolo, $wordmark), '#C9D6D1' => $desc],
                                caja(array_merge($simbolo, $wordmark, $desc)), 'MOLDE principal negativo', 0.42],
];
foreach ($archivos as $n => [$capas, $cj, $t, $kk]) {
    file_put_contents($dest . $n, svg($capas, $cj, $t, $kk));
    printf("%-26s %6d bytes\n", $n, filesize($dest . $n));
}
printf("\nsimbolo original: %dx%d px  ->  %.3f:1\n", $cs[2]-$cs[0], $cs[3]-$cs[1],
       ($cs[2]-$cs[0]) / ($cs[3]-$cs[1]));
