@echo off
chcp 65001 >nul
cd /d "%~dp0"
set "TW=bin\tailwindcss.exe"
if not exist %TW% (
    echo Baixando o Tailwind (executavel unico, sem Node)...
    if not exist bin mkdir bin
    powershell -NoProfile -Command "Invoke-WebRequest -UseBasicParsing https://github.com/tailwindlabs/tailwindcss/releases/download/v4.3.5/tailwindcss-windows-x64.exe -OutFile bin\tailwindcss.exe" || (echo Nao consegui baixar o Tailwind. & pause & exit /b 1)
)
%TW% -i resources\css\app.css -o public\css\app.css --minify %*
