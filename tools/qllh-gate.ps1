[CmdletBinding()]
param(
    [ValidateSet("changed", "be", "fe", "all")]
    [string]$Target = "changed",

    [string]$Filter = "",

    [ValidateSet("auto", "production", "development")]
    [string]$FeConfig = "auto",

    [switch]$SkipTests
)

$ErrorActionPreference = "Continue"
$RepoRoot = Split-Path -Parent $PSScriptRoot
$BackendDir = Join-Path $RepoRoot "backend"
$FrontendDir = Join-Path $RepoRoot "frontend"

$results = New-Object System.Collections.Generic.List[object]
$overallFailed = $false

function Add-GateResult {
    param(
        [string]$Step,
        [string]$Status,
        [double]$Seconds,
        [string]$Summary
    )
    $results.Add([pscustomobject]@{
        Step    = $Step
        Status  = $Status
        Seconds = [math]::Round($Seconds, 2)
        Summary = $Summary
    })
}

function Invoke-Step {
    param(
        [string]$Name,
        [string]$WorkDir,
        [scriptblock]$CommandBlock
    )
    $sw = [System.Diagnostics.Stopwatch]::StartNew()
    Push-Location $WorkDir
    try {
        $output = & $CommandBlock 2>&1 | Out-String
        $code = $LASTEXITCODE
    }
    finally {
        Pop-Location
        $sw.Stop()
    }

    $lines = ($output -split "`r?`n") | Where-Object { $_ -ne "" }
    if ($code -eq 0) {
        $summaryLine = ($lines | Select-Object -Last 3) -join " | "
        if ([string]::IsNullOrWhiteSpace($summaryLine)) { $summaryLine = "OK" }
        Add-GateResult -Step $Name -Status "PASS" -Seconds $sw.Elapsed.TotalSeconds -Summary $summaryLine
        return $true
    }
    else {
        Add-GateResult -Step $Name -Status "FAIL" -Seconds $sw.Elapsed.TotalSeconds -Summary "Exit code $code"
        Write-Host ""
        Write-Host "=== CHI TIET LOI: $Name ===" -ForegroundColor Red
        ($lines | Select-Object -Last 40) | ForEach-Object { Write-Host $_ }
        Write-Host "===================================" -ForegroundColor Red
        return $false
    }
}

$runBe = $false
$runFe = $false

if ($Target -eq "all") {
    $runBe = $true
    $runFe = $true
}
elseif ($Target -eq "be") {
    $runBe = $true
}
elseif ($Target -eq "fe") {
    $runFe = $true
}
else {
    Push-Location $RepoRoot
    $gitChanges = git status --porcelain 2>$null
    Pop-Location
    if ($gitChanges) {
        foreach ($line in $gitChanges) {
            if ($line -match '^\s*\S+\s+backend/') { $runBe = $true }
            if ($line -match '^\s*\S+\s+frontend/') { $runFe = $true }
        }
    }
    if (-not $runBe -and -not $runFe) {
        Write-Host "[QLLH Gate] Khong phat hien thay doi trong backend/ hoac frontend/. Bo qua." -ForegroundColor Yellow
        exit 0
    }
}

Write-Host "[QLLH Gate] Target=$Target | RunBE=$runBe | RunFE=$runFe | Filter='$Filter' | SkipTests=$SkipTests" -ForegroundColor Cyan

if ($runBe) {
    $okPint = Invoke-Step -Name "BE: Pint Style" -WorkDir $BackendDir -CommandBlock {
        php vendor/bin/pint --test
    }
    if (-not $okPint) { $overallFailed = $true }

    if (-not $SkipTests) {
        $okBeTest = Invoke-Step -Name "BE: PHPUnit" -WorkDir $BackendDir -CommandBlock {
            if ([string]::IsNullOrWhiteSpace($Filter)) {
                php artisan test
            }
            else {
                php artisan test --filter="$Filter"
            }
        }
        if (-not $okBeTest) { $overallFailed = $true }
    }
}

if ($runFe) {
    if ($FeConfig -eq "development") {
        $okBuild = Invoke-Step -Name "FE: Angular Build (dev)" -WorkDir $FrontendDir -CommandBlock {
            npx ng build --configuration development
        }
        if (-not $okBuild) { $overallFailed = $true }
    }
    elseif ($FeConfig -eq "production") {
        $okBuild = Invoke-Step -Name "FE: Angular Build (prod)" -WorkDir $FrontendDir -CommandBlock {
            npx ng build
        }
        if (-not $okBuild) { $overallFailed = $true }
    }
    else {
        $swProd = [System.Diagnostics.Stopwatch]::StartNew()
        Push-Location $FrontendDir
        try {
            $prodOutput = & { npx ng build } 2>&1 | Out-String
            $prodCode = $LASTEXITCODE
        }
        finally {
            Pop-Location
            $swProd.Stop()
        }

        if ($prodCode -eq 0) {
            $prodLines = ($prodOutput -split "`r?`n") | Where-Object { $_ -ne "" }
            $summaryLine = ($prodLines | Select-Object -Last 3) -join " | "
            Add-GateResult -Step "FE: Angular Build (prod)" -Status "PASS" -Seconds $swProd.Elapsed.TotalSeconds -Summary $summaryLine
        }
        elseif ($prodOutput -match 'ENOTFOUND fonts\.googleapis\.com|Inlining of fonts failed') {
            Write-Host "[QLLH Gate] Sandbox khong co mang (fonts.googleapis.com); chuyen sang ng build --configuration development..." -ForegroundColor Yellow
            $okDev = Invoke-Step -Name "FE: Angular Build (dev offline fallback)" -WorkDir $FrontendDir -CommandBlock {
                npx ng build --configuration development
            }
            if (-not $okDev) { $overallFailed = $true }
        }
        else {
            $prodLines = ($prodOutput -split "`r?`n") | Where-Object { $_ -ne "" }
            Add-GateResult -Step "FE: Angular Build (prod)" -Status "FAIL" -Seconds $swProd.Elapsed.TotalSeconds -Summary "Exit code $prodCode"
            Write-Host ""
            Write-Host "=== CHI TIET LOI: FE: Angular Build (prod) ===" -ForegroundColor Red
            ($prodLines | Select-Object -Last 40) | ForEach-Object { Write-Host $_ }
            Write-Host "===================================" -ForegroundColor Red
            $overallFailed = $true
        }
    }

    if (-not $SkipTests) {
        $okFeTest = Invoke-Step -Name "FE: Unit Tests" -WorkDir $FrontendDir -CommandBlock {
            if ([string]::IsNullOrWhiteSpace($Filter)) {
                npx ng test --watch=false
            }
            else {
                npx vitest run "$Filter"
            }
        }
        if (-not $okFeTest) { $overallFailed = $true }
    }
}

Write-Host ""
Write-Host "=== TONG KET QLLH QUALITY GATE ===" -ForegroundColor Cyan
foreach ($r in $results) {
    $tag = if ($r.Status -eq "PASS") { "[PASS]" } else { "[FAIL]" }
    Write-Host ("{0} {1} ({2}s) -> {3}" -f $tag, $r.Step, $r.Seconds, $r.Summary)
}

if ($overallFailed) {
    exit 1
}
exit 0
