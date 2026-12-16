@echo off
REM Opens a public https tunnel to the local app so Safaricom can send M-Pesa
REM payment results back (needed to test STK push payments on this computer).
REM Keep this window open while testing. The app finds the tunnel by itself:
REM check Settings > Payments for the callback address it is using.
REM Usage: start-ngrok.bat          (app on port 8080)
REM        start-ngrok.bat 8091     (another port)

set PORT=%1
if "%PORT%"=="" set PORT=8080

ngrok http %PORT%
