Add-Type -AssemblyName System.Drawing
$files = @('HOME.png', 'My Notes.jpg', 'Notes Read.jpg', 'Study List.jpg', 'UPLOAD NOTES.jpg')
foreach ($f in $files) {
    $src = [System.Drawing.Image]::FromFile((Resolve-Path ".tmp-design/Tampilan__Tunotes/$f"))
    $max = 1400
    $ratio = [Math]::Min($max / $src.Width, $max / $src.Height)
    $w = [int]($src.Width * $ratio)
    $h = [int]($src.Height * $ratio)
    $bmp = New-Object System.Drawing.Bitmap($w, $h)
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.DrawImage($src, 0, 0, $w, $h)
    $name = [System.IO.Path]::GetFileNameWithoutExtension($f) -replace '[^a-zA-Z0-9]+', '-'
    $bmp.Save((Join-Path (Get-Location) ".tmp-design/$name-preview.jpg"), [System.Drawing.Imaging.ImageFormat]::Jpeg)
    $g.Dispose(); $bmp.Dispose(); $src.Dispose()
    Write-Output "done $f -> $name-preview.jpg ${w}x${h}"
}
