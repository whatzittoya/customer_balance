@echo off
rem Point Member Sync: creates the Windows scheduled task that starts sync.php
rem every minute. Right-click this file and choose "Run as administrator".
setlocal
set "DIR=%~dp0"
set "PHP=%DIR%..\..\php\php.exe"
if exist "%DIR%data\php_path.txt" set /p PHP=<"%DIR%data\php_path.txt"
if not exist "%PHP%" (
    echo php.exe not found: %PHP%
    echo Open http://localhost/pointmember-sync/ in a browser and finish the setup first.
    pause
    exit /b 1
)
schtasks /Create /TN "PointMember Sync" /SC MINUTE /MO 1 /TR "\"%PHP%\" \"%DIR%sync.php\"" /RU SYSTEM /RL HIGHEST /F
if errorlevel 1 (
    echo.
    echo Failed. Right-click install-task.bat and choose "Run as administrator".
) else (
    echo.
    echo Installed. Switch the sync on and pick how often in the browser.
)
pause
