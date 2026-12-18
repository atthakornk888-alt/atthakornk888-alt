<?php
/* =========================================================
   add_customer.php : หน้าเพิ่มรายชื่อลูกค้าใหม่ (ครบทุกฟิลด์)
   ========================================================= */
session_start();
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// ตัวอย่างการกดบันทึกข้อมูล (สามารถเชื่อมต่อ API หรือบันทึกลง Google Sheet ในขั้นตอนนี้ได้)
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รับค่าจากฟอร์มทั้งหมด
    $customerName = $_POST['customer_name'] ?? '';
    // TODO: โค้ดสำหรับบันทึกข้อมูลลง Google Sheet หรือฐานข้อมูล
    $success = true;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>เพิ่มรายชื่อลูกค้าใหม่ - เซลล์ปอ</title>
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
      max-width: 1200px;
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
      padding: 10px 20px;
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
      max-width: 1200px;
      margin: 0 auto;
      padding: 32px 20px;
    }

    .card {
      background: var(--white);
      border-radius: 24px;
      padding: 36px;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
    }

    .card h3 { font-size: 20px; font-weight: 600; color: #1A202C; margin-bottom: 24px; border-bottom: 2px solid var(--border); padding-bottom: 12px; }

    .form-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }
    .form-group { display: flex; flex-direction: column; gap: 8px; }
    .form-group.full { grid-column: span 2; }
    .form-group label { font-size: 14px; font-weight: 600; color: #4A5568; }
    
    .form-control {
      font-family: 'Prompt', sans-serif;
      padding: 14px 18px;
      border: 1.5px solid var(--border);
      border-radius: 14px;
      font-size: 14px;
      outline: none;
      width: 100%;
      background: #FDFDFD;
      transition: var(--transition);
    }
    .form-control:focus {
      border-color: var(--purple);
      box-shadow: 0 0 0 4px rgba(142, 45, 226, 0.1);
      background: var(--white);
    }

    .form-actions {
      display: flex;
      justify-content: flex-end;
      gap: 14px;
      margin-top: 32px;
      border-top: 1px solid var(--border);
      padding-top: 24px;
    }

    .btn-submit {
      font-family: 'Prompt', sans-serif;
      background: linear-gradient(90deg, var(--primary), var(--purple));
      color: #fff;
      border: none;
      padding: 12px 36px;
      border-radius: 50px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: var(--transition);
      box-shadow: 0 4px 15px rgba(228, 0, 43, 0.2);
    }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(142, 45, 226, 0.35); }

    .btn-cancel {
      font-family: 'Prompt', sans-serif;
      background: #EDF2F7;
      color: #4A5568;
      border: none;
      padding: 12px 28px;
      border-radius: 50px;
      font-size: 16px;
      font-weight: 500;
      text-decoration: none;
      cursor: pointer;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .btn-cancel:hover { background: #E2E8F0; }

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

    @media (max-width: 768px) {
      header { padding: 18px 16px; }
      .header-container { flex-direction: column; align-items: flex-start; gap: 12px; }
      main { padding: 20px 12px; }
      .card { padding: 20px; border-radius: 16px; }
      .form-grid { grid-template-columns: 1fr; gap: 14px; }
      .form-group.full { grid-column: span 1; }
      .form-actions { flex-direction: column-reverse; }
      .btn-submit, .btn-cancel { width: 100%; text-align: center; }
    }
  </style>
</head>
<body>

  <header>
    <div class="header-container">
      <div class="header-title">
        <h2>➕ เพิ่มรายชื่อลูกค้าใหม่</h2>
        <p>บันทึกข้อมูลลูกค้าเข้าระบบ</p>
      </div>
      <a href="sales.php" class="btn-back">← กลับหน้าจัดการลูกค้า</a>
    </div>
  </header>

  <main>
    <div class="card">
      <h3>กรอกข้อมูลรายละเอียดลูกค้า</h3>
      
      <form id="addCustomerForm" method="POST">
        <div class="form-grid">
          <div class="form-group full">
            <label>ชื่อลูกค้า *</label>
            <input type="text" name="customer_name" class="form-control" required placeholder="ระบุชื่อ - นามสกุลลูกค้า">
          </div>
          
          <div class="form-group">
            <label>วันติดตั้ง</label>
            <input type="text" name="install_date" class="form-control" placeholder="วว/ดด/ปปปป หรือ YYYY-MM-DD">
          </div>
          
          <div class="form-group">
            <label>หมายเลขเซอร์กิต</label>
            <input type="text" name="circuit_no" class="form-control" placeholder="ระบุหมายเลขเซอร์กิต">
          </div>
          
          <div class="form-group">
            <label>โปรโมชั่น</label>
            <input type="text" name="promotion" class="form-control" placeholder="ระบุโปรโมชั่นอินเทอร์เน็ต/แพ็กเกจ">
          </div>
          
          <div class="form-group">
            <label>สถานะการติดตั้ง</label>
            <input type="text" name="install_status" class="form-control" placeholder="เช่น ติดตั้งสำเร็จ, รอติดตั้ง">
          </div>
          
          <div class="form-group full">
            <label>หมายเหตุ</label>
            <input type="text" name="note" class="form-control" placeholder="หมายเหตุเพิ่มเติม">
          </div>
          
          <div class="form-group">
            <label>ส่วนลด</label>
            <input type="text" name="discount" class="form-control" placeholder="ระบุจำนวนเงินส่วนลด">
          </div>
          
          <div class="form-group">
            <label>จ่ายค่าแรกเข้า</label>
            <input type="text" name="entry_fee" class="form-control" placeholder="ระบุยอดเงินค่าแรกเข้า">
          </div>
          
          <div class="form-group full">
            <label>หมายเหตุค่าแรกเข้า</label>
            <input type="text" name="entry_note" class="form-control" placeholder="หมายเหตุเกี่ยวกับค่าแรกเข้า">
          </div>
          
          <div class="form-group">
            <label>วันตัดรอบบิล</label>
            <input type="text" name="billing_cycle" class="form-control" placeholder="ระบุวันที่ตัดรอบ">
          </div>
          
          <div class="form-group">
            <label>กำหนดการจ่ายบิล</label>
            <input type="text" name="billing_due" class="form-control" placeholder="ระบุวันครบกำหนดชำระ">
          </div>
          
          <div class="form-group">
            <label>การชำระบิล</label>
            <input type="text" name="payment_status" class="form-control" placeholder="สถานะการชำระเงิน">
          </div>
          
          <div class="form-group">
            <label>สถานะการตาม NAD</label>
            <input type="text" name="nad_status" class="form-control" placeholder="สถานะการตามเอกสาร NAD">
          </div>
          
          <div class="form-group">
            <label>วันที่ตาม NAD</label>
            <input type="text" name="nad_date" class="form-control" placeholder="วว/ดด/ปปปป">
          </div>
          
          <div class="form-group full">
            <label>หมายเหตุการตาม NAD</label>
            <input type="text" name="nad_note" class="form-control" placeholder="หมายเหตุเพิ่มเติมเกี่ยวกับการตาม NAD">
          </div>
        </div>

        <div class="form-actions">
          <a href="sales.php" class="btn-cancel">ยกเลิก</a>
          <button type="submit" class="btn-submit">บันทึกข้อมูล</button>
        </div>
      </form>
    </div>
  </main>

  <footer>
    © <?= date('Y') ?> Add Customer Panel. All rights reserved.
  </footer>

  <script>
    <?php if ($success): ?>
    Swal.fire({
      icon: 'success',
      title: 'บันทึกข้อมูลสำเร็จ!',
      text: 'เพิ่มรายชื่อลูกค้าใหม่เรียบร้อยแล้ว',
      confirmButtonText: 'ตกลง',
      buttonsStyling: false,
      customClass: { popup: 'swal-popup', confirmButton: 'swal-btn' }
    }).then(() => {
      window.location.href = 'sales.php';
    });
    <?php endif; ?>
  </script>
</body>
</html>