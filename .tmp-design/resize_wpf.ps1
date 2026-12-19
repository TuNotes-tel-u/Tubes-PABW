Add-Type -AssemblyName PresentationCore
Add-Type -AssemblyName WindowsBase
$files = @('HOME.png', 'My Notes.jpg', 'Notes Read.jpg', 'Study List.jpg', 'UPLOAD NOTES.jpg')
foreach ($f in $files) {
    $path = (Resolve-Path ".tmp-design/Tampilan__Tunotes/$f").Path
    $bmp = New-Object System.Windows.Media.Imaging.BitmapImage
    $bmp.BeginInit()
    $bmp.DecodePixelWidth = 1400
    $bmp.UriSource = New-Object System.Uri($path)
    $bmp.CacheOption = [System.Windows.Media.Imaging.BitmapCacheOption]::OnLoad
    $bmp.EndInit()
    $name = [System.IO.Path]::GetFileNameWithoutExtension($f) -replace '[^a-zA-Z0-9]+', '-'
    $enc = New-Object System.Windows.Media.Imaging.JpegBitmapEncoder
    $enc.QualityLevel = 82
    $enc.Frames.Add([System.Windows.Media.Imaging.BitmapFrame]::Create($bmp))
    $out = Join-Path (Get-Location) ".tmp-design/$name-preview.jpg"
    $fs = [System.IO.File]::Create($out)
    $enc.Save($fs)
    $fs.Close()
    Write-Output "done $f -> $out $($bmp.PixelWidth)x$($bmp.PixelHeight)"
    $bmp = $null
    [GC]::Collect()
}
