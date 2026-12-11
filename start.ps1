Set-Location $PSScriptRoot

Write-Host "Envoi SMTP Gmail (aucun mode LOG)." -ForegroundColor Cyan
$smtpUser = Read-Host "Adresse Gmail de l'expediteur"
$securePassword = Read-Host "Mot de passe d'application Gmail" -AsSecureString
$smtpPassword = ([System.Net.NetworkCredential]::new("", $securePassword)).Password
$clean = $smtpPassword -replace '\s', ''
if ($clean.Length -ne 16) {
    Write-Host "Le mot de passe d'application doit contenir 16 caracteres." -ForegroundColor Red
    exit 1
}
$env:SMTP_USER = $smtpUser
$env:SMTP_PASS = $clean
$env:MAIL_MODE = "smtp"

$env:APP_URL        = "http://localhost:8001"
$env:APP_DEBUG      = "1"
$env:MAIL_LOG_CODES = "0"

Remove-Variable smtpUser, securePassword, smtpPassword, clean

Write-Host "Gaming Rent demarre sur http://localhost:8001" -ForegroundColor Green

try {
    php -S localhost:8001 router.php
} finally {
    Remove-Item Env:SMTP_USER, Env:SMTP_PASS -ErrorAction SilentlyContinue
}