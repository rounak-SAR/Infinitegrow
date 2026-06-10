<?php
$html = file_get_contents('http://localhost/Infinitegrow/index.php');
$html = str_replace('http://localhost/Infinitegrow/', './', $html);
$html = preg_replace('/  \/\/ Fetch dynamic content from API.*?\.catch\(err => console\.error\(\'Error fetching frontend data:\', err\)\);/s', '', $html);
file_put_contents('index.html', $html);
echo "index.html regenerated safely!";
?>
