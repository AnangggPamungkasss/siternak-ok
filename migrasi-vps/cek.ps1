param(
    [Parameter(Mandatory=$true)]
    [ValidatePattern('^[a-zA-Z0-9][a-zA-Z0-9.:-]*$')]
    [string]$Server,
    [ValidateRange(1,65535)][int]$Port = 22
)
$ErrorActionPreference = 'Stop'
$scriptText = Get-Content -Raw -LiteralPath (Join-Path $PSScriptRoot 'cek.sh')
$scriptText.Replace("`r",'') | ssh -T -p $Port "root@$Server" "tr -d '\r' | bash -s"
if ($LASTEXITCODE -ne 0) { throw "Pemeriksaan SSH gagal ($LASTEXITCODE)." }
