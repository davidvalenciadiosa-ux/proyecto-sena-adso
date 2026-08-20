<?php
/**
 * MOLDE Micro: la version para 16 px.
 * No es otro dibujo. Es el mismo contorno trazado, simplificado con una
 * tolerancia de 5 unidades sobre 240 — que es justo el tamano por debajo del
 * cual un detalle deja de existir a 16 px. Lo que sobrevive, sobrevive; lo
 * que desaparece, desaparece por aritmetica y no por gusto.
 */
$svg = file_get_contents(__DIR__ . '/MOLDE_Symbol_Green.svg');
preg_match('/ d="([^"]+)"/', $svg, $m);
preg_match_all('/(-?[\d.]+),(-?[\d.]+)/', $m[1], $p, PREG_SET_ORDER);
$pts = array_map(fn($q) => [(float)$q[1], (float)$q[2]], $p);

function dp(array $p, float $eps): array {
    if (count($p) < 3) return $p;
    [$ax, $ay] = $p[0]; [$bx, $by] = $p[count($p) - 1];
    $dx = $bx - $ax; $dy = $by - $ay; $den = hypot($dx, $dy) ?: 1;
    $dmax = 0; $ind = 0;
    for ($i = 1; $i < count($p) - 1; $i++) {
        $d = abs($dy * $p[$i][0] - $dx * $p[$i][1] + $bx * $ay - $by * $ax) / $den;
        if ($d > $dmax) { $dmax = $d; $ind = $i; }
    }
    if ($dmax > $eps) {
        $a = dp(array_slice($p, 0, $ind + 1), $eps);
        $b = dp(array_slice($p, $ind), $eps);
        return array_merge(array_slice($a, 0, -1), $b);
    }
    return [$p[0], $p[count($p) - 1]];
}
/** Igual que dp() pero para un anillo cerrado: se parte por el punto mas lejano. */
function dpCerrado(array $p, float $eps): array {
    $far = 0; $dm = -1;
    foreach ($p as $i => $q) {
        $d = ($q[0] - $p[0][0]) ** 2 + ($q[1] - $p[0][1]) ** 2;
        if ($d > $dm) { $dm = $d; $far = $i; }
    }
    $a = dp(array_slice($p, 0, $far + 1), $eps);
    $b = dp(array_merge(array_slice($p, $far), [$p[0]]), $eps);
    return array_merge(array_slice($a, 0, -1), array_slice($b, 0, -1));
}

$micro = dpCerrado($pts, 5.0);
$d = 'M' . implode('L', array_map(fn($q) => round($q[0], 1) . ',' . round($q[1], 1), $micro)) . 'Z';
$out = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 203" width="240" height="203"
     role="img" aria-label="MOLDE">
  <title>MOLDE Micro</title>
  <path fill="#1F5C4A" fill-rule="evenodd" d="$d"/>
</svg>

SVG;
file_put_contents(__DIR__ . '/MOLDE_Micro.svg', $out);
printf("maestro %d puntos  ->  micro %d puntos  (%d bytes)\n",
       count($pts), count($micro), strlen($out));
