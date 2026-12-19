Add-Type -AssemblyName System.Drawing
foreach ($f in @('HOME.png','My Notes.jpg','Notes Read.jpg','Study List.jpg','UPLOAD NOTES.jpg')) {
    $fs = [System.IO.File]::OpenRead((Resolve-Path ".tmp-design/Tampilan__Tunotes/$f"))
    $img = [System.Drawing.Image]::FromStream($fs)
    Write-Output "$f $($img.Width)x$($img.Height)"
    $img.Dispose(); $fs.Close()
}
