#requires -Version 5.1

<#
.SYNOPSIS
Loads the shared Windows Flutter/Android toolchain for the current PowerShell.

.DESCRIPTION
Dot-source this file from the repository root so Flutter and Gradle use the
JDK and Android SDK installed under the sibling tools directory. Set
VERINOX_TOOLS_ROOT first when the tools directory lives elsewhere.
#>

$ErrorActionPreference = 'Stop'

$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$toolsRoot = $env:VERINOX_TOOLS_ROOT
if ([string]::IsNullOrWhiteSpace($toolsRoot)) {
    $toolsRoot = Join-Path (Split-Path -Parent $repoRoot) 'tools'
}
$toolsRoot = [System.IO.Path]::GetFullPath($toolsRoot)

$javaHome = Join-Path $toolsRoot 'jdk-17'
$androidSdk = Join-Path $toolsRoot 'android-sdk'
$javaBin = Join-Path $javaHome 'bin'
$sdkManagerBin = Join-Path $androidSdk 'cmdline-tools\latest\bin'
$platformToolsBin = Join-Path $androidSdk 'platform-tools'
$flutterBin = Join-Path $toolsRoot 'flutter\bin'

$requiredPaths = @(
    (Join-Path $javaBin 'java.exe'),
    (Join-Path $sdkManagerBin 'sdkmanager.bat'),
    (Join-Path $platformToolsBin 'adb.exe')
)
$missingPaths = @($requiredPaths | Where-Object { -not (Test-Path -LiteralPath $_ -PathType Leaf) })
if ($missingPaths.Count -gt 0) {
    throw "Verinox Android tools are incomplete under '$toolsRoot': $($missingPaths -join ', ')"
}

$env:JAVA_HOME = $javaHome
$env:ANDROID_HOME = $androidSdk
$env:ANDROID_SDK_ROOT = $androidSdk
$env:ANDROID_USER_HOME = Join-Path $androidSdk '.android'
$env:GRADLE_USER_HOME = Join-Path (Split-Path -Parent $toolsRoot) '.gradle-verinox'
$env:FLUTTER_SUPPRESS_ANALYTICS = 'true'

$prependPaths = @($javaBin, $sdkManagerBin, $platformToolsBin)
if (Test-Path -LiteralPath (Join-Path $flutterBin 'flutter.bat') -PathType Leaf) {
    $prependPaths += $flutterBin
}
$existingPaths = @($env:Path -split ';' | Where-Object { $_ -and $_ -notin $prependPaths })
$env:Path = (@($prependPaths) + $existingPaths) -join ';'

Write-Host "Verinox Android environment loaded from '$toolsRoot'."
