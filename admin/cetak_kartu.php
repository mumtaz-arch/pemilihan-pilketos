<?php
require_once 'Core/init.php';

if(!isset($_SESSION['admin'])){
	header('Location: login.php');
    exit;
}

global $link;
// Fetch all voters data
$query = "SELECT * FROM data ORDER BY kelas ASC, nama2 ASC";
$result = mysqli_query($link, $query);

$voters = [];
while($row = mysqli_fetch_assoc($result)) {
    $voters[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Kartu Pemilih</title>
    <style>
        /* A4 paper setup */
        @page {
            size: A4;
            margin: 0; /* Let the layout handle margins to maximize precision */
        }
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            margin: 0;
            padding: 0;
            background: #525659; /* generic grey bg for non-print view */
        }
        
        .no-print {
            text-align: center;
            padding: 15px;
            background: #fff;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn-print {
            padding: 10px 20px;
            font-size: 16px;
            background: #0284c7;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-print:hover {
            background: #0369a1;
        }

        .book {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
        }

        .page {
            width: 210mm;
            height: 297mm;
            padding: 10mm 10mm; /* 10mm page margin */
            margin: 0 auto;
            background: #fff;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-wrap: wrap;
            align-content: flex-start;
            page-break-after: always;
        }

        /* 
           Page dimensions: 210 x 297
           Margins: 10mm each side -> Active area: 190mm x 277mm
           Cards per page: 10 (2 columns, 5 rows)
           Card Width: 91mm (leaves 4mm gap between cols)
           Card Height: 53mm (leaves 2mm gap between rows)
           91*2 = 182 + 8 (gap) = 190
           53*5 = 265 + 10 (gap) = 275 
        */

        .card {
            width: 91mm;
            height: 53mm;
            margin-bottom: 2.5mm;
            border: 1px solid #94a3b8;
            border-radius: 8px;
            background: #f8fafc;
            position: relative;
            overflow: hidden;
        }
        
        /* create gaps */
        .card:nth-child(2n) {
            margin-left: 8mm;
        }

        /* Design internals */
        .card-header {
            background: #0284c7;
            color: #fff;
            height: 12mm;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 3px solid #f59e0b;
        }
        .card-header img {
            height: 8mm;
            margin-right: 3mm;
        }
        .card-title {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .card-body {
            padding: 4px 10px;
            height: 38mm;
            position: relative;
            z-index: 10;
        }
        .info-row {
            display: flex;
            margin-bottom: 4px;
            font-size: 12px;
            align-items: center;
        }
        .info-label {
            font-weight: 700;
            width: 32mm;
            color: #334155;
            text-transform: uppercase;
        }
        .info-colon {
            width: 2mm;
            font-weight: bold;
        }
        .info-value {
            flex: 1;
            font-weight: 700;
            color: #1e40af;
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* The specific password layout with monospace to make it legible */
        .pass-value {
            font-family: Consolas, Monaco, monospace;
            background: #e2e8f0;
            padding: 1px 4px;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
            display: inline-block;
        }

        .card-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: #e2e8f0;
            padding: 2px 0;
            text-align: center;
            font-size: 9px;
            font-weight: 600;
            color: #475569;
            border-top: 1px solid #cbd5e1;
            z-index: 10;
        }

        /* Watermark design */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-size: 28px;
            font-weight: 900;
            color: rgba(2, 132, 199, 0.05); /* very faint blue opacity */
            white-space: nowrap;
            z-index: 0;
            pointer-events: none;
        }

        @media print {
            body, .book {
                background: transparent;
                margin: 0;
                padding: 0;
            }
            .page {
                box-shadow: none;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
            .card {
                /* Force background rendering in some finicky browsers */
                -webkit-print-color-adjust: exact;
                border-color: #64748b;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button class="btn-print" onclick="window.print();">🖨️ Cetak ke PDF</button>
        <p style="margin-top: 5px; color: #666; font-size: 14px;">(Pastikan Pengaturan Kertas adalah "A4" dan "Background graphics / Gambar Latar Belakang" telah di centang.)</p>
    </div>

    <div class="book">
        <?php 
        $cardsPerPage = 10;
        $totalVoters = count($voters);
        $totalPages = ceil($totalVoters / $cardsPerPage);
        
        for ($p = 0; $p < $totalPages; $p++): 
        ?>
        <div class="page">
            <?php 
            $start = $p * $cardsPerPage;
            $end = min($start + $cardsPerPage, $totalVoters);
            for ($i = $start; $i < $end; $i++): 
                $voter = $voters[$i];
            ?>
            <div class="card">
                <div class="watermark">E-PILKETOS SMP</div>
                <div class="card-header">
                    <img src="../Assets/img/icon.png" alt="Logo">
                    <div class="card-title">KARTU PEMILIH E-PILKETOS</div>
                </div>
                
                <div class="card-body">
                    <div class="info-row">
                        <div class="info-label">NAMA LENGKAP</div>
                        <div class="info-colon">:</div>
                        <div class="info-value"><?= htmlspecialchars($voter['nama2']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">KELAS</div>
                        <div class="info-colon">:</div>
                        <div class="info-value"><?= htmlspecialchars($voter['kelas']) ?></div>
                    </div>
                    <div style="margin-top: 4px; border-top: 1px dashed #cbd5e1; padding-top: 4px;"></div>
                    <div class="info-row">
                        <div class="info-label">ID / USERNAME</div>
                        <div class="info-colon">:</div>
                        <div class="info-value" style="font-size: 14px;"><?= htmlspecialchars($voter['nama']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">PASSWORD</div>
                        <div class="info-colon">:</div>
                        <div class="info-value "><span class="pass-value"><?= htmlspecialchars($voter['nis']) ?></span></div>
                    </div>
                </div>
                
                <div class="card-footer">
                    Gunakan ID dan Password ini untuk Login di E-Pilketos
                </div>
            </div>
            <?php endfor; ?>
        </div>
        <?php endfor; ?>
    </div>

    <script>
        // Trigger print menu automatically on valid browsers if requested
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        }
    </script>
</body>
</html>
