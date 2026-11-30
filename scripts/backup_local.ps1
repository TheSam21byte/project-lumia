<#
.SYNOPSIS
    Respaldo seguro y no destructivo de la tienda local Project Lumia (MariaDB + wp-content).
.DESCRIPTION
    Exporta la base de datos WordPress/WooCommerce y empaqueta wp-content (plugins, temas,
    archivos multimedia) desde los contenedores Docker locales sin modificar datos existentes.
.EXAMPLE
    .\scripts\backup_local.ps1
#>
[CmdletBinding()]
param(
    [string]$DbContainer = "project_lumia-db-1",
    [string]$WpContainer = "project_lumia-wordpress-1",
    [string]$DbName = "wordpress",
    [string]$DbUser = "wp",
    [string]$DbPassword = "wp_pass",
    [string]$OutputRoot = "backups"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$backupDir = Join-Path $OutputRoot "local_$timestamp"
New-Item -ItemType Directory -Path $backupDir -Force | Out-Null

$sqlFile = Join-Path $backupDir "wordpress_db.sql"
$wpContentTar = Join-Path $backupDir "wp-content.tar.gz"
$manifestFile = Join-Path $backupDir "manifest.txt"

Write-Host ">> Verificando contenedores locales..." -ForegroundColor Cyan
$running = docker ps --format "{{.Names}}"
if ($running -notcontains $DbContainer) {
    throw "El contenedor de base de datos '$DbContainer' no está en ejecución."
}
if ($running -notcontains $WpContainer) {
    throw "El contenedor de WordPress '$WpContainer' no está en ejecución."
}

Write-Host ">> Respaldando base de datos MariaDB -> $sqlFile" -ForegroundColor Cyan
docker exec $DbContainer sh -c "mariadb-dump --single-transaction --routines --triggers --default-character-set=utf8mb4 -u'$DbUser' -p'$DbPassword' '$DbName'" | Set-Content -Path $sqlFile -Encoding UTF8

if ((Get-Item $sqlFile).Length -lt 1024) {
    throw "El archivo SQL generado parece vacío o incompleto."
}

Write-Host ">> Respaldando wp-content (plugins, temas, uploads) -> $wpContentTar" -ForegroundColor Cyan
docker exec $WpContainer tar -czf /tmp/wp-content.tar.gz -C /var/www/html wp-content
docker cp "${WpContainer}:/tmp/wp-content.tar.gz" $wpContentTar
docker exec $WpContainer rm -f /tmp/wp-content.tar.gz

if ((Get-Item $wpContentTar).Length -lt 1024) {
    throw "El archivo wp-content.tar.gz parece vacío o incompleto."
}

Write-Host ">> Generando manifiesto y checksums SHA256..." -ForegroundColor Cyan
$sqlHash = (Get-FileHash -Path $sqlFile -Algorithm SHA256).Hash
$tarHash = (Get-FileHash -Path $wpContentTar -Algorithm SHA256).Hash

@(
    "Project Lumia - Respaldo local"
    "Fecha: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss K')"
    "Contenedor DB: $DbContainer"
    "Contenedor WP: $WpContainer"
    "wordpress_db.sql SHA256: $sqlHash ($([math]::Round((Get-Item $sqlFile).Length / 1MB, 2)) MB)"
    "wp-content.tar.gz SHA256: $tarHash ($([math]::Round((Get-Item $wpContentTar).Length / 1MB, 2)) MB)"
) | Set-Content -Path $manifestFile -Encoding UTF8

Write-Host "`nRespaldo completado correctamente en: $backupDir" -ForegroundColor Green
Get-Content $manifestFile
