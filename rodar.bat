@echo off
chcp 65001 >nul
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP nao encontrado. Abra este arquivo pelo terminal do Laragon. & pause & exit /b 1)

set "DB_INICIAR="
set "DB_PORT=3306"
for /f "usebackq tokens=1,* delims==" %%a in (`findstr /b /c:"DB_INICIAR=" /c:"DB_PORT=" .env`) do set "%%a=%%b"
if defined DB_INICIAR (
    set "DB_INICIAR=%DB_INICIAR:'=%"
    powershell -NoProfile -Command "exit [int](-not (New-Object Net.Sockets.TcpClient).ConnectAsync('127.0.0.1', %DB_PORT%).Wait(800))" || (
        echo Ligando o banco de dados...
        start "Agente - banco de dados" /min %DB_INICIAR%
        timeout /t 4 >nul
    )
)

start "Agente - telas" cmd /k php artisan serve --port=8000
start "Agente - escrita dos textos" cmd /k php artisan queue:work --timeout=3600 --tries=1
timeout /t 3 >nul
start "" http://localhost:8000
echo O agente esta rodando em http://localhost:8000
echo Para parar, feche as janelas que abriram.
