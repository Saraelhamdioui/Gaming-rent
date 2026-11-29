@echo off
REM Importe Database\schema.sql avec le PHP de XAMPP (MySQL doit être démarré)
C:\xampp\php\php.exe "%~dp0import_auto.php"
pause
