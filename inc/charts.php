<?php
// Grafik SVG tanpa library eksternal: batang vertikal, batang horizontal, dan donat
function fmt_short($n) {
    $n = (float)$n;
    if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 1, ',', ''), '0'), ',') . ' jt';
    if ($n >= 1000) return round($n / 1000) . ' rb';
    return (string)round($n);
}
function chart_uid() { static $i = 0; return 'g' . (++$i); }

function bar_chart(array $labels, array $values, $w = 720, $h = 260, $c1 = '#fb923c', $c2 = '#ea580c') {
    $n = count($values);
    if ($n === 0) return '<p class="muted">Belum ada data pada periode ini.</p>';
    $max = max($values);
    if ($max <= 0) $max = 1;
    $pow = pow(10, floor(log10($max)));          // pembulatan skala sumbu-Y
    $f = $max / $pow;
    foreach ([1, 2, 3, 4, 6, 8, 10] as $nf) { if ($f <= $nf) break; }
    $max = $nf * $pow;
    $pl = 54; $pb = 34; $pt = 18; $pr = 10;
    $cw = $w - $pl - $pr; $ch = $h - $pt - $pb;
    $slot = $cw / $n; $bw = min(48, $slot * 0.62);
    $step = max(1, (int)ceil($n / 12));
    $id = chart_uid();
    $s = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" xmlns="http://www.w3.org/2000/svg" role="img">';
    $s .= '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs>';
    for ($i = 0; $i <= 4; $i++) {
        $y = $pt + $ch - ($ch * $i / 4);
        $s .= '<line x1="' . $pl . '" y1="' . $y . '" x2="' . ($w - $pr) . '" y2="' . $y . '" stroke="#e5e7eb" stroke-width="1"' . ($i ? ' stroke-dasharray="4 4"' : '') . '/>';
        $s .= '<text x="' . ($pl - 6) . '" y="' . ($y + 4) . '" font-size="11" fill="#6b7280" text-anchor="end">' . e(fmt_short($max * $i / 4)) . '</text>';
    }
    foreach ($values as $i => $v) {
        $x = $pl + $slot * $i + ($slot - $bw) / 2;
        $bh = $ch * ($v / $max);
        $y = $pt + $ch - $bh;
        $s .= '<rect class="bar" x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($bw, 1) . '" height="' . round($bh, 1) . '" rx="4" fill="url(#' . $id . ')"/>';
        if ($n <= 14 && $v > 0) {
            $s .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . round($y - 5, 1) . '" font-size="10" font-weight="bold" fill="#374151" text-anchor="middle">' . e(fmt_short($v)) . '</text>';
        }
        if ($i % $step === 0) {
            $s .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($h - 12) . '" font-size="11" fill="#6b7280" text-anchor="middle">' . e($labels[$i]) . '</text>';
        }
    }
    return $s . '</svg>';
}

function hbar_chart(array $labels, array $values, $w = 560, $c1 = '#60a5fa', $c2 = '#2563eb', $suffix = '') {
    $n = count($values);
    if ($n === 0) return '<p class="muted">Belum ada data pada periode ini.</p>';
    $max = max($values); if ($max <= 0) $max = 1;
    $rowH = 34; $lw = 232; $h = $n * $rowH + 8;
    $id = chart_uid();
    $s = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" xmlns="http://www.w3.org/2000/svg" role="img">';
    $s .= '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs>';
    foreach ($values as $i => $v) {
        $y = 4 + $i * $rowH;
        $bw = max(3, ($w - $lw - 70) * ($v / $max));
        $lab = mb_strlen($labels[$i]) > 30 ? mb_substr($labels[$i], 0, 29) . '…' : $labels[$i];
        $s .= '<text x="' . ($lw - 8) . '" y="' . ($y + 19) . '" font-size="12" fill="#374151" text-anchor="end">' . e($lab) . '</text>';
        $s .= '<rect class="bar" x="' . $lw . '" y="' . ($y + 5) . '" width="' . round($bw, 1) . '" height="20" rx="4" fill="url(#' . $id . ')"/>';
        $s .= '<text x="' . round($lw + $bw + 6, 1) . '" y="' . ($y + 19) . '" font-size="12" font-weight="bold" fill="#111827">' . e(fmt_short($v) . $suffix) . '</text>';
    }
    return $s . '</svg>';
}

function donut_chart(array $labels, array $values, $centerLabel = 'Total') {
    $total = array_sum($values);
    if (!$labels || $total <= 0) return '<p class="muted">Belum ada data.</p>';
    $palette = ['#ea580c', '#2563eb', '#16a34a', '#9333ea', '#f59e0b', '#0891b2', '#dc2626', '#64748b'];
    $r = 70; $circ = 2 * M_PI * $r; $off = 0;
    $s = '<svg class="chart" viewBox="0 0 520 230" width="100%" xmlns="http://www.w3.org/2000/svg" role="img">';
    $s .= '<circle cx="115" cy="115" r="' . $r . '" fill="none" stroke="#f3f4f6" stroke-width="36"/>';
    foreach ($values as $i => $v) {
        $len = $circ * $v / $total;
        $s .= '<circle cx="115" cy="115" r="' . $r . '" fill="none" stroke="' . $palette[$i % 8] . '" stroke-width="36" stroke-dasharray="' . round($len, 2) . ' ' . round($circ - $len, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '" transform="rotate(-90 115 115)"/>';
        $off += $len;
    }
    $s .= '<text x="115" y="112" font-size="22" font-weight="bold" fill="#111827" text-anchor="middle">' . e(number_format($total, 0, ',', '.')) . '</text>';
    $s .= '<text x="115" y="132" font-size="11" fill="#6b7280" text-anchor="middle">' . e($centerLabel) . '</text>';
    $rowH = min(28, 200 / max(1, count($values)));
    foreach ($values as $i => $v) {
        $y = 20 + $i * $rowH;
        $lab = mb_strlen($labels[$i]) > 22 ? mb_substr($labels[$i], 0, 21) . '…' : $labels[$i];
        $s .= '<rect x="250" y="' . $y . '" width="14" height="14" rx="3" fill="' . $palette[$i % 8] . '"/>';
        $s .= '<text x="272" y="' . ($y + 12) . '" font-size="12" fill="#374151">' . e($lab) . '</text>';
        $s .= '<text x="500" y="' . ($y + 12) . '" font-size="12" font-weight="bold" fill="#111827" text-anchor="end">' . round($v / $total * 100) . '%</text>';
    }
    return $s . '</svg>';
}
