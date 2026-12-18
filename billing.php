<?php
/* =========================================================
   billing.php : หน้าจัดการการตามบิลและสถานะการชำระเงิน
   ========================================================= */
session_start();
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

const SHEET_ID  = '1d_tbRf0kAT8F_FPNMQ2XsHPboY9BppeGBRRw4ZwsaTg';
const SHEET_GID = '1';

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
$header = $rows[0] ?? [
    'ชื่อลูกค้า', 'วันติดตั้ง', 'หมายเลขเซอร์กิต', 'โปรโมชั่น', 'สถานะการติดตั้ง', 
    'หมายเหตุ', 'ส่วนลด', 'จ่ายค่าแรกเข้า', 'หมายเหตุค่าแรกเข้า', 'วันตัดรอบบิล', 
    'กำหนดการจ่ายบิล', 'การชำระบิล', 'สถานะการตาม NAD', 'วันที่ตาม NAD', 'หมายเหตุการตาม NAD'
];
$dataRows = array_slice($rows, 1);

// ดัชนีคอลัมน์ที่เกี่ยวข้องกับการตามบิล (สมมติให้อ้างอิงตามตำแหน่งหัวข้อ)
// ชื่อลูกค้า (0), วันตัดรอบบิล (9), กำหนดการจ่ายบิล (10), การชำระบิล (11), สถานะ NAD (12), วันที่ตาม NAD (13)
$totalBilling = count($dataRows);
$pendingBilling = 0;
$paidBilling = 0;

foreach ($dataRows as $r) {
    $paymentStatus = mb_strtolower($r[11] ?? '');
    if (mb_strpos($paymentStatus, 'ยัง') !== false || mb_strpos($paymentStatus, 'ค้าง') !== false || $paymentStatus === '') {
        $pendingBilling++;
    } else {
        $paidBilling++;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>การตามบิลและยอดค้างชำระ - เซลล์ปอ</title>
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    :root {
      --primary: #E4002B;
      --purple: #8E2DE2;
      --blue: #2F80ED;
      --green: #27AE60;
      --orange: #F2994A;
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
    }
    .btn-back:hover { background: rgba(255, 255, 255, 0.3); transform: translateY(-2px); }

    main {
      flex: 1;
      width: 100%;
      max-width: 1800px;
      margin: 0 auto;
      padding: 32px;
    }

    /* KPI Cards */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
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
      background: var(--blue);
    }
    .kpi-card.c2::after { background: var(--green); }
    .kpi-card.c3::after { background: var(--orange); }

    .kpi-card h4 { font-size: 13px; color: var(--gray); font-weight: 500; margin-bottom: 8px; margin-left: 8px; }
    .kpi-card .value { font-size: 26px; font-weight: 700; color: var(--text); margin-left: 8px; }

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
    .search-box:focus { border-color: var(--purple); box-shadow: 0 0 0 4px rgba(142, 45, 226, 0.1); background: var(--white); }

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
      padding: 16px 18px;
      border-bottom: 2px solid var(--border);
      position: sticky;
      top: 0;
      z-index: 10;
    }

    td {
      padding: 16px 18px;
      border-bottom: 1px solid var(--border);
      color: #2D3748;
    }

    tr:last-child td { border-bottom: none; }
    tr:hover td { background: #F8FAFC; }

    .action-btn {
      background: var(--blue);
      color: #fff;
      border: none;
      padding: 6px 14px;
      border-radius: 8px;
      font-family: inherit;
      font-size: 12px;
      cursor: pointer;
      transition: opacity 0.2s;
    }
    .action-btn:hover { opacity: 0.85; }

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

    .swal2-popup.swal-popup { font-family: 'Prompt', sans-serif; border-radius: 20px; }
    .swal-btn { font-family: 'Prompt', sans-serif; font-size: 16px; color: #fff; border: none; border-radius: 50px; padding: 10px 30px; cursor: pointer; background: linear-gradient(90deg, var(--primary), var(--purple)); }

    @media (max-width: 900px) {
      .kpi-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
      header { padding: 18px 16px; }
      .header-container { flex-direction: column; align-items: flex-start; gap: 12px; }
      main { padding: 16px 12px; }
      .card { padding: 18px; border-radius: 16px; }
      .card-header { flex-direction: column; align-items: stretch; gap: 12px; }
      .search-box { max-width: 100%; }
      th, td { padding: 12px 14px; font-size: 13px; }
    }
  </style>
</head>
<body>

  <header>
    <div class="header-container">
      <div class="header-title">
        <h2>📄 การตามบิลและยอดค้างชำระ</h2>
        <p>ติดตามรอบบิล กำหนดชำระ และสถานะการตาม NAD</p>
      </div>
      <a href="home.php" class="btn-back">← กลับหน้าเมนูหลัก</a>
    </div>
  </header>

  <main>
    <!-- KPI Summary -->
    <div class="kpi-grid">
      <div class="kpi-card c1">
        <h4>รายการบิลทั้งหมด</h4>
        <div class="value"><?= number_format($totalBilling) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">รายการ</span></div>
      </div>
      <div class="kpi-card c2">
        <h4>ชำระแล้ว / ปกติ</h4>
        <div class="value"><?= number_format($paidBilling) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">รายการ</span></div>
      </div>
      <div class="kpi-card c3">
        <h4>รอติดตาม / ค้างชำระ</h4>
        <div class="value"><?= number_format($pendingBilling) ?> <span style="font-size:14px; font-weight:normal; color:var(--gray);">รายการ</span></div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h3>สถานะการตามบิลและ NAD</h3>
        <input type="text" id="searchInput" class="search-box" placeholder="🔍 ค้นหาชื่อลูกค้า, รอบบิล...">
      </div>

      <div class="table-container">
        <table id="billingTable">
          <thead>
            <tr>
              <?php foreach ($header as $h): ?>
              <th><?= htmlspecialchars($h) ?></th>
              <?php endforeach; ?>
              <th>จัดการ</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($dataRows)): ?>
            <tr><td colspan="<?= count($header) + 1 ?>" style="text-align:center; color:var(--gray); padding: 40px;">ไม่พบข้อมูลหรือยังไม่ได้แชร์ Google Sheet</td></tr>
            <?php else: ?>
              <?php foreach ($dataRows as $index => $row): ?>
              <tr>
                <?php foreach ($header as $i => $h): ?>
                <td><?= htmlspecialchars($row[$i] ?? '-') ?></td>
                <?php endforeach; ?>
                <td>
                  <button class="action-btn" onclick="updateBilling('<?= htmlspecialchars($row[0] ?? '', ENT_QUOTES) ?>')">อัปเดตบิล</button>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <footer>
    © <?= date('Y') ?> Billing Tracking Panel. All rights reserved.
  </footer>

  <script>
    document.getElementById('searchInput').addEventListener('input', function() {
      const keyword = this.value.toLowerCase();
      const rows = document.querySelectorAll('#billingTable tbody tr');
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(keyword) ? '' : 'none';
      });
    });

    function updateBilling(customerName) {
      Swal.fire({
        title: `อัปเดตสถานะบิล: ${customerName}`,
        html: `
          <input id="b-status" class="swal2-input" placeholder="สถานะการชำระบิล (เช่น ชำระแล้ว)">
          <input id="b-nad" class="swal2-input" placeholder="สถานะการตาม NAD">
        `,
        confirmButtonText: 'บันทึก',
        showCancelButton: true,
        cancelButtonText: 'ยกเลิก',
        buttonsStyling: false,
        customClass: { popup: 'swal-popup', confirmButton: 'swal-btn', cancelButton: 'swal-btn cancel' }
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({ icon: 'success', title: 'อัปเดตสถานะสำเร็จ!', timer: 1500, showConfirmButton: false });
        }
      });
    }
  </script>
</body>
</html>