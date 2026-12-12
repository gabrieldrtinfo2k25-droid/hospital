@echo off
setlocal
set "php=C:\xampp\php\php.exe"
set "pasta=%LOCALAPPDATA%\HospitalSGA"
set "destino=%USERPROFILE%\Hospital-Backups"
if not exist "%php%" (
    echo PHP nao encontrado em C:\xampp\php. Confira onde o XAMPP foi instalado.
    goto erro
)
if not exist "%pasta%" mkdir "%pasta%"
if not exist "%pasta%" goto erro
copy /Y "%~dp0backup.php" "%pasta%\backup.php" >nul || goto erro
if exist "%~dp0mysql.ini" copy /Y "%~dp0mysql.ini" "%pasta%\mysql.ini" >nul
if errorlevel 1 goto erro
if exist "%pasta%\mysql.ini" goto personalizado
"%php%" "%pasta%\backup.php" "%destino%" || goto banco
schtasks /create /tn "HospitalSGA-Backup" /sc hourly /mo 2 /it /tr "\"%php%\" \"%pasta%\backup.php\" \"%destino%\"" /f || goto agenda
goto pronto
:personalizado
"%php%" "%pasta%\backup.php" "%destino%" "%pasta%\mysql.ini" || goto banco
schtasks /create /tn "HospitalSGA-Backup" /sc hourly /mo 2 /it /tr "\"%php%\" \"%pasta%\backup.php\" \"%destino%\" \"%pasta%\mysql.ini\"" /f || goto agenda
:pronto
echo Backup ativado. As copias ficam em "%destino%".
pause
exit /b 0
:banco
echo Confira se o MySQL esta ligado no XAMPP e se o banco hospital_sga foi importado.
goto erro
:agenda
echo A primeira copia foi salva, mas o Windows nao confirmou o agendamento.
:erro
pause
exit /b 1
