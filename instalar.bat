@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo.
echo === Agente de Conteudo: instalacao ===
echo.
where php >nul 2>nul || (echo PHP nao encontrado. Abra este arquivo pelo terminal do Laragon ou instale o PHP 8.3. & pause & exit /b 1)
where composer >nul 2>nul || (echo Composer nao encontrado. Abra este arquivo pelo terminal do Laragon. & pause & exit /b 1)
where npm >nul 2>nul || (echo Node nao encontrado. Instale o Node.js ou use o terminal do Laragon. & pause & exit /b 1)
php -r "exit(extension_loaded('pdo_mysql') ? 0 : 1);" || (echo Ative a extensao pdo_mysql do PHP no Laragon: menu PHP ^> Extensions ^> pdo_mysql. & pause & exit /b 1)

call composer install --no-interaction || goto erro
call npm install || goto erro
if not exist .env (
    copy .env.example .env >nul
    call php artisan key:generate || goto erro
)
echo.
echo O banco usado e o MariaDB (ou MySQL) do Laragon: clique em "Iniciar tudo" no Laragon antes de continuar.
echo Os dados de acesso ficam no arquivo .env (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD).
echo Se o banco agente_conteudo ainda nao existir, responda "yes" quando o Laravel perguntar se deve cria-lo.
pause
call php artisan migrate || goto erro
call npm run build || goto erro

echo.
echo Crie o seu usuario para entrar no agente:
set /p EMAIL=E-mail: 
call php artisan agente:usuario %EMAIL% || goto erro

echo.
echo Pronto! Coloque a chave da IA em LLM_API_KEY no arquivo .env
echo (ou use LLM_PROVIDER=demo para testar sem IA) e rode o rodar.bat.
pause
exit /b 0

:erro
echo.
echo Algo deu errado na instalacao. Veja a mensagem acima.
pause
exit /b 1
