param()

$ErrorActionPreference = "Stop"

try {
    $rawInput = [Console]::In.ReadToEnd()
    if ([string]::IsNullOrWhiteSpace($rawInput)) {
        Write-Output '{"decision":"allow"}'
        exit 0
    }

    $payload = $rawInput | ConvertFrom-Json
    $cmd = ""
    if ($null -ne $payload.toolCall -and $null -ne $payload.toolCall.args -and $null -ne $payload.toolCall.args.CommandLine) {
        $cmd = [string]$payload.toolCall.args.CommandLine
    }

    if ([string]::IsNullOrWhiteSpace($cmd)) {
        Write-Output '{"decision":"allow"}'
        exit 0
    }

    # 1. Hard deny: Destructive DB wipe or editing .vscode/settings.json
    if ($cmd -match '(?i)php\s+artisan\s+(migrate:fresh|db:wipe)(\s|$)') {
        $resp = @{
            decision = "deny"
            reason   = "Bi chan boi QLLH Harness: Cam chay migrate:fresh hoac db:wipe qua shell de bao ve du lieu DB."
        } | ConvertTo-Json -Compress
        Write-Output $resp
        exit 0
    }

    if ($cmd -match '(?i)\.vscode[/\\]settings\.json' -and $cmd -match '(?i)(>|Set-Content|Out-File|Add-Content|WriteAllText|sed\s+-i|code\s+)') {
        $resp = @{
            decision = "deny"
            reason   = "Bi chan boi QLLH Harness: Khong sua .vscode/settings.json tru khi nguoi dung yeu cau ro rang."
        } | ConvertTo-Json -Compress
        Write-Output $resp
        exit 0
    }

    # 2. Force ask: Git commit/push or potentially destructive operations
    if ($cmd -match '(?i)(^|[;&|\s])git\s+(commit|push)(\s|$)') {
        $resp = @{
            decision = "force_ask"
            reason   = "Xac nhan chay git commit/push theo yeu cau nguoi dung (dung git config cua thanh vien, khong gan AI agent)."
        } | ConvertTo-Json -Compress
        Write-Output $resp
        exit 0
    }

    if ($cmd -match '(?i)(^|[;&|\s])git\s+reset\s+--hard(\s|$)' -or
        $cmd -match '(?i)(^|[;&|\s])git\s+clean\s+-[a-zA-Z]*f' -or
        $cmd -match '(?i)php\s+artisan\s+migrate:rollback(\s|$)') {
        $resp = @{
            decision = "force_ask"
            reason   = "Lenh co nguy co mat du lieu/thay doi chua commit (git reset --hard / git clean -f / migrate:rollback). Can xac nhan."
        } | ConvertTo-Json -Compress
        Write-Output $resp
        exit 0
    }

    Write-Output '{"decision":"allow"}'
    exit 0
}
catch {
    # Fail-open on hook parser issues so agent loop never hangs
    Write-Output '{"decision":"allow"}'
    exit 0
}
