param(
    [Parameter(Mandatory=$true)][string]$InputCsv,
    [string]$OutputCsv = "closing_siap_import.csv"
)

$lines = Get-Content $InputCsv -Encoding UTF8
$channels = @("KESELURUHAN","QONTAK","WHATSAPP","PENDATANG","TRIAL_CLASS","CORPORATE","EKSKUL")
$monthMap = @{
    "januari"="01";"februari"="02";"maret"="03";"april"="04";
    "mei"="05";"juni"="06";"juli"="07";"agustus"="08";
    "september"="09";"oktober"="10";"november"="11";"desember"="12"
}

$periode = "2026-01"
$rows = @("nama,periode,kanal,jumlah_leads,point,jumlah_peserta,closing_rate")

function Clean-Num($v) {
    if ([string]::IsNullOrWhiteSpace($v) -or $v -match "DIV/0|N/A|REF") { return "0" }
    return ($v -replace "%","" -replace ",","." -replace "[^\d\.]","")
}

foreach ($line in $lines) {
    # Deteksi delimiter koma atau titik koma (Excel Indonesia)
    $delim = if (($line -split ";").Count -gt ($line -split ",").Count) { ";" } else { "," }
    $cols = $line -split $delim | ForEach-Object { $_.Trim().Trim('"') }

    # Deteksi judul bulan (mis. "Januari 2026", "Februari 2026", dst.)
    foreach ($m in $monthMap.Keys) {
        if ($line -match "(?i)\b$m\s+(\d{4})\b") {
            $periode = "$($Matches[1])-$($monthMap[$m])"
        }
    }

    # Cari kolom nama SC (biasanya kolom ke-2 / index 1, atau index 0 jika tanpa kolom kosong)
    $nama = ""
    $startIdx = 2
    if ($cols.Count -gt 2 -and $cols[0] -eq "" -and $cols[1] -match "^[A-Za-z\s\.]+$") {
        $nama = $cols[1]
        $startIdx = 2
    } elseif ($cols.Count -gt 1 -and $cols[0] -match "^[A-Za-z\s\.]+$") {
        $nama = $cols[0]
        $startIdx = 1
    }

    # Skip header, judul, baris kosong, dan JUMLAH
    if (-not $nama -or $nama -match "(?i)^(SC|JUMLAH|TOTAL|LEADS|KESELURUHAN|NO)$") { continue }

    # Ambil 7 blok kanal (masing-masing 4 kolom: Leads, Point, Peserta, Rate)
    for ($i = 0; $i -lt $channels.Count; $i++) {
        $base = $startIdx + ($i * 4)
        if ($base + 3 -lt $cols.Count) {
            $leads   = Clean-Num $cols[$base]
            $point   = Clean-Num $cols[$base + 1]
            $peserta = Clean-Num $cols[$base + 2]
            $rate    = Clean-Num $cols[$base + 3]
            $rows += "$nama,$periode,$($channels[$i]),$leads,$point,$peserta,$rate"
        }
    }
}

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllLines((Join-Path (Get-Location) $OutputCsv), $rows, $utf8NoBom)
Write-Host "Selesai! File siap upload: $OutputCsv ($($rows.Count - 1) baris)"
