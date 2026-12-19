<?php
$files = ['HOME.png', 'My Notes.jpg', 'Notes Read.jpg', 'Study List.jpg', 'UPLOAD NOTES.jpg'];
foreach ($files as $f) {
    $src = '.tmp-design/Tampilan__Tunotes/' . $f;
    $info = getimagesize($src);
    $sw = $info[0]; $sh = $info[1];
    $img = $info[2] === IMAGETYPE_PNG ? imagecreatefrompng($src) : imagecreatefromjpeg($src);
    $tw = 1200;
    $th = (int) round($sh * $tw / $sw);
    $dst = imagecreatetruecolor($tw, $th);
    imagecopyresampled($dst, $img, 0, 0, 0, 0, $tw, $th, $sw, $sh);
    $out = '.tmp-design/' . preg_replace('/[^a-z0-9]+/i', '-', pathinfo($f, PATHINFO_FILENAME)) . '-preview.jpg';
    imagejpeg($dst, $out, 82);
    echo "$f {$sw}x{$sh} -> $out {$tw}x{$th}\n";
}
