@echo off
chcp 65001 >nul
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP nao encontrado. Abra este arquivo pelo terminal do Laragon. & pause & exit /b 1)
start "Agente - telas" cmd /k php artisan serve --port=8000
start "Agente - escrita dos textos" cmd /k php artisan queue:work --timeout=3600 --tries=1
timeout /t 3 >nul
start "" http://localhost:8000
echo O agente esta rodando em http://localhost:8000
echo Para parar, feche as duas janelas que abriram.
