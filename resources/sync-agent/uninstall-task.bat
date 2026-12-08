@echo off
rem Point Member Sync: removes the Windows scheduled task. Run as administrator.
schtasks /Delete /TN "PointMember Sync" /F
if errorlevel 1 (
    echo.
    echo Failed. Right-click uninstall-task.bat and choose "Run as administrator".
) else (
    echo.
    echo Removed. Automatic sync has stopped.
)
pause
