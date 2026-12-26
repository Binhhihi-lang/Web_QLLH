[CmdletBinding()]
param(
    [ValidateSet("all", "dao-tao", "hoc-vu", "he-thong", "lich-hoc", "dang-ky", "diem", "thong-bao")]
    [string]$Module = "all"
)

$ErrorActionPreference = "Stop"
$RepoRoot = Split-Path -Parent $PSScriptRoot

Push-Location $RepoRoot
try {
    $branch = (git branch --show-current 2>$null)
    $changes = git status --short 2>$null

    Write-Host "=== QLLH CONTEXT SNAPSHOT ===" -ForegroundColor Cyan
    Write-Host "Nhanh hien tai : $branch"
    Write-Host "Module muc tieu: $Module"

    $handoffPath = Join-Path $RepoRoot ".agents/workspace/HANDOFF.md"
    $roadmapPath = Join-Path $RepoRoot ".agents/workspace/ROADMAP.json"
    if ((Test-Path $handoffPath) -or (Test-Path $roadmapPath)) {
        Write-Host "--- Bo nho lien phien (.agents/workspace) ---" -ForegroundColor Cyan
        if (Test-Path $handoffPath) {
            Write-Host "  - .agents/workspace/HANDOFF.md (doc dau phien)"
        }
        if (Test-Path $roadmapPath) {
            try {
                $rm = Get-Content $roadmapPath -Raw | ConvertFrom-Json
                $total = @($rm.items).Count
                $passed = @($rm.items | Where-Object { $_.passes -eq $true }).Count
                Write-Host "  - .agents/workspace/ROADMAP.json ($passed/$total hang muc PASS)"
            }
            catch {
                Write-Host "  - .agents/workspace/ROADMAP.json (can kiem tra cu phap JSON)" -ForegroundColor Yellow
            }
        }
    }
    Write-Host ""

    $ownersTouched = New-Object System.Collections.Generic.HashSet[string]
    if ($changes) {
        Write-Host "--- Thay doi dang co (git status --short) ---" -ForegroundColor Yellow
        foreach ($line in $changes) {
            Write-Host "  $line"
            $path = ($line -replace '^\s*\S+\s+', '').Trim()
            if ($path -match '^frontend/src/app/features/dao-tao/' -or $path -match '^frontend/src/app/routes/dao-tao\.' -or $path -match '^frontend/src/app/core/mock/.+dao-tao') {
                [void]$ownersTouched.Add("Duc Anh (FE Dao tao)")
            }
            elseif ($path -match '^frontend/src/app/features/hoc-vu/' -or $path -match '^frontend/src/app/features/dashboard/' -or $path -match '^frontend/src/app/routes/hoc-vu\.' -or $path -match '^frontend/src/app/core/mock/.+hoc-vu') {
                [void]$ownersTouched.Add("Dat (FE Hoc vu/Dashboard)")
            }
            elseif ($path -match '^frontend/src/app/(shared|core|features/(auth|he-thong|thung-rac))' -or $path -match '^docs/') {
                [void]$ownersTouched.Add("PM (Shared/Core/He thong/Docs)")
            }
            elseif ($path -match '^backend/.*(BuoiHoc|Lich|HoSo|Diem|DiemDanh|NhatKy)') {
                [void]$ownersTouched.Add("Tien (BE Lich/Diem/DiemDanh/HoSo/NhatKy)")
            }
            elseif ($path -match '^backend/') {
                [void]$ownersTouched.Add("PM (BE Con lai/Dang ky/Lop hoc phan)")
            }
        }
        Write-Host ""
        if ($ownersTouched.Count -gt 1) {
            Write-Host "[CANH BAO RANH GIOI] Thay doi hien tai cham qua nhieu vung so huu: $($ownersTouched -join ', ')" -ForegroundColor Magenta
            Write-Host ""
        }
    }
    else {
        Write-Host "--- Working tree sach ---" -ForegroundColor Green
        Write-Host ""
    }

    $moduleDocs = @{
        "dao-tao"   = @("docs/04-api-contract.md", "docs/05-screens.md", "docs/phan-cong-cong-viec.md")
        "hoc-vu"    = @("docs/04-api-contract.md", "docs/05-screens.md", "docs/phan-cong-cong-viec.md")
        "he-thong"  = @("docs/04-api-contract.md", "docs/05-screens.md", "docs/11-dac-ta-phan-quyen-khoa-ky-dashboard.md")
        "lich-hoc"  = @("docs/04-api-contract.md", "docs/lich-hoc-backend.md", "docs/05-screens.md")
        "dang-ky"   = @("docs/01-requirements.md", "docs/03-data-model.md", "docs/04-api-contract.md")
        "diem"      = @("docs/01-requirements.md", "docs/04-api-contract.md", "docs/06-test-plan.md")
        "thong-bao" = @("docs/12-chuc-nang-thong-bao.md", "docs/04-api-contract.md", "docs/05-screens.md")
        "all"       = @("docs/00-index.md", "docs/04-api-contract.md", "docs/05-screens.md", "docs/10-quy-trinh-lam-viec.md", "docs/tai-lieu-thiet-ke/02_System_Design/04_API_Specification.md", "docs/tai-lieu-thiet-ke/02_System_Design/02_Database_Design_Dictionary.md")
    }

    Write-Host "--- Tai lieu nen doc cho '$Module' ---" -ForegroundColor Cyan
    foreach ($d in $moduleDocs[$Module]) {
        if (Test-Path (Join-Path $RepoRoot $d)) {
            Write-Host "  - $d"
        }
    }

    $patterns = @{
        "dao-tao"   = @("frontend/src/app/features/dao-tao", "frontend/src/app/routes/dao-tao*")
        "hoc-vu"    = @("frontend/src/app/features/hoc-vu", "frontend/src/app/routes/hoc-vu*", "frontend/src/app/features/dashboard")
        "he-thong"  = @("frontend/src/app/features/he-thong", "frontend/src/app/features/thung-rac", "frontend/src/app/routes/he-thong*")
        "lich-hoc"  = @("backend/app/Services/*BuoiHoc*", "backend/app/Services/*Lich*", "backend/app/Http/Controllers/Api/*Lich*", "backend/app/Http/Controllers/Api/*BuoiHoc*")
        "dang-ky"   = @("backend/app/Services/*DangKy*", "backend/app/Http/Controllers/Api/*DangKy*", "backend/tests/Feature/*DangKy*")
        "diem"      = @("backend/app/Services/*Diem*", "backend/app/Http/Controllers/Api/*Diem*", "backend/tests/Feature/*Diem*")
        "thong-bao" = @("backend/app/*ThongBao*", "backend/app/Notifications", "frontend/src/app/features/thong-bao", "frontend/src/app/core/services/thong-bao*")
        "all"       = @("AGENTS.md", "backend/AGENTS.md", "frontend/AGENTS.md")
    }

    Write-Host ""
    Write-Host "--- Tep ma nguon lien quan ---" -ForegroundColor Cyan
    foreach ($p in $patterns[$Module]) {
        $fullPattern = Join-Path $RepoRoot $p
        $items = Get-Item -Path $fullPattern -ErrorAction SilentlyContinue
        foreach ($item in $items) {
            $rel = $item.FullName.Substring($RepoRoot.Length + 1) -replace '\\', '/'
            Write-Host "  - $rel"
        }
    }
}
finally {
    Pop-Location
}
