<?php
/* =========================================================
   admin_settings.php : หน้าจัดการระบบสำหรับ Admin เท่านั้น
   ========================================================= */
session_start();

// ตรวจสอบว่าล็อกอินหรือยัง และเป็น Admin หรือไม่
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['user'];

// ดึงข้อมูลจาก Google Sheet มาแสดงผลในตาราง
const SHEET_ID  = '1s8ryThaemImSb7JfUFQCOx3NKnPNvFr6GWKrALQ48h0';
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
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>จัดการระบบ (Admin)</title>
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    :root {
      --red: #E4002B;
      --red-soft: #FFE5EA;
      --purple: #8E2DE2;
      --blue: #2F80ED;
      --white: #FFFFFF;
      --bg: #F4F4F9;
      --text: #333333;
      --gray: #777777;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Prompt', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; }
    
    header { background: linear-gradient(135deg, var(--purple), var(--blue)); color: var(--white); padding: 20px; box-shadow: 0 4px 20px rgba(142, 45, 226, 0.2); }
    .header-container { max-width: 1000px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
    .header-title h2 { font-size: 20px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
    .badge-admin { font-size: 11px; background: #FFD700; color: #333; padding: 2px 10px; border-radius: 20px; font-weight: 600; }
    
    .btn-back { background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.4); color: #fff; padding: 6px 16px; border-radius: 50px; font-family: inherit; font-size: 13px; text-decoration: none; transition: background 0.2s; }
    .btn-back:hover { background: rgba(255,255,255,0.35); }

    main { flex: 1; max-width: 1000px; width: 100%; margin: 0 auto; padding: 30px 20px; }
    
    .card { background: var(--white); border-radius: 20px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .card h3 { font-size: 18px; font-weight: 600; margin-bottom: 14px; color: #222; display: flex; justify-content: space-between; align-items: center; }
    
    .search-box { width: 100%; padding: 12px 16px; border: 2px solid #E6E6E6; border-radius: 12px; font-family: inherit; font-size: 14px; outline: none; transition: border-color 0.2s; margin-bottom: 16px; }
    .search-box:focus { border-color: var(--purple); }

    .table-container { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
    th, td { padding: 12px 14px; border-bottom: 1px solid #eee; }
    th { background: #fafafc; font-weight: 600; color: #555; }
    tr:hover td { background: #f9f8fc; }

    .action-btn { background: var(--purple); color: #fff; border: none; padding: 6px 12px; border-radius: 8px; font-family: inherit; font-size: 12px; cursor: pointer; transition: opacity 0.2s; }
    .action-btn:hover { opacity: 0.85; }

    footer { text-align: center; padding: 20px; font-size: 12px; color: var(--gray); border-top: 1px solid #eaeaf0; }
    .swal2-popup.swal-popup { font-family: 'Prompt', sans-serif; border-radius: 20px; }
    .swal-btn { font-family: 'Prompt', sans-serif; font-size: 16px; color: #fff; border: none; border-radius: 50px; padding: 10px 30px; cursor: pointer; background: linear-gradient(90deg, var(--purple), var(--blue)); }
  </style>
</head>
<body>

  <header>
    <div class="header-container">
      <div class="header-title">
        <h2>🛠️ ตั้งค่าระบบและจัดการผู้ใช้ <span class="badge-admin">ADMIN</span></h2>
      </div>
      <a href="home.php" class="btn-back">← กลับหน้าแดชบอร์ด</a>
    </div>
  </header>

  <main>
    <div class="card">
      <h3>
        <span>รายชื่อผู้ใช้งานทั้งหมดใน Google Sheet</span>
        <span style="font-size:13px; font-weight:normal; color:var(--gray);">ทั้งหมด <?= count($dataRows) ?> รายการ</span>
      </h3>
      
      <input type="text" id="searchInput" class="search-box" placeholder="🔍 ค้นหาด้วยรหัสหรือชื่อ...">

      <div class="table-container">
        <table id="userTable">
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
            <tr><td colspan="<?= count($header) + 1 ?>" style="text-align:center; color:var(--gray); padding: 30px;">ไม่พบข้อมูลหรือยังไม่ได้แชร์ Google Sheet</td></tr>
            <?php else: ?>
              <?php foreach ($dataRows as $row): ?>
              <tr>
                <?php foreach ($header as $i => $h): ?>
                <td><?= htmlspecialchars($row[$i] ?? '-') ?></td>
                <?php endforeach; ?>
                <td>
                  <button class="action-btn" onclick="editUser('<?= htmlspecialchars($row[0] ?? '') ?>')">แก้ไขสิทธิ์</button>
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
    © <?= date('Y') ?> Admin Panel. All rights reserved.
  </footer>

  <script>
    // ระบบค้นหาข้อมูลในตารางแบบ Real-time
    document.getElementById('searchInput').addEventListener('input', function() {
      const keyword = this.value.toLowerCase();
      const rows = document.querySelectorAll('#userTable tbody tr');
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(keyword) ? '' : 'none';
      });
    });

    function editUser(code) {
      Swal.fire({
        icon: 'info',
        title: 'จัดการผู้ใช้งาน',
        text: `รหัสผู้ใช้: ${code} (สามารถแก้ไขสิทธิ์เพิ่มเติมได้ที่ Google Sheet โดยตรง)`,
        confirmButtonText: 'ตกลง',
        customClass: { popup: 'swal-popup', confirmButton: 'swal-btn' },
        buttonsStyling: false
      });
    }
  </script>
</body>
</html>