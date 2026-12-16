param(
    [Parameter(Mandatory)][string]$Servidor,
    [Parameter(Mandatory)][string]$Python,
    [Parameter(Mandatory)][string]$Log,
    [switch]$Verificar
)
$ErrorActionPreference = 'Stop'
$coletor = Join-Path $PSScriptRoot 'sefaz_beneficios.py'
$arquivo = New-TemporaryFile
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)
try {
    Add-Content -LiteralPath $Log -Encoding utf8 -Value ("[{0:yyyy-MM-dd HH:mm:ss}] Coleta semanal da SEFAZ-RJ" -f (Get-Date))
    & $Python $coletor --baixar $arquivo.FullName --navegador 2>&1 | Add-Content -LiteralPath $Log -Encoding utf8
    if ($LASTEXITCODE -ne 0) { throw 'Falha na coleta da SEFAZ-RJ.' }

    $remoto = 'bash ~/doerj/tools/beneficios_semanal.sh --fonte sefaz --arquivo -'
    if ($Verificar) { $remoto += ' --verificar' }
    Get-Content -LiteralPath $arquivo.FullName -Raw -Encoding utf8 |
        & ssh.exe -o BatchMode=yes -o ConnectTimeout=20 $Servidor $remoto 2>&1 | Add-Content -LiteralPath $Log -Encoding utf8
    if ($LASTEXITCODE -ne 0) { throw 'Falha ao validar ou gravar a coleta no servidor.' }
} catch {
    Add-Content -LiteralPath $Log -Encoding utf8 -Value $_.Exception.Message
    exit 1
} finally {
    Remove-Item -LiteralPath $arquivo.FullName
}
