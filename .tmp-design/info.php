<?php
foreach (['.tmp-design/Tampilan__Tunotes/HOME.png', 'public/images/HOME.png'] as $f) {
    var_dump($f, getimagesize($f));
}
var_dump(extension_loaded('gd'), function_exists('imagecreatefrompng'));
