#!/bin/bash
CHROME="/c/Users/reyhan/AppData/Local/Google/Chrome/Application/chrome.exe"
"$CHROME" --headless=new --disable-gpu --hide-scrollbars --allow-file-access-from-files --screenshot="C:/laragon/www/Tubes-PABW/.tmp-design/home-shot.png" --window-size=1400,960 "file:///C:/laragon/www/Tubes-PABW/.tmp-design/preview.html" >/dev/null 2>&1
ls -la "C:/laragon/www/Tubes-PABW/.tmp-design/home-shot.png"
