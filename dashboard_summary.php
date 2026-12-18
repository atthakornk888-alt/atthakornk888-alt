<?php
/* =========================================================
   dashboard_summary.php : แดชบอร์ดสรุปข้อมูลเซลล์ปอ (KPI 7 ช่องเต็มจอ)
   ========================================================= */
session_start();
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

const SHEET_ID  = '1d_tbRf0kAT8F_FPNMQ2XsHPboY9BppeGBRRw4ZwsaTg';
const SHEET_GID = '0';

function getSheetData() {
    $url = 'https://docs.google.com/spreadsheets/d/' . SHEET_ID . '/export?format=csv&gid=' . SHEET_GID;
    $csv = @file_get_contents($url);
    if (!$csv) return [];

    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $csv);
    rewind($fh);
    
    $rows = [];
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        $rows[] = array_map('trim', $r);
    }
    fclose($fh);
    return $rows;
}

$rows = getSheetData();
$header = $rows[0] ?? [];
$dataRows = array_slice($rows, 1);
$totalRows = count($dataRows);

/* ===== ฟังก์ชันช่วยนับจำนวนตามสถานะจากหัวข้อคอลัมน์ ===== */
function countByStatus(array $header, array $rows, string $keyword): int {
    $colIndex = -1;
    foreach ($header as $i => $h) {
        if (mb_stripos($h, $keyword) !== false) {
            $colIndex = $i;
            break;
        }
    }
    if ($colIndex === -1) return 0;

    $count = 0;
    foreach ($rows as $r) {
        if (!empty($r[$colIndex])) $count++;
    }
    return $count;
}

// ตัวอย่างการดึงสถิติต่าง ๆ (หากหัวตารางในชีตมีคำเหล่านี้ ระบบจะนับให้อัตโนมัติ)
$totalCustomers = $totalRows; 
$installedCount = countByStatus($header, $dataRows, 'ติดตั้งสำเร็จ');
$pendingInstall = countByStatus($header, $dataRows, 'รอติดตั้ง');
$keyedInCount   = countByStatus($header, $dataRows, 'คีย์งาน');
$cancelledCount = countByStatus($header, $dataRows, 'ยกเลิก');
$paidCount      = countByStatus($header, $dataRows, 'จ่ายบิล');

// คำนวณ % NAD (ตัวอย่าง: (ยกเลิก / ทั้งหมด) * 100 หรือปรับสูตรตามต้องการ)
$nadPercent = $totalRows > 0 ? round(($cancelledCount / $totalRows) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>แดชบอร์ดรวม - เซลล์ปอ</title>
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #E4002B;
      --primary-dark: #B80022;
      --purple: #8E2DE2;
      --blue: #2F80ED;
      --green: #27AE60;
      --orange: #F2994A;
      --red-badge: #EB5757;
      --white: #FFFFFF;
      --bg: #F4F6F9;
      --text: #2D3748;
      --gray: #718096;
      --border: #E2E8F0;
      --shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
      --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

    body {
      font-family: 'Prompt', sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
    }

    header {
      background: linear-gradient(135deg, var(--primary) 0%, var(--purple) 100%);
      color: var(--white);
      padding: 24px 32px;
      box-shadow: 0 10px 30px rgba(228, 0, 43, 0.15);
      width: 100%;
    }

    .header-container {
      width: 100%;
      max-width: 1800px;
      margin: 0 auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
      flex-wrap: wrap;
    }

    .header-title h2 { font-size: 24px; font-weight: 600; letter-spacing: 0.5px; }
    .header-title p { font-size: 13px; opacity: 0.85; margin-top: 4px; }

    .btn-back {
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: #fff;
      padding: 10px 22px;
      border-radius: 50px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 500;
      text-decoration: none;
      backdrop-filter: blur(5px);
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-back:hover { background: rgba(255, 255, 255, 0.3); transform: translateY(-2px); }

    main {
      flex: 1;
      width: 100%;
      max-width: 1800px;
      margin: 0 auto;
      padding: 32px;
    }

    /* ===== KPI 7 ช่อง (Grid 4 คอลัมน์บนจอใหญ่) ===== */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      margin-bottom: 28px;
    }

    .kpi-card {
      background: var(--white);
      padding: 22px 24px;
      border-radius: 20px;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
      position: relative;
      overflow: hidden;
      transition: var(--transition);
    }
    .kpi-card:hover { transform: translateY(-4px); box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08); }

    .kpi-card::after {
      content: "";
      position: absolute;
      top: 0; left: 0; width: 6px; height: 100%;
      background: var(--primary);
    }
    .kpi-card.c1::after { background: var(--blue); }
    .kpi-card.c2::after { background: var(--green); }
    .kpi-card.c3::after { background: var(--orange); }
    .kpi-card.c4::after { background: var(--purple); }
    .kpi-card.c5::after { background: var(--red-badge); }
    .kpi-card.c6::after { background: #2D9CDB; }
    .kpi-card.c7::after { background: #9B51E0; }

    .kpi-card h4 {
      font-size: 13px;
      color: var(--gray);
      font-weight: 500;
      margin-bottom: 8px;
      margin-left: 8px;
    }
    .kpi-card .value {
      font-size: 26px;
      font-weight: 700;
      color: var(--text);
      margin-left: 8px;
    }

    /* ===== CONTENT CARD & TABLE ===== */
    .card {
      background: var(--white);
      border-radius: 24px;
      padding: 32px;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
      width: 100%;
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 16px;
    }

    .card h3 { font-size: 20px; font-weight: 600; color: #1A202C; }

    .search-box {
      padding: 12px 20px;
      border: 1.5px solid var(--border);
      border-radius: 14px;
      font-family: inherit;
      font-size: 14px;
      outline: none;
      width: 100%;
      max-width: 360px;
      transition: var(--transition);
      background: #FDFDFD;
    }
    .search-box:focus {
      border-color: var(--purple);
      box-shadow: 0 0 0 4px rgba(142, 45, 226, 0.1);
      background: var(--white);
    }

    .table-container {
      width: 100%;
      overflow-x: auto;
      border-radius: 16px;
      border: 1px solid var(--border);
      background: var(--white);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: 14px;
      white-space: nowrap;
    }

    th {
      background: #F8FAFC;
      font-weight: 600;
      color: #4A5568;
      padding: 16px 20px;
      border-bottom: 2px solid var(--border);
      position: sticky;
      top: 0;
      z-index: 10;
    }

    td {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      color: #2D3748;
    }

    tr:last-child td { border-bottom: none; }
    tr:hover td { background: #F8FAFC; }

    footer {
      text-align: center;
      padding: 24px;
      font-size: 13px;
      color: var(--gray);
      border-top: 1px solid var(--border);
      background: var(--white);
      width: 100%;
      margin-top: auto;
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 1200px) {
      .kpi-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 900px) {
      .kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 768px) {
      header { padding: 18px 16px; }
      .header-container { flex-direction: column; align-items: flex-start; gap: 12px; }
      main { padding: 16px 12px; }
      .card { padding: 18px; border-radius: 16px; }
      .card-header { flex-direction: column; align-items: stretch; gap: 12px; }
      .search-box { max-width: 100%; }
      .kpi-grid { grid-template-columns: 1fr; gap: 12px; margin-bottom: 20px; }
      .kpi-card { padding: 18px 20px; }
      th, td { padding: 12px 14px; font-size: 13px; }
    }
  </style>
</head>
<body>

  <header>
    <div class="header-container">
      <div class="header-title">
        <h2>📊 แดชบอร์ดข้อมูลเซลล์ปอ</h2>
        <p>แสดงผลสถิติและข้อมูลอัปเดตแบบเรียลไทม์จาก Google Sheet</p>
      </div>
      <a href="home.php" class="btn-back">← กลับหน้าเมนูหลัก</a>
    </div>
  </header>

  <main>
    <!-- KPI Cards 7 ช่อง -->
    <div class="kpi-grid">
      <div class="kpi-card c1">
        <h4>จำนวนลูกค้าทั้งหมด</h4>
        <div class="value"><?= number_format($totalCustomers) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">คน</span></div>
      </div>
      <div class="kpi-card c2">
        <h4>ติดตั้งสำเร็จ</h4>
        <div class="value"><?= number_format($installedCount) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">เคส</span></div>
      </div>
      <div class="kpi-card c3">
        <h4>รอติดตั้ง</h4>
        <div class="value"><?= number_format($pendingInstall) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">เคส</span></div>
      </div>
      <div class="kpi-card c4">
        <h4>คีย์งานเข้าระบบ</h4>
        <div class="value"><?= number_format($keyedInCount) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">เคส</span></div>
      </div>
      <div class="kpi-card c5">
        <h4>ยกเลิก</h4>
        <div class="value"><?= number_format($cancelledCount) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">เคส</span></div>
      </div>
      <div class="kpi-card c6">
        <h4>จำนวนลูกค้าจ่ายบิล</h4>
        <div class="value"><?= number_format($paidCount) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">คน</span></div>
      </div>
      <div class="kpi-card c7">
        <h4>% NAD</h4>
        <div class="value"><?= $nadPercent ?>%</div>
      </div>
    </div>

    <!-- ตารางแสดงข้อมูล -->
    <div class="card">
      <div class="card-header">
        <h3>รายการข้อมูลทั้งหมด</h3>
        <input type="text" id="searchInput" class="search-box" placeholder="🔍 ค้นหาข้อมูลในตาราง...">
      </div>

      <div class="table-container">
        <table id="summaryTable">
          <thead>
            <tr>
              <?php foreach ($header as $h): ?>
              <th><?= htmlspecialchars($h) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($dataRows)): ?>
            <tr><td colspan="<?= count($header) ?>" style="text-align:center; color:var(--gray); padding: 40px;">ไม่พบข้อมูลหรือยังไม่ได้แชร์ Google Sheet</td></tr>
            <?php else: ?>
              <?php foreach ($dataRows as $row): ?>
              <tr>
                <?php foreach ($header as $i => $h): ?>
                <td><?= htmlspecialchars($row[$i] ?? '-') ?></td>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer>
    © <?= date('Y') ?> Dashboard Summary Panel. All rights reserved.
  </footer>

  <script>
    document.getElementById('searchInput').addEventListener('input', function() {
      const keyword = this.value.toLowerCase();
      const rows = document.querySelectorAll('#summaryTable tbody tr');
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(keyword) ? '' : 'none';
      });
    });
  </script>
</body>
</html>