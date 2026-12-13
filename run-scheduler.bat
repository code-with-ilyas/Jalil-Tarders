@echo off  
cd /d D:\laragon\www\jalil-traders  
"D:\laragon\bin\php\php-8.4.2-nts-Win32-vs17-x64\php.exe" artisan schedule:run >> storage\logs\scheduler.log 2>&1 
