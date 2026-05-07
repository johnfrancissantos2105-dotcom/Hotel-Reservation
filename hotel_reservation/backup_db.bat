@echo off
setlocal

set MYSQLDUMP_PATH=C:\xampp\mysql\bin\mysqldump.exe
set DB_NAME=hotel_reservation
set DB_USER=root
set DB_PASS=
set BACKUP_DIR=%~dp0backups

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

for /f "tokens=1-4 delims=/ " %%a in ("%date%") do set DATESTAMP=%%d-%%b-%%c
for /f "tokens=1-2 delims=: " %%a in ("%time%") do set TIMESTAMP=%%a%%b

set OUTPUT_FILE=%BACKUP_DIR%\%DB_NAME%_%DATESTAMP%_%TIMESTAMP%.sql

if "%DB_PASS%"=="" (
    "%MYSQLDUMP_PATH%" -u%DB_USER% %DB_NAME% > "%OUTPUT_FILE%"
) else (
    "%MYSQLDUMP_PATH%" -u%DB_USER% -p%DB_PASS% %DB_NAME% > "%OUTPUT_FILE%"
)

echo Backup created: %OUTPUT_FILE%
pause

