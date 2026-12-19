<?php
$src = imagecreatefrompng('.tmp-design/Tampilan__Tunotes/HOME.png');
$sw = imagesx($src);
$sh = imagesy($src);
$tw = 1400;
$th = (int) round($sh * $tw / $sw);
$dst = imagecreatetruecolor($tw, $th);
imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $sw, $sh);
imagepng($dst, '.tmp-design/home-preview.png', 6);
echo "ok {$tw}x{$th}\n";
