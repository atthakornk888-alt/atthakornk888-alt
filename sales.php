<?php
/* =========================================================
   sales.php : หน้าจัดการข้อมูลยอดขายและลูกค้า (ฟอร์มครบทุกฟิลด์)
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
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>จัดการยอดขายและลูกค้า - เซลล์ปอ</title>
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    :root {
      --primary: #E4002B;
      --purple: #8E2DE2;
      --blue: #2F80ED;
      --green: #27AE60;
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

    .header-actions { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }

    .btn {
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: #fff;
      padding: 10px 20px;
      border-radius: 50px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 500;
      text-decoration: none;
      cursor: pointer;
      backdrop-filter: blur(5px);
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn:hover { background: rgba(255, 255, 255, 0.3); transform: translateY(-2px); }
    .btn-primary { background: #fff; color: var(--primary); font-weight: 600; border: none; }
    .btn-primary:hover { background: #f0f0f0; color: var(--primary); }

    main {
      flex: 1;
      width: 100%;
      max-width: 1800px;
      margin: 0 auto;
      padding: 32px;
    }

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
      background: var(--purple);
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

    /* SweetAlert2 Custom Styling for Form */
    .swal2-popup.swal-popup { font-family: 'Prompt', sans-serif; border-radius: 20px; width: 650px; }
    .swal-btn { font-family: 'Prompt', sans-serif; font-size: 16px; color: #fff; border: none; border-radius: 50px; padding: 10px 30px; cursor: pointer; background: linear-gradient(90deg, var(--primary), var(--purple)); }
    .swal-btn.cancel { background: #eee; color: #555; }
    
    .form-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      text-align: left;
      max-height: 60vh;
      overflow-y: auto;
      padding: 4px;
    }
    .form-group { display: flex; flex-direction: column; gap: 4px; }
    .form-group.full { grid-column: span 2; }
    .form-group label { font-size: 12px; font-weight: 600; color: #4A5568; }
    .form-control {
      font-family: 'Prompt', sans-serif;
      padding: 10px 14px;
      border: 1.5px solid var(--border);
      border-radius: 10px;
      font-size: 13px;
      outline: none;
      width: 100%;
      transition: border-color 0.2s;
    }
    .form-control:focus { border-color: var(--purple); box-shadow: 0 0 0 3px rgba(142, 45, 226, 0.1); }

    @media (max-width: 768px) {
      header { padding: 18px 16px; }
      .header-container { flex-direction: column; align-items: flex-start; gap: 12px; }
      main { padding: 16px 12px; }
      .card { padding: 18px; border-radius: 16px; }
      .card-header { flex-direction: column; align-items: stretch; gap: 12px; }
      .search-box { max-width: 100%; }
      .form-grid { grid-template-columns: 1fr; }
      .form-group.full { grid-column: span 1; }
      th, td { padding: 12px 14px; font-size: 13px; }
    }
  </style>
</head>
<body>

  <header>
    <div class="header-container">
      <div class="header-title">
        <h2>💰 จัดการยอดขายและรายชื่อลูกค้า</h2>
        <p>บันทึกและจัดการข้อมูลลูกค้าครบทุกฟิลด์</p>
      </div>
      <div class="header-actions">
        <button class="btn btn-primary" onclick="openCustomerModal('add')">+ เพิ่มรายชื่อลูกค้าใหม่</button>
        <a href="home.php" class="btn">← กลับหน้าเมนูหลัก</a>
      </div>
    </div>
  </header>

  <main>
    <div class="card">
      <div class="card-header">
        <h3>รายชื่อลูกค้าทั้งหมด (<?= count($dataRows) ?> รายการ)</h3>
        <input type="text" id="searchInput" class="search-box" placeholder="🔍 ค้นหาชื่อลูกค้า, เซอร์กิต...">
      </div>

      <div class="table-container">
        <table id="salesTable">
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
            <tr><td colspan="<?= count($header) + 1 ?>" style="text-align:center; color:var(--gray); padding: 40px;">ไม่พบข้อมูลหรือยังไม่ได้แชร์ Google Sheet (gid=1)</td></tr>
            <?php else: ?>
              <?php foreach ($dataRows as $index => $row): ?>
              <tr>
                <?php foreach ($header as $i => $h): ?>
                <td><?= htmlspecialchars($row[$i] ?? '-') ?></td>
                <?php endforeach; ?>
                <td>
                  <button class="action-btn" onclick="openCustomerModal('edit', <?= $index ?>, '<?= htmlspecialchars($row[0] ?? '', ENT_QUOTES) ?>')">แก้ไข</button>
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
    © <?= date('Y') ?> Sales Management Panel. All rights reserved.
  </footer>

  <script>
    document.getElementById('searchInput').addEventListener('input', function() {
      const keyword = this.value.toLowerCase();
      const rows = document.querySelectorAll('#salesTable tbody tr');
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(keyword) ? '' : 'none';
      });
    });

    function openCustomerModal(mode, index = null, name = '') {
      const isEdit = mode === 'edit';
      Swal.fire({
        title: isEdit ? `แก้ไขข้อมูล: ${name}` : 'เพิ่มรายชื่อลูกค้าใหม่',
        html: `
          <div class="form-grid">
            <div class="form-group full"><label>ชื่อลูกค้า</label><input id="f-name" class="form-control" value="${isEdit ? name : ''}" placeholder="ระบุชื่อลูกค้า"></div>
            <div class="form-group"><label>วันติดตั้ง</label><input id="f-date" class="form-control" placeholder="วว/ดด/ปปปป"></div>
            <div class="form-group"><label>หมายเลขเซอร์กิต</label><input id="f-circuit" class="form-control" placeholder="ระบุเลขเซอร์กิต"></div>
            <div class="form-group"><label>โปรโมชั่น</label><input id="f-promo" class="form-control" placeholder="ระบุโปรโมชั่น"></div>
            <div class="form-group"><label>สถานะการติดตั้ง</label><input id="f-status" class="form-control" placeholder="เช่น ติดตั้งสำเร็จ, รอติดตั้ง"></div>
            <div class="form-group full"><label>หมายเหตุ</label><input id="f-note" class="form-control" placeholder="หมายเหตุเพิ่มเติม"></div>
            <div class="form-group"><label>ส่วนลด</label><input id="f-discount" class="form-control" placeholder="ระบุส่วนลด"></div>
            <div class="form-group"><label>จ่ายค่าแรกเข้า</label><input id="f-entry-fee" class="form-control" placeholder="จำนวนเงิน"></div>
            <div class="form-group full"><label>หมายเหตุค่าแรกเข้า</label><input id="f-entry-note" class="form-control" placeholder="หมายเหตุค่าแรกเข้า"></div>
            <div class="form-group"><label>วันตัดรอบบิล</label><input id="f-billing-cycle" class="form-control" placeholder="ระบุวันตัดรอบ"></div>
            <div class="form-group"><label>กำหนดการจ่ายบิล</label><input id="f-billing-due" class="form-control" placeholder="ระบุวันครบกำหนด"></div>
            <div class="form-group"><label>การชำระบิล</label><input id="f-payment-status" class="form-control" placeholder="สถานะการชำระบิล"></div>
            <div class="form-group"><label>สถานะการตาม NAD</label><input id="f-nad-status" class="form-control" placeholder="สถานะ NAD"></div>
            <div class="form-group"><label>วันที่ตาม NAD</label><input id="f-nad-date" class="form-control" placeholder="วว/ดด/ปปปป"></div>
            <div class="form-group full"><label>หมายเหตุการตาม NAD</label><input id="f-nad-note" class="form-control" placeholder="หมายเหตุ NAD"></div>
          </div>
        `,
        confirmButtonText: isEdit ? 'บันทึกการแก้ไข' : 'บันทึกข้อมูล',
        showCancelButton: true,
        cancelButtonText: 'ยกเลิก',
        buttonsStyling: false,
        customClass: { popup: 'swal-popup', confirmButton: 'swal-btn', cancelButton: 'swal-btn cancel' },
        preConfirm: () => {
          return {
            name: document.getElementById('f-name').value
          }
        }
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({ icon: 'success', title: isEdit ? 'อัปเดตข้อมูลสำเร็จ!' : 'เพิ่มข้อมูลสำเร็จ!', timer: 1500, showConfirmButton: false });
        }
      });
    }
  </script>
</body>
</html>