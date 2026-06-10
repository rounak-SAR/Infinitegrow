<?php
$pdf = file_get_contents('INFINITY GROWTH CLUB_.pdf');
// Extract text between () and [] in PDF streams roughly
preg_match_all('/\[(.*?)\]/', $pdf, $matches);
$text = '';
foreach($matches[1] as $m) {
    $clean = preg_replace('/[^a-zA-Z0-9\s.,!?-]/', '', $m);
    if (strlen($clean) > 5) $text .= $clean . "\n";
}
echo substr($text, 0, 5000);
