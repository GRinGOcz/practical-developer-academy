@echo off
rem pda start|stop|status|... with the academy's own PHP or the system one.
set "PDA_PHP_EXE=%~dp0runtime\php\php.exe"
if not exist "%PDA_PHP_EXE%" set "PDA_PHP_EXE=php"
"%PDA_PHP_EXE%" "%~dp0bin\pda" %*
