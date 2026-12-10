param(
  [Parameter(Mandatory = $true)]
  [ValidateSet('restaurant', 'retail', 'hospitality', 'trade', 'travel', 'pharmacy', 'vtc', 'careers')]
  [string]$Surface,

  [int]$Port = 0
)

$ErrorActionPreference = 'Stop'

$surfacePorts = @{
  restaurant  = 3011
  retail      = 3012
  hospitality = 3013
  trade       = 3014
  travel      = 3015
  pharmacy    = 3016
  vtc         = 3017
  careers     = 3018
}

if ($Port -eq 0) {
  $Port = $surfacePorts[$Surface]
}

if ($Port -lt 1024 -or $Port -gt 65535) {
  throw 'Choose a local port between 1024 and 65535.'
}

if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
  throw 'npm is unavailable. Install Node.js 20 or newer, which includes npm.'
}

if (-not (Test-Path -LiteralPath 'node_modules/next/package.json')) {
  throw 'Web dependencies are not installed. Run npm ci from front/web first.'
}

$domainVariable = "NEXT_PUBLIC_SURFACE_DOMAIN_$($Surface.ToUpperInvariant())"
$previousDomain = [Environment]::GetEnvironmentVariable($domainVariable, 'Process')
$previousSiteUrl = [Environment]::GetEnvironmentVariable('NEXT_PUBLIC_SITE_URL', 'Process')
$exitCode = 0

try {
  # The proxy resolves localhost to only this surface in this dev process.
  [Environment]::SetEnvironmentVariable($domainVariable, 'localhost', 'Process')
  [Environment]::SetEnvironmentVariable('NEXT_PUBLIC_SITE_URL', "http://localhost:$Port", 'Process')

  Write-Host "Starting Leopardo $Surface at http://localhost:$Port"
  Write-Host 'Stop the unified or other surface dev server before starting this one.'
  & npm run dev -- --hostname 127.0.0.1 --port $Port
  $exitCode = $LASTEXITCODE
}
finally {
  [Environment]::SetEnvironmentVariable($domainVariable, $previousDomain, 'Process')
  [Environment]::SetEnvironmentVariable('NEXT_PUBLIC_SITE_URL', $previousSiteUrl, 'Process')
}

exit $exitCode
