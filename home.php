<?php
/* =========================================================
   home.php : หน้าแดชบอร์ดหลัก แยกสิทธิ์ Admin / User
   ========================================================= */
session_start();
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user = $_SESSION['user'];
$name = $user['name'] ?: $user['code'];
$isAdmin = ($user['role'] === 'admin');
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>แดชบอร์ด - ระบบจัดการ</title>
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
    * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
    body { font-family: 'Prompt', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; }
    header { background: linear-gradient(135deg, var(--red), var(--purple)); color: var(--white); padding: 24px 20px; box-shadow: 0 4px 20px rgba(228, 0, 43, 0.2); }
    .header-container { max-width: 1000px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
    .user-info h2 { font-size: 22px; font-weight: 600; margin-bottom: 2px; display: flex; align-items: center; gap: 10px; }
    .role-badge { font-size: 11px; padding: 2px 10px; border-radius: 20px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
    .role-badge.admin { background: #FFD700; color: #333; }
    .role-badge.user { background: rgba(255,255,255,0.25); color: #fff; }
    .user-info p { font-size: 13px; opacity: 0.9; }
    .btn-logout { background: rgba(255, 255, 255, 0.2); border: 1px solid rgba(255, 255, 255, 0.4); color: var(--white); padding: 8px 18px; border-radius: 50px; font-family: inherit; font-size: 14px; font-weight: 500; cursor: pointer; transition: background 0.2s; }
    .btn-logout:hover { background: rgba(255, 255, 255, 0.35); }
    main { flex: 1; max-width: 1000px; width: 100%; margin: 0 auto; padding: 30px 20px; }
    .section-title { font-size: 16px; font-weight: 600; color: var(--gray); margin-bottom: 16px; text-transform: uppercase; letter-spacing: 0.5px; }
    .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; }
    .card {
      background: var(--white); border-radius: 20px; padding: 28px 24px; text-decoration: none; color: var(--text);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05); transition: all 0.25s ease; display: flex; flex-direction: column;
      align-items: flex-start; position: relative; overflow: hidden; border: 1px solid rgba(0, 0, 0, 0.03);
    }
    .card::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: linear-gradient(90deg, var(--red), var(--purple)); opacity: 0; transition: opacity 0.25s; }
    .card:hover { transform: translateY(-6px); box-shadow: 0 16px 40px rgba(142, 45, 226, 0.15); }
    .card:hover::before { opacity: 1; }
    .card.admin-card::before { background: linear-gradient(90deg, var(--purple), #2F80ED); }
    .card-icon {
      width: 52px; height: 52px; border-radius: 16px; background: var(--red-soft); color: var(--red);
      display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 18px; transition: background 0.25s, color 0.25s;
    }
    .card.admin-card .card-icon { background: #f0e6ff; color: var(--purple); }
    .card:hover .card-icon { background: linear-gradient(135deg, var(--red), var(--purple)); color: var(--white); }
    .card.admin-card:hover .card-icon { background: linear-gradient(135deg, var(--purple), var(--blue)); color: var(--white); }
    .card h3 { font-size: 18px; font-weight: 600; margin-bottom: 6px; color: #222; }
    .card p { font-size: 13px; color: var(--gray); line-height: 1.4; }
    footer { text-align: center; padding: 20px; font-size: 12px; color: var(--gray); border-top: 1px solid #eaeaf0; }
    .swal2-popup.swal-popup { font-family: 'Prompt', sans-serif; border-radius: 20px; }
    .swal-btn { font-family: 'Prompt', sans-serif; font-size: 16px; color: #fff; border: none; border-radius: 50px; padding: 10px 30px; margin: 0 6px; cursor: pointer; background: linear-gradient(90deg, var(--red), var(--purple)); }
    .swal-btn.cancel { background: #eee; color: #555; }
    @media (max-width: 480px) {
      header { padding: 20px 16px; }
      .user-info h2 { font-size: 18px; flex-direction: column; align-items: flex-start; gap: 4px; }
      main { padding: 20px 16px; }
      .dashboard-grid { grid-template-columns: 1fr; gap: 14px; }
      .card { padding: 22px 20px; flex-direction: row; align-items: center; gap: 18px; }
      .card-icon { margin-bottom: 0; width: 48px; height: 48px; flex-shrink: 0; }
    }
  </style>
</head>
<body>

  <header>
    <div class="header-container">
      <div class="user-info">
        <h2>
          <span>สวัสดี, คุณ<?= htmlspecialchars($name) ?></span>
          <span class="role-badge <?= $isAdmin ? 'admin' : 'user' ?>">
            <?= $isAdmin ? '👑 Admin' : '👤 User' ?>
          </span>
        </h2>
        <p>รหัสผู้ใช้: <?= htmlspecialchars($user['code']) ?></p>
      </div>
      <button class="btn-logout" id="btnLogout">ออกจากระบบ</button>
    </div>
  </header>

  <main>
    <div class="section-title">เมนูหลัก</div>
    <div class="dashboard-grid">

      <!-- เมนูที่ 1: แดชบอร์ดรวม -->
      <a href="dashboard_summary.php" class="card">
        <div class="card-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
        </div>
        <div>
          <h3>แดชบอร์ดรวม</h3>
          <p>ภาพรวมสถิติและข้อมูลทั้งหมดในระบบ</p>
        </div>
      </a>

      <!-- เมนูที่ 2: ยอดขาย -->
      <a href="sales.php" class="card">
        <div class="card-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
        <div>
          <h3>ยอดขาย</h3>
          <p>ตรวจสอบยอดขายและรายงานรายรับ</p>
        </div>
      </a>

      <!-- เมนูที่ 3: เพิ่มรายชื่อลูกค้า -->
      <a href="add_customer.php" class="card">
        <div class="card-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
        </div>
        <div>
          <h3>เพิ่มรายชื่อลูกค้า</h3>
          <p>บันทึกข้อมูลลูกค้าใหม่เข้าฐานข้อมูล</p>
        </div>
      </a>

      <!-- เมนูที่ 4: การตามบิล -->
      <a href="billing.php" class="card">
        <div class="card-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        </div>
        <div>
          <h3>การตามบิล</h3>
          <p>ติดตามสถานะใบแจ้งหนี้และยอดค้างชำระ</p>
        </div>
      </a>

      <!-- เมนูเฉพาะ Admin (แสดงเฉพาะผู้ที่มีสิทธิ์ Admin เท่านั้น) -->
      <?php if ($isAdmin): ?>
      <a href="admin_settings.php" class="card admin-card">
        <div class="card-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        </div>
        <div>
          <h3>จัดการระบบ (Admin)</h3>
          <p>ตั้งค่าระบบและจัดการสิทธิ์ผู้ใช้งาน</p>
        </div>
      </a>
      <?php endif; ?>

    </div>
  </main>

  <footer>
    © <?= date('Y') ?> All rights reserved.
  </footer>

  <script>
    document.getElementById('btnLogout').addEventListener('click', () => {
      Swal.fire({
        icon: 'question',
        title: 'ออกจากระบบ?',
        text: 'คุณต้องการออกจากระบบใช่หรือไม่',
        showCancelButton: true,
        confirmButtonText: 'ออกจากระบบ',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true,
        buttonsStyling: false,
        customClass: { popup: 'swal-popup', confirmButton: 'swal-btn', cancelButton: 'swal-btn cancel' }
      }).then(r => {
        if (r.isConfirmed) location.href = 'login.php?logout=1';
      });
    });
  </script>
</body>
</html>