param(
    [ValidatePattern('^[a-z0-9][a-z0-9_-]*$')]
    [string]$ProjectName
)

$ErrorActionPreference = "Stop"
$wslArgs = @('--cd', $PSScriptRoot, '--exec', 'bash', './bin/setup-wsl')
if ($ProjectName) {
    $wslArgs += $ProjectName
}
wsl.exe @wslArgs
exit $LASTEXITCODE
