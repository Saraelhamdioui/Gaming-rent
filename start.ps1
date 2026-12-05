Set-Location $PSScriptRoot

$path = "$env:LOCALAPPDATA\GamingRent\smtp.xml"

if (!(Test-Path $path)) {
    Write-Host "Configuration SMTP introuvable." -ForegroundColor Red
    exit 1
}

$credential = Import-Clixml $path

$env:SMTP_USER = $credential.UserName
$env:SMTP_PASS = $credential.GetNetworkCredential().Password -replace '\s', ''

$env:MAIL_MODE = "smtp"
$env:APP_URL = "http://localhost:8001"
$env:APP_DEBUG = "1"
$env:MAIL_LOG_CODES = "1"

Write-Host "Gaming Rent - SMTP configure" -ForegroundColor Green

try {
    php -S localhost:8001 router.php
} finally {
    Remove-Item Env:SMTP_PASS -ErrorAction SilentlyContinue
}