<?php
session_start();

// Sales Code mapping + fallback test PIN (8 digits)
$salesCodeUsers = [
    '39136705' => ['name' => 'เซลล์ปอ', 'defaultTab' => 'เซลล์ปอ'],
    '12345678' => ['name' => 'โหมดทดสอบ', 'defaultTab' => 'ทั้งหมด'],
];

$initialSalesRecords = [
    [
        'id' => 1,
        'salesperson' => 'เซลล์ปอ',
        'customer' => 'คุณวิทยา คำเส็ง',
        'contractNo' => '9612852236',
        'packageName' => 'True Gigatex 500/500 Mbps',
        'amount' => 599,
        'installDate' => '3/12/26',
        'cutoffDate' => '4/12/26',
        'dueDate' => '27/12/26',
        'billingStatus' => 'ยังไม่ชำระ',
        'nadStatus' => 'ตามแล้ว',
        'note' => 'ติดตั้งสำเร็จ • ฟรีค่าแรกเข้า',
    ],
    [
        'id' => 2,
        'salesperson' => 'เซลล์ปอ',
        'customer' => 'คุณนราธร เคี้ยมก้อม',
        'contractNo' => '9612852572',
        'packageName' => 'True Gigatex 500/500 Mbps',
        'amount' => 599,
        'installDate' => '3/12/26',
        'cutoffDate' => '4/12/26',
        'dueDate' => '27/12/26',
        'billingStatus' => 'ยังไม่ชำระ',
        'nadStatus' => 'ยังไม่ได้ตาม',
        'note' => 'ติดตั้งสำเร็จ • ฟรีค่าแรกเข้า',
    ],
    [
        'id' => 3,
        'salesperson' => 'เซลล์แม็ก',
        'customer' => 'คุณประนอม รักขาว',
        'contractNo' => '9612851493',
        'packageName' => 'True Gigatex 500/500 Mbps',
        'amount' => 599,
        'installDate' => '3/12/26',
        'cutoffDate' => '4/12/26',
        'dueDate' => '27/12/26',
        'billingStatus' => 'ชำระแล้ว',
        'nadStatus' => 'ตามแล้ว',
        'note' => 'ยืนยันการติดตั้งและชำระบิลแล้ว',
    ],
    [
        'id' => 4,
        'salesperson' => 'เซลล์แม็ก',
        'customer' => 'คุณนิภาพร เรอลิซ',
        'contractNo' => '9609007398',
        'packageName' => 'True Gigatex 1000/500 Mbps',
        'amount' => 699,
        'installDate' => '13/12/26',
        'cutoffDate' => '13/12/26',
        'dueDate' => '5/1/27',
        'billingStatus' => 'ยังไม่ชำระ',
        'nadStatus' => 'ตามแล้ว',
        'note' => 'ค่าแรกเข้า 400 • ติดตั้งสำเร็จ',
    ],
    [
        'id' => 5,
        'salesperson' => 'เซลล์แม็ก',
        'customer' => 'คุณไพรัตน์ วาดเขียน',
        'contractNo' => '9612889917',
        'packageName' => 'True Gigatex 500/500 Mbps',
        'amount' => 599,
        'installDate' => '18/12/26',
        'cutoffDate' => '19/12/26',
        'dueDate' => '11/1/27',
        'billingStatus' => 'ยังไม่ชำระ',
        'nadStatus' => 'ยังไม่ได้ตาม',
        'note' => 'รอติดตั้ง • ตาม NAD ต่อ',
    ],
];

if (!isset($_SESSION['dashboard_records']) || !is_array($_SESSION['dashboard_records']) || count($_SESSION['dashboard_records']) === 0) {
    $_SESSION['dashboard_records'] = $initialSalesRecords;
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function thai_date_time_now(): string
{
    $days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
    $months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];
    $dt = new DateTime('now', new DateTimeZone('Asia/Bangkok'));
    $dayName = $days[(int)$dt->format('w')];
    $dayNum = (int)$dt->format('j');
    $monthName = $months[(int)$dt->format('n')];
    $buddhistYear = (int)$dt->format('Y') + 543;
    $hm = $dt->format('H:i');
    return "วัน{$dayName}ที่ {$dayNum} {$monthName} {$buddhistYear} • {$hm} น.";
}

// Handle POST actions (server-side session state + optional CSV export)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'unlock_pin') {
        $pin = preg_replace('/\D/', '', (string)($_POST['pin'] ?? ''));
        if (isset($salesCodeUsers[$pin])) {
            $_SESSION['dashboard_unlocked'] = true;
            $_SESSION['dashboard_user'] = $salesCodeUsers[$pin]['name'];
            $_SESSION['dashboard_sales_tab'] = $salesCodeUsers[$pin]['defaultTab'];
            $_SESSION['dashboard_flash'] = [
                'type' => 'success',
                'message' => 'ปลดล็อกสำเร็จ • ยินดีต้อนรับ ' . $salesCodeUsers[$pin]['name'],
            ];
        } else {
            $_SESSION['dashboard_unlocked'] = false;
            $_SESSION['dashboard_lock_error'] = 'Sales Code ไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง';
        }
        header('Location: ' . basename(__FILE__));
        exit;
    }

    if ($action === 'lock_screen') {
        $_SESSION['dashboard_unlocked'] = false;
        $_SESSION['dashboard_lock_error'] = 'หน้าจอถูกล็อกแล้ว • ใส่ Sales Code 8 หลักเพื่อปลดล็อก';
        header('Location: ' . basename(__FILE__));
        exit;
    }

    if (!empty($_SESSION['dashboard_unlocked'])) {
        if ($action === 'toggle_billing') {
            $id = (int)($_POST['id'] ?? 0);
            foreach ($_SESSION['dashboard_records'] as &$rec) {
                if ((int)$rec['id'] === $id) {
                    $rec['billingStatus'] = ($rec['billingStatus'] === 'ชำระแล้ว') ? 'ยังไม่ชำระ' : 'ชำระแล้ว';
                    $_SESSION['dashboard_flash'] = [
                        'type' => 'info',
                        'message' => 'อัปเดตสถานะบิลของ ' . $rec['customer'] . ' เป็น "' . $rec['billingStatus'] . '" แล้ว',
                    ];
                    break;
                }
            }
            unset($rec);
        } elseif ($action === 'toggle_nad') {
            $id = (int)($_POST['id'] ?? 0);
            foreach ($_SESSION['dashboard_records'] as &$rec) {
                if ((int)$rec['id'] === $id) {
                    $rec['nadStatus'] = ($rec['nadStatus'] === 'ตามแล้ว') ? 'ยังไม่ได้ตาม' : 'ตามแล้ว';
                    $_SESSION['dashboard_flash'] = [
                        'type' => 'info',
                        'message' => 'อัปเดตสถานะการตาม NAD ของ ' . $rec['customer'] . ' เป็น "' . $rec['nadStatus'] . '" แล้ว',
                    ];
                    break;
                }
            }
            unset($rec);
        } elseif ($action === 'add_record') {
            $maxId = 0;
            foreach ($_SESSION['dashboard_records'] as $rec) {
                if ((int)$rec['id'] > $maxId) {
                    $maxId = (int)$rec['id'];
                }
            }
            $salesperson = trim((string)($_POST['salesperson'] ?? 'เซลล์ปอ'));
            if (!in_array($salesperson, ['เซลล์ปอ', 'เซลล์แม็ก', 'เซลล์ริว'], true)) {
                $salesperson = 'เซลล์ปอ';
            }
            $billingStatus = (($_POST['billingStatus'] ?? '') === 'ชำระแล้ว') ? 'ชำระแล้ว' : 'ยังไม่ชำระ';
            $nadStatus = (($_POST['nadStatus'] ?? '') === 'ตามแล้ว') ? 'ตามแล้ว' : 'ยังไม่ได้ตาม';

            $_SESSION['dashboard_records'][] = [
                'id' => $maxId + 1,
                'salesperson' => $salesperson,
                'customer' => trim((string)($_POST['customer'] ?? '')),
                'contractNo' => trim((string)($_POST['contractNo'] ?? '')),
                'packageName' => trim((string)($_POST['packageName'] ?? 'True Gigatex 500/500 Mbps')),
                'amount' => max(0, (int)($_POST['amount'] ?? 0)),
                'installDate' => trim((string)($_POST['installDate'] ?? '')),
                'cutoffDate' => trim((string)($_POST['cutoffDate'] ?? '')),
                'dueDate' => trim((string)($_POST['dueDate'] ?? '')),
                'billingStatus' => $billingStatus,
                'nadStatus' => $nadStatus,
                'note' => trim((string)($_POST['note'] ?? '')),
            ];
            $_SESSION['dashboard_flash'] = [
                'type' => 'success',
                'message' => 'เพิ่มรายการยอดขายใหม่เรียบร้อยแล้ว',
            ];
        } elseif ($action === 'export_csv') {
            $tab = trim((string)($_POST['sales_tab'] ?? 'ทั้งหมด'));
            $rowsToExport = array_values(array_filter($_SESSION['dashboard_records'], static function ($r) use ($tab) {
                return $tab === 'ทั้งหมด' || $r['salesperson'] === $tab;
            }));

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="true-online-12-2569-' . rawurlencode($tab) . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ลำดับ', 'พนักงานขาย', 'ชื่อลูกค้า', 'เลขที่สัญญา', 'แพ็กเกจ',
                'ยอดรายเดือน', 'วันติดตั้ง', 'วันตัดรอบบิล', 'กำหนดการจ่ายบิล',
                'สถานะบิล', 'การตาม NAD', 'หมายเหตุ',
            ]);
            foreach ($rowsToExport as $i => $r) {
                fputcsv($out, [
                    $i + 1, $r['salesperson'], $r['customer'], $r['contractNo'],
                    $r['packageName'], $r['amount'], $r['installDate'], $r['cutoffDate'],
                    $r['dueDate'], $r['billingStatus'], $r['nadStatus'], $r['note'] ?? '',
                ]);
            }
            fclose($out);
            exit;
        }
    }

    header('Location: ' . basename(__FILE__));
    exit;
}

$isUnlocked = !empty($_SESSION['dashboard_unlocked']);
$activeUserLabel = (string)($_SESSION['dashboard_user'] ?? 'เซลล์ปอ');
$lockError = (string)($_SESSION['dashboard_lock_error'] ?? '');
unset($_SESSION['dashboard_lock_error']);

$flash = $_SESSION['dashboard_flash'] ?? null;
unset($_SESSION['dashboard_flash']);

$records = $_SESSION['dashboard_records'];
$activeSalesTab = (string)($_GET['sales'] ?? ($_SESSION['dashboard_sales_tab'] ?? 'ทั้งหมด'));
if (!in_array($activeSalesTab, ['ทั้งหมด', 'เซลล์ปอ', 'เซลล์แม็ก', 'เซลล์ริว'], true)) {
    $activeSalesTab = 'ทั้งหมด';
}
$_SESSION['dashboard_sales_tab'] = $activeSalesTab;

$searchKeyword = trim((string)($_GET['q'] ?? ''));
$billingFilter = (string)($_GET['billing'] ?? 'ทั้งหมด');
if (!in_array($billingFilter, ['ทั้งหมด', 'ชำระแล้ว', 'ยังไม่ชำระ'], true)) {
    $billingFilter = 'ทั้งหมด';
}
$nadFilter = (string)($_GET['nad'] ?? 'ทั้งหมด');
if (!in_array($nadFilter, ['ทั้งหมด', 'ตามแล้ว', 'ยังไม่ได้ตาม'], true)) {
    $nadFilter = 'ทั้งหมด';
}

$filteredRecords = array_values(array_filter($records, static function ($item) use ($activeSalesTab, $searchKeyword, $billingFilter, $nadFilter) {
    $matchSales = ($activeSalesTab === 'ทั้งหมด') || ($item['salesperson'] === $activeSalesTab);
    $matchBilling = ($billingFilter === 'ทั้งหมด') || ($item['billingStatus'] === $billingFilter);
    $matchNad = ($nadFilter === 'ทั้งหมด') || ($item['nadStatus'] === $nadFilter);
    $kw = mb_strtolower($searchKeyword, 'UTF-8');
    $matchKeyword = ($kw === '')
        || mb_strpos(mb_strtolower((string)$item['customer'], 'UTF-8'), $kw) !== false
        || mb_strpos(mb_strtolower((string)$item['contractNo'], 'UTF-8'), $kw) !== false
        || mb_strpos(mb_strtolower((string)$item['packageName'], 'UTF-8'), $kw) !== false
        || mb_strpos(mb_strtolower((string)$item['salesperson'], 'UTF-8'), $kw) !== false;

    return $matchSales && $matchBilling && $matchNad && $matchKeyword;
}));

$totalCount = count($filteredRecords);
$totalAmount = array_sum(array_map(static function ($r) {
    return (int)($r['amount'] ?? 0);
}, $filteredRecords));
$paidCount = count(array_filter($filteredRecords, static function ($r) {
    return ($r['billingStatus'] ?? '') === 'ชำระแล้ว';
}));
$unpaidCount = $totalCount - $paidCount;
$nadFollowed = count(array_filter($filteredRecords, static function ($r) {
    return ($r['nadStatus'] ?? '') === 'ตามแล้ว';
}));
$nadPending = $totalCount - $nadFollowed;
$nadRate = $totalCount > 0 ? (int)round(($nadFollowed / $totalCount) * 100) : 0;

$salesNames = ['เซลล์ปอ', 'เซลล์แม็ก', 'เซลล์ริว'];
$salesSummaries = [];
foreach ($salesNames as $name) {
    $list = array_values(array_filter($filteredRecords, static function ($r) use ($name) {
        return ($r['salesperson'] ?? '') === $name;
    }));
    $salesTotal = array_sum(array_map(static function ($r) {
        return (int)($r['amount'] ?? 0);
    }, $list));
    $salesNadDone = count(array_filter($list, static function ($r) {
        return ($r['nadStatus'] ?? '') === 'ตามแล้ว';
    }));
    $salesSummaries[] = [
        'name' => $name,
        'count' => count($list),
        'nadDone' => $salesNadDone,
        'total' => $salesTotal,
    ];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>แดชบอร์ดยอดขายและการติดตาม NAD - True Online 12/2569</title>

  <!-- Load Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Load Thai Typography (Kanit & Prompt) -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&family=Prompt:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
  />

  <style>
    :root {
      --true-red: #ED1C24;
      --true-red-dark: #B91219;
      --true-red-soft: #FFF1F2;
    }

    html, body {
      max-width: 100%;
      overflow-x: clip;
    }

    body {
      font-family: 'Prompt', 'Kanit', sans-serif;
      background-color: #F8FAFC;
      color: #0F172A;
    }

    h1, h2, h3, .font-kanit {
      font-family: 'Kanit', 'Prompt', sans-serif;
    }

    .lock-backdrop {
      min-height: 100dvh;
      background:
        radial-gradient(circle at 15% 15%, rgba(237, 28, 36, 0.24), transparent 45%),
        radial-gradient(circle at 85% 20%, rgba(237, 28, 36, 0.16), transparent 40%),
        radial-gradient(circle at 50% 90%, rgba(185, 18, 25, 0.22), transparent 50%),
        linear-gradient(160deg, #FFF5F5 0%, #FFFFFF 48%, #FEF2F2 100%);
      backdrop-filter: blur(22px);
      -webkit-backdrop-filter: blur(22px);
    }

    .glass-card {
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border: 1px solid rgba(255, 255, 255, 0.94);
      box-shadow:
        0 24px 60px -15px rgba(237, 28, 36, 0.16),
        0 8px 24px -6px rgba(15, 23, 42, 0.08);
    }

    .pin-dot {
      width: 12px;
      height: 12px;
      border-radius: 9999px;
      border: 2px solid #CBD5E1;
      background-color: #FFFFFF;
      transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1),
                  background-color 0.18s ease,
                  border-color 0.18s ease,
                  box-shadow 0.18s ease;
    }

    @media (min-width: 390px) {
      .pin-dot {
        width: 14px;
        height: 14px;
      }
    }

    @media (min-width: 640px) {
      .pin-dot {
        width: 16px;
        height: 16px;
      }
    }

    .pin-dot.filled {
      background-color: #ED1C24;
      border-color: #ED1C24;
      transform: scale(1.18);
      box-shadow: 0 0 0 4px rgba(237, 28, 36, 0.18), 0 4px 12px rgba(237, 28, 36, 0.45);
    }

    .pin-dot.error {
      background-color: #DC2626;
      border-color: #991B1B;
      box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.22);
    }

    .keypad-btn {
      width: 56px;
      height: 56px;
      border-radius: 9999px;
      background: rgba(255, 255, 255, 0.95);
      border: 1px solid rgba(226, 232, 240, 0.95);
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.9);
      transition: transform 0.12s ease, background-color 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
      user-select: none;
      -webkit-tap-highlight-color: transparent;
    }

    @media (min-width: 390px) {
      .keypad-btn {
        width: 64px;
        height: 64px;
      }
    }

    @media (min-width: 640px) {
      .keypad-btn {
        width: 74px;
        height: 74px;
      }
    }

    @media (min-width: 1440px) {
      .keypad-btn {
        width: 78px;
        height: 78px;
      }
    }

    .keypad-btn:hover {
      background-color: #FFF5F5;
      border-color: rgba(237, 28, 36, 0.35);
      box-shadow: 0 8px 20px rgba(237, 28, 36, 0.12);
    }

    .keypad-btn:active {
      transform: scale(0.92);
      background-color: #ED1C24;
      border-color: #ED1C24;
      color: #FFFFFF;
    }

    .keypad-btn:active .keypad-sub {
      color: rgba(255, 255, 255, 0.85);
    }

    @keyframes shakeHorizontal {
      0%, 100% { transform: translateX(0); }
      15% { transform: translateX(-11px); }
      30% { transform: translateX(11px); }
      45% { transform: translateX(-9px); }
      60% { transform: translateX(9px); }
      75% { transform: translateX(-5px); }
      90% { transform: translateX(5px); }
    }

    .animate-shake {
      animation: shakeHorizontal 0.42s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
    }

    .lock-screen-overlay {
      transition: opacity 0.32s ease, transform 0.32s ease, visibility 0.32s ease;
    }

    .lock-screen-overlay.unlocked {
      opacity: 0;
      transform: scale(1.04);
      visibility: hidden;
      pointer-events: none;
    }

    .no-scrollbar::-webkit-scrollbar {
      display: none;
    }
    .no-scrollbar {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }

    .table-scroll::-webkit-scrollbar {
      height: 8px;
      width: 8px;
    }
    .table-scroll::-webkit-scrollbar-track {
      background: #F1F5F9;
      border-radius: 9999px;
    }
    .table-scroll::-webkit-scrollbar-thumb {
      background: #CBD5E1;
      border-radius: 9999px;
    }
    .table-scroll::-webkit-scrollbar-thumb:hover {
      background: #94A3B8;
    }
  </style>
</head>
<body class="min-h-dvh flex flex-col">

  <!-- ===================================================================== -->
  <!-- 1. SMARTPHONE 8-DIGIT PIN LOCK SCREEN OVERLAY                        -->
  <!-- ===================================================================== -->
  <div
    id="lockScreenOverlay"
    role="dialog"
    aria-modal="true"
    aria-labelledby="lockScreenTitle"
    class="lock-screen-overlay lock-backdrop fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 2xl:p-8 overflow-y-auto <?= $isUnlocked ? 'unlocked' : '' ?>"
  >
    <div class="glass-card w-full max-w-[340px] sm:max-w-md 2xl:max-w-lg rounded-[1.75rem] sm:rounded-[2rem] p-4 sm:p-7 2xl:p-8 my-auto flex flex-col items-center relative">
      <div class="w-12 sm:w-16 h-1.5 rounded-full bg-slate-200 mb-3 sm:mb-5"></div>

      <!-- Logo img/logo.png + SVG Fallback -->
      <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl bg-white border border-red-100 flex items-center justify-center shadow-lg shadow-red-500/20 mb-2.5 sm:mb-3 overflow-hidden p-1.5 shrink-0">
        <img
          src="img/logo.png"
          alt="โลโก้ True Online"
          class="w-full h-full object-contain"
          onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
        />
        <span class="hidden w-full h-full rounded-xl bg-[#ED1C24] text-white flex items-center justify-center font-kanit font-bold text-xl sm:text-2xl" aria-hidden="true">
          <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
          </svg>
        </span>
      </div>

      <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full text-[11px] sm:text-xs font-medium bg-red-50 text-[#ED1C24] border border-red-200 mb-1.5 sm:mb-2 text-center">
        <span class="w-2 h-2 rounded-full bg-[#ED1C24] animate-pulse shrink-0"></span>
        <span>ตารางยอดขาย 12/2569 • True Online</span>
      </span>

      <h2 id="lockScreenTitle" class="font-kanit text-lg sm:text-2xl font-bold text-slate-900 text-center">
        ปลดล็อกด้วย Sales Code
      </h2>
      <p id="lockLiveClock" class="text-[11px] sm:text-xs font-medium text-slate-500 mt-0.5 sm:mt-1 text-center">
        <?= h(thai_date_time_now()) ?>
      </p>
      <p id="lockStatusMessage" class="text-xs sm:text-sm <?= $lockError !== '' ? 'font-medium text-rose-600' : 'text-slate-600' ?> text-center mt-1.5 sm:mt-2 min-h-[1.25rem] transition-colors">
        <?= h($lockError !== '' ? $lockError : 'กรุณาใส่ Sales Code 8 หลักเพื่อเข้าใช้งาน') ?>
      </p>

      <!-- Server-backed unlock form -->
      <form id="unlockPinForm" method="POST" action="<?= h(basename(__FILE__)) ?>" class="w-full flex flex-col items-center">
        <input type="hidden" name="action" value="unlock_pin" />
        <input type="hidden" name="pin" id="pinHiddenInput" value="" />

        <!-- 8-Digit PIN Dots -->
        <div
          id="pinDotsContainer"
          class="flex items-center justify-center gap-2 sm:gap-3 my-4 sm:my-6 <?= $lockError !== '' ? 'animate-shake' : '' ?>"
          aria-label="ตัวบ่งชี้ Sales Code 8 หลัก"
        >
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="0"></span>
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="1"></span>
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="2"></span>
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="3"></span>
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="4"></span>
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="5"></span>
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="6"></span>
          <span class="pin-dot <?= $lockError !== '' ? 'error' : '' ?>" data-index="7"></span>
        </div>

        <!-- Smartphone Numeric Keypad -->
        <div
          id="numericKeypad"
          class="grid grid-cols-3 gap-2.5 sm:gap-4 place-items-center w-full max-w-[228px] sm:max-w-[290px]"
        >
          <button type="button" data-digit="1" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>1</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">&nbsp;</span>
          </button>
          <button type="button" data-digit="2" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>2</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">ABC</span>
          </button>
          <button type="button" data-digit="3" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>3</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">DEF</span>
          </button>

          <button type="button" data-digit="4" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>4</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">GHI</span>
          </button>
          <button type="button" data-digit="5" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>5</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">JKL</span>
          </button>
          <button type="button" data-digit="6" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>6</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">MNO</span>
          </button>

          <button type="button" data-digit="7" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>7</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">PQRS</span>
          </button>
          <button type="button" data-digit="8" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>8</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">TUV</span>
          </button>
          <button type="button" data-digit="9" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>9</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">WXYZ</span>
          </button>

          <button
            type="button"
            id="btnClearPin"
            title="ล้างรหัสทั้งหมด"
            class="keypad-btn flex flex-col items-center justify-center text-[11px] sm:text-xs font-semibold text-slate-600"
          >
            <span>ล้าง</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] text-slate-400 font-normal">CLR</span>
          </button>

          <button type="button" data-digit="0" class="keypad-btn flex flex-col items-center justify-center font-kanit text-lg sm:text-2xl font-semibold text-slate-800">
            <span>0</span>
            <span class="keypad-sub text-[8px] sm:text-[9px] tracking-widest text-slate-400 font-normal">+</span>
          </button>

          <button
            type="button"
            id="btnBackspacePin"
            title="ลบตัวเลขล่าสุด"
            class="keypad-btn flex flex-col items-center justify-center text-slate-700"
          >
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414-6.414a2 2 0 011.414-.586H19a2 2 0 012 2v10a2 2 0 01-2 2h-8.172a2 2 0 01-1.414-.586L3 12z" />
            </svg>
          </button>
        </div>
      </form>

      <!-- Quick Hint & Auto-Fill -->
      <div class="w-full mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-slate-200/80 flex flex-col items-center gap-2">
        <button
          type="button"
          id="btnToggleHint"
          class="text-[11px] sm:text-xs font-medium text-slate-500 hover:text-[#ED1C24] transition-colors inline-flex items-center gap-1.5 py-1 px-2"
        >
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span id="hintToggleText">แสดงข้อมูล Sales Code</span>
        </button>

        <div
          id="pinHintBox"
          class="hidden w-full bg-red-50/90 border border-red-200 rounded-2xl px-3 py-2 sm:px-3.5 sm:py-2.5 text-center"
        >
          <p class="text-[11px] sm:text-xs text-slate-700">
            Sales Code (เซลล์ปอ): <span class="font-kanit font-bold text-[#ED1C24] tracking-widest">39136705</span>
            <span class="text-slate-400">•</span> รหัสทดสอบ: <span class="font-kanit font-semibold text-slate-700">12345678</span>
          </p>
          <button
            type="button"
            id="btnQuickFillPin"
            class="mt-1.5 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-[#ED1C24] hover:bg-[#B91219] text-white text-[11px] font-medium transition-colors"
          >
            กรอก Sales Code (39136705) อัตโนมัติ
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- 2. MAIN DASHBOARD APPLICATION (TRUE ONLINE 12/2569)                  -->
  <!-- ===================================================================== -->
  <div id="dashboardApp" class="flex-1 flex flex-col w-full min-w-0">
    <!-- Top Brand Header -->
    <header class="bg-gradient-to-r from-[#B91219] via-[#ED1C24] to-[#D1121A] text-white shadow-md sticky top-0 z-30 w-full">
      <div class="max-w-[1600px] 2xl:max-w-[1840px] mx-auto px-3 sm:px-6 lg:px-8 py-3 sm:py-3.5 flex flex-col md:flex-row md:items-center md:justify-between gap-2.5 sm:gap-3">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
          <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white border border-white/30 flex items-center justify-center shadow-xs overflow-hidden p-1 shrink-0">
            <img
              src="img/logo.png"
              alt="โลโก้ True Online"
              class="w-full h-full object-contain"
              onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
            />
            <span class="hidden w-full h-full rounded-lg bg-[#ED1C24] text-white flex items-center justify-center" aria-hidden="true">
              <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="currentColor">
                <path d="M4 5h16v3.5h-6.1V19h-3.8V8.5H4V5z" />
              </svg>
            </span>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
              <h1 class="font-kanit text-base sm:text-xl xl:text-2xl font-bold tracking-tight truncate">
                True Online Sales &amp; NAD Tracking
              </h1>
              <span class="px-2 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-white text-[#ED1C24] shrink-0">
                12/2569
              </span>
              <span id="activeUserBadge" class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-white/15 border border-white/25 text-white shrink-0">
                ผู้ใช้: <?= h($activeUserLabel) ?>
              </span>
            </div>
            <p class="text-[11px] sm:text-xs text-red-100 truncate sm:whitespace-normal">
              ชีต: ตารางยอดขาย 12/2569 • ติดตามยอดติดตั้ง รอบบิล กำหนดจ่ายบิล และการติดตาม NAD
            </p>
          </div>
        </div>

        <div class="grid grid-cols-3 sm:flex items-center gap-1.5 sm:gap-2.5 w-full md:w-auto shrink-0">
          <button
            type="button"
            id="btnAddRecord"
            class="px-2.5 sm:px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 text-[11px] sm:text-sm font-medium transition-colors inline-flex items-center justify-center gap-1 whitespace-nowrap"
          >
            <span>+ เพิ่มรายการ</span>
          </button>

          <form method="POST" action="<?= h(basename(__FILE__)) ?>" class="inline-flex">
            <input type="hidden" name="action" value="export_csv" />
            <input type="hidden" name="sales_tab" value="<?= h($activeSalesTab) ?>" />
            <button
              type="submit"
              class="w-full px-2.5 sm:px-3.5 py-2 rounded-xl bg-white text-[#ED1C24] hover:bg-red-50 text-[11px] sm:text-sm font-semibold shadow-sm transition-colors inline-flex items-center justify-center gap-1 whitespace-nowrap"
            >
              <span>ส่งออก CSV</span>
            </button>
          </form>

          <form method="POST" action="<?= h(basename(__FILE__)) ?>" class="inline-flex">
            <input type="hidden" name="action" value="lock_screen" />
            <button
              type="submit"
              id="btnLockScreen"
              class="w-full px-2.5 sm:px-3.5 py-2 rounded-xl bg-slate-950/35 hover:bg-slate-950/55 border border-white/25 text-white text-[11px] sm:text-sm font-medium transition-colors inline-flex items-center justify-center gap-1 whitespace-nowrap"
              title="ล็อกหน้าจอและกลับสู่หน้าใส่ Sales Code 8 หลัก"
            >
              <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
              </svg>
              <span>ล็อกหน้าจอ</span>
            </button>
          </form>
        </div>
      </div>
    </header>

    <!-- Main Content Container -->
    <main class="max-w-[1600px] 2xl:max-w-[1840px] w-full mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4 sm:space-y-6 flex-1 min-w-0">

      <?php if (is_array($flash)): ?>
        <?php
          $flashType = $flash['type'] ?? 'info';
          $flashClasses = 'bg-sky-50 text-sky-800 border-sky-200';
          if ($flashType === 'success') {
              $flashClasses = 'bg-emerald-50 text-emerald-800 border-emerald-200';
          } elseif ($flashType === 'error') {
              $flashClasses = 'bg-rose-50 text-rose-800 border-rose-200';
          }
        ?>
        <div
          id="toastBanner"
          class="flex items-center justify-between gap-3 px-4 py-3 rounded-2xl border text-xs sm:text-sm font-medium shadow-sm <?= $flashClasses ?>"
        >
          <span><?= h($flash['message'] ?? '') ?></span>
          <button type="button" id="btnCloseToast" class="text-xs underline opacity-80 hover:opacity-100 shrink-0">ปิด</button>
        </div>
      <?php endif; ?>

      <!-- Overview KPI Cards -->
      <section aria-label="สรุปภาพรวม KPI" class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 shadow-sm min-w-0">
          <p class="text-[11px] sm:text-xs font-medium text-slate-500">รายการติดตั้งทั้งหมด</p>
          <p class="font-kanit text-xl sm:text-2xl xl:text-3xl font-bold text-slate-900 mt-1"><?= h($totalCount) ?> รายการ</p>
          <p class="text-[11px] text-slate-400 mt-1">ครอบคลุมทุกทีมขาย 12/2569</p>
        </div>

        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 shadow-sm min-w-0">
          <p class="text-[11px] sm:text-xs font-medium text-slate-500">ยอดแพ็กเกจรวม (บาท/เดือน)</p>
          <p class="font-kanit text-xl sm:text-2xl xl:text-3xl font-bold text-[#ED1C24] mt-1">฿<?= h(number_format($totalAmount)) ?></p>
          <p class="text-[11px] text-slate-400 mt-1">คำนวณตามตัวกรองปัจจุบัน</p>
        </div>

        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 shadow-sm min-w-0">
          <p class="text-[11px] sm:text-xs font-medium text-slate-500">สถานะบิล: ชำระแล้ว</p>
          <p class="font-kanit text-xl sm:text-2xl xl:text-3xl font-bold text-emerald-600 mt-1"><?= h($paidCount) ?> รายการ</p>
          <p class="text-[11px] text-rose-600 font-medium mt-1">ยังไม่ชำระ: <?= h($unpaidCount) ?> รายการ</p>
        </div>

        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 shadow-sm min-w-0">
          <p class="text-[11px] sm:text-xs font-medium text-slate-500">ติดตาม NAD: ตามแล้ว</p>
          <p class="font-kanit text-xl sm:text-2xl xl:text-3xl font-bold text-sky-600 mt-1"><?= h($nadFollowed) ?> รายการ</p>
          <p class="text-[11px] text-amber-600 font-medium mt-1">ยังไม่ได้ตาม: <?= h($nadPending) ?> รายการ</p>
        </div>

        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 shadow-sm sm:col-span-2 lg:col-span-2 xl:col-span-1 min-w-0">
          <p class="text-[11px] sm:text-xs font-medium text-slate-500">ประสิทธิภาพการตาม NAD</p>
          <p class="font-kanit text-xl sm:text-2xl xl:text-3xl font-bold text-slate-900 mt-1"><?= h($nadRate) ?>%</p>
          <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mt-2">
            <div class="h-full bg-[#ED1C24] rounded-full transition-all duration-300" style="width: <?= h($nadRate) ?>%;"></div>
          </div>
        </div>
      </section>

      <!-- Salesperson Tabs & Filter Toolbar -->
      <section class="bg-white rounded-2xl p-3.5 sm:p-5 border border-slate-200/80 shadow-sm space-y-3.5 sm:space-y-4 min-w-0">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3 sm:gap-4">
          <div
            class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 xl:pb-0 -mx-1 px-1 xl:mx-0 xl:px-0 shrink-0"
            role="tablist"
            aria-label="แท็บเลือกพนักงานขาย"
          >
            <?php foreach (['ทั้งหมด', 'เซลล์ปอ', 'เซลล์แม็ก', 'เซลล์ริว'] as $tabName): ?>
              <?php
                $queryParams = http_build_query([
                    'sales' => $tabName,
                    'q' => $searchKeyword,
                    'billing' => $billingFilter,
                    'nad' => $nadFilter,
                ]);
                $isActiveTab = ($activeSalesTab === $tabName);
              ?>
              <a
                href="?<?= h($queryParams) ?>"
                class="px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all shrink-0 whitespace-nowrap <?= $isActiveTab ? 'bg-[#ED1C24] text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-red-50 hover:text-[#ED1C24]' ?>"
              >
                <?= h($tabName) ?>
              </a>
            <?php endforeach; ?>
          </div>

          <form method="GET" action="<?= h(basename(__FILE__)) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2 sm:gap-2.5 w-full xl:w-auto">
            <input type="hidden" name="sales" value="<?= h($activeSalesTab) ?>" />
            <input
              type="text"
              name="q"
              value="<?= h($searchKeyword) ?>"
              placeholder="ค้นหาชื่อลูกค้า / เลขที่สัญญา / แพ็กเกจ..."
              class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm w-full sm:col-span-2 lg:w-64 xl:w-72 focus:outline-none focus:border-[#ED1C24]"
            />

            <select
              name="billing"
              aria-label="กรองสถานะบิล"
              class="px-3 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-white text-slate-700 focus:outline-none focus:border-[#ED1C24] w-full lg:w-auto"
            >
              <option value="ทั้งหมด" <?= $billingFilter === 'ทั้งหมด' ? 'selected' : '' ?>>สถานะบิล: ทั้งหมด</option>
              <option value="ชำระแล้ว" <?= $billingFilter === 'ชำระแล้ว' ? 'selected' : '' ?>>ชำระแล้ว</option>
              <option value="ยังไม่ชำระ" <?= $billingFilter === 'ยังไม่ชำระ' ? 'selected' : '' ?>>ยังไม่ชำระ</option>
            </select>

            <select
              name="nad"
              aria-label="กรองสถานะการตาม NAD"
              class="px-3 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-white text-slate-700 focus:outline-none focus:border-[#ED1C24] w-full lg:w-auto"
            >
              <option value="ทั้งหมด" <?= $nadFilter === 'ทั้งหมด' ? 'selected' : '' ?>>การตาม NAD: ทั้งหมด</option>
              <option value="ตามแล้ว" <?= $nadFilter === 'ตามแล้ว' ? 'selected' : '' ?>>ตามแล้ว</option>
              <option value="ยังไม่ได้ตาม" <?= $nadFilter === 'ยังไม่ได้ตาม' ? 'selected' : '' ?>>ยังไม่ได้ตาม</option>
            </select>

            <button
              type="submit"
              class="px-3.5 py-2 rounded-xl bg-[#ED1C24] hover:bg-[#B91219] text-white text-xs sm:text-sm font-semibold transition-colors w-full lg:w-auto whitespace-nowrap"
            >
              ค้นหา/กรอง
            </button>

            <a
              href="<?= h(basename(__FILE__)) ?>"
              class="px-3.5 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs sm:text-sm text-slate-600 font-medium transition-colors w-full sm:col-span-2 lg:w-auto whitespace-nowrap text-center"
            >
              รีเซ็ต
            </a>
          </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3 pt-2.5 border-t border-slate-100">
          <?php foreach ($salesSummaries as $summary): ?>
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <p class="font-kanit font-semibold text-xs sm:text-sm text-slate-800 truncate"><?= h($summary['name']) ?></p>
                <p class="text-[11px] text-slate-500">ติดตั้ง <?= h($summary['count']) ?> ราย • ตาม NAD แล้ว <?= h($summary['nadDone']) ?>/<?= h($summary['count']) ?></p>
              </div>
              <span class="font-kanit font-bold text-xs sm:text-sm text-[#ED1C24] shrink-0">฿<?= h(number_format($summary['total'])) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Full-Width Extended Data Table -->
      <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden min-w-0">
        <div class="px-3.5 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
          <div class="min-w-0">
            <h2 class="font-kanit text-sm sm:text-lg font-bold text-slate-900">
              ตารางติดตามยอดขาย รอบบิล และ NAD (<?= h($activeSalesTab) ?>)
            </h2>
            <p class="text-[11px] sm:text-xs text-slate-500">
              คลิกปุ่มสถานะในตารางเพื่อสลับสถานะชำระบิลหรือสถานะการตาม NAD ได้ทันที • เลื่อนแนวนอนเพื่อดูทุกคอลัมน์
            </p>
          </div>
          <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-[#ED1C24] shrink-0">
            <?= h($totalCount) ?> รายการ
          </span>
        </div>

        <div class="table-scroll overflow-x-auto w-full">
          <table class="min-w-[1080px] lg:min-w-[1180px] w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[11px] sm:text-xs font-semibold text-slate-600 uppercase tracking-wider">
                <th class="py-3 px-3 sm:px-3.5 sticky left-0 bg-slate-50 z-10">#</th>
                <th class="py-3 px-3 sm:px-3.5">พนักงานขาย</th>
                <th class="py-3 px-3 sm:px-3.5">ชื่อลูกค้า / เลขที่สัญญา</th>
                <th class="py-3 px-3 sm:px-3.5">แพ็กเกจ True Online</th>
                <th class="py-3 px-3 sm:px-3.5 text-right">ยอดรายเดือน (บาท)</th>
                <th class="py-3 px-3 sm:px-3.5">วันติดตั้ง</th>
                <th class="py-3 px-3 sm:px-3.5">วันตัดรอบบิล</th>
                <th class="py-3 px-3 sm:px-3.5">กำหนดการจ่ายบิล</th>
                <th class="py-3 px-3 sm:px-3.5 text-center">สถานะบิล</th>
                <th class="py-3 px-3 sm:px-3.5 text-center">การตาม NAD</th>
                <th class="py-3 px-3 sm:px-3.5">หมายเหตุ</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
              <?php if ($totalCount === 0): ?>
                <tr>
                  <td colspan="11" class="py-10 px-4 text-center text-slate-400 text-xs sm:text-sm">
                    ไม่พบรายการที่ตรงกับเงื่อนไขการค้นหาหรือตัวกรอง
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($filteredRecords as $idx => $row): ?>
                  <?php
                    $isPaid = (($row['billingStatus'] ?? '') === 'ชำระแล้ว');
                    $isNadDone = (($row['nadStatus'] ?? '') === 'ตามแล้ว');
                  ?>
                  <tr class="hover:bg-red-50/30 transition-colors">
                    <td class="py-3 px-3 sm:px-3.5 font-semibold text-slate-500 sticky left-0 bg-white z-10"><?= h($idx + 1) ?></td>
                    <td class="py-3 px-3 sm:px-3.5 font-medium text-slate-800 whitespace-nowrap"><?= h($row['salesperson']) ?></td>
                    <td class="py-3 px-3 sm:px-3.5">
                      <div class="font-semibold text-slate-900"><?= h($row['customer']) ?></div>
                      <div class="text-[11px] text-slate-400">สัญญา/เซอร์กิต: <?= h($row['contractNo']) ?></div>
                    </td>
                    <td class="py-3 px-3 sm:px-3.5 whitespace-nowrap"><?= h($row['packageName']) ?></td>
                    <td class="py-3 px-3 sm:px-3.5 text-right font-kanit font-semibold text-slate-900 whitespace-nowrap">฿<?= h(number_format((int)($row['amount'] ?? 0))) ?></td>
                    <td class="py-3 px-3 sm:px-3.5 whitespace-nowrap"><?= h($row['installDate']) ?></td>
                    <td class="py-3 px-3 sm:px-3.5 whitespace-nowrap"><?= h($row['cutoffDate']) ?></td>
                    <td class="py-3 px-3 sm:px-3.5 whitespace-nowrap"><?= h($row['dueDate']) ?></td>
                    <td class="py-3 px-3 sm:px-3.5 text-center whitespace-nowrap">
                      <form method="POST" action="<?= h(basename(__FILE__)) ?>" class="inline">
                        <input type="hidden" name="action" value="toggle_billing" />
                        <input type="hidden" name="id" value="<?= h((int)$row['id']) ?>" />
                        <button
                          type="submit"
                          class="px-2.5 py-1 rounded-full text-xs font-semibold transition-colors <?= $isPaid ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-rose-100 text-rose-700 hover:bg-rose-200' ?>"
                        >
                          <?= h($row['billingStatus']) ?>
                        </button>
                      </form>
                    </td>
                    <td class="py-3 px-3 sm:px-3.5 text-center whitespace-nowrap">
                      <form method="POST" action="<?= h(basename(__FILE__)) ?>" class="inline">
                        <input type="hidden" name="action" value="toggle_nad" />
                        <input type="hidden" name="id" value="<?= h((int)$row['id']) ?>" />
                        <button
                          type="submit"
                          class="px-2.5 py-1 rounded-full text-xs font-semibold transition-colors <?= $isNadDone ? 'bg-sky-100 text-sky-700 hover:bg-sky-200' : 'bg-amber-100 text-amber-800 hover:bg-amber-200' ?>"
                        >
                          <?= h($row['nadStatus']) ?>
                        </button>
                      </form>
                    </td>
                    <td class="py-3 px-3 sm:px-3.5 text-slate-600 min-w-[180px]"><?= h(($row['note'] ?? '') !== '' ? $row['note'] : '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>

    <!-- Add Record Modal -->
    <div id="addRecordModal" class="hidden fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
      <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-xl border border-slate-200 my-auto max-h-[92dvh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
          <h3 class="font-kanit text-base sm:text-lg font-bold text-slate-900">เพิ่มรายการยอดขายใหม่ (12/2569)</h3>
          <button type="button" id="btnCloseModalX" class="text-slate-400 hover:text-slate-700 text-lg leading-none px-1.5">&times;</button>
        </div>

        <form id="addRecordForm" method="POST" action="<?= h(basename(__FILE__)) ?>" class="mt-4 space-y-3 text-xs sm:text-sm">
          <input type="hidden" name="action" value="add_record" />
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">พนักงานขาย</label>
              <select name="salesperson" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                <option value="เซลล์ปอ">เซลล์ปอ</option>
                <option value="เซลล์แม็ก">เซลล์แม็ก</option>
                <option value="เซลล์ริว">เซลล์ริว</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่สัญญา / เซอร์กิต</label>
              <input type="text" name="contractNo" required placeholder="เช่น 9612890001" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">ชื่อลูกค้า</label>
            <input type="text" name="customer" required placeholder="เช่น คุณสมชาย ใจดี" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">แพ็กเกจ True Online</label>
              <input type="text" name="packageName" required value="True Gigatex 500/500 Mbps" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">ยอดรายเดือน (บาท)</label>
              <input type="number" name="amount" required min="1" value="599" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">วันติดตั้ง</label>
              <input type="text" name="installDate" required value="18/12/26" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">วันตัดรอบบิล</label>
              <input type="text" name="cutoffDate" required value="19/12/26" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">กำหนดการจ่ายบิล</label>
              <input type="text" name="dueDate" required value="11/01/27" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">สถานะบิล</label>
              <select name="billingStatus" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                <option value="ยังไม่ชำระ">ยังไม่ชำระ</option>
                <option value="ชำระแล้ว">ชำระแล้ว</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-600 mb-1">การตาม NAD</label>
              <select name="nadStatus" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                <option value="ยังไม่ได้ตาม">ยังไม่ได้ตาม</option>
                <option value="ตามแล้ว">ตามแล้ว</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">หมายเหตุ</label>
            <input type="text" name="note" placeholder="เช่น นัดช่างติดตั้งช่วงบ่าย / แจ้งรอบบิลแล้ว" class="w-full px-3 py-2 rounded-xl border border-slate-200" />
          </div>

          <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
            <button type="button" id="btnCancelModal" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-medium">ยกเลิก</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#ED1C24] hover:bg-[#B91219] text-white font-semibold">บันทึกรายการ</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ===================================================================== -->
  <!-- 3. KEYPAD & MODAL INTERACTION SCRIPT                                -->
  <!-- ===================================================================== -->
  <script>
    (function () {
      'use strict';

      const MAX_PIN_LENGTH = 8;
      let currentPin = '';
      let isSubmittingPin = false;

      const pinHiddenInput = document.getElementById('pinHiddenInput');
      const unlockForm = document.getElementById('unlockPinForm');

      function renderPinDots(state = 'normal') {
        const dots = document.querySelectorAll('#pinDotsContainer .pin-dot');
        dots.forEach((dot, idx) => {
          dot.classList.remove('filled', 'error');
          if (state === 'error') {
            dot.classList.add('error');
          } else if (idx < currentPin.length) {
            dot.classList.add('filled');
          }
        });
        if (pinHiddenInput) {
          pinHiddenInput.value = currentPin;
        }
      }

      function setLockStatus(message, isError = false) {
        const statusEl = document.getElementById('lockStatusMessage');
        if (!statusEl) return;
        statusEl.textContent = message;
        statusEl.className = isError
          ? 'text-xs sm:text-sm font-medium text-rose-600 text-center mt-1.5 sm:mt-2 min-h-[1.25rem] transition-colors'
          : 'text-xs sm:text-sm text-slate-600 text-center mt-1.5 sm:mt-2 min-h-[1.25rem] transition-colors';
      }

      function submitPin() {
        if (isSubmittingPin || currentPin.length !== MAX_PIN_LENGTH) return;
        isSubmittingPin = true;
        setLockStatus('กำลังตรวจสอบ Sales Code...', false);
        if (pinHiddenInput) {
          pinHiddenInput.value = currentPin;
        }
        unlockForm.submit();
      }

      function appendDigit(digit) {
        if (isSubmittingPin || currentPin.length >= MAX_PIN_LENGTH) return;
        currentPin += String(digit);
        renderPinDots('normal');
        setLockStatus(`กำลังกรอก Sales Code (${currentPin.length}/${MAX_PIN_LENGTH} หลัก)`, false);

        if (currentPin.length === MAX_PIN_LENGTH) {
          setTimeout(submitPin, 140);
        }
      }

      function backspaceDigit() {
        if (isSubmittingPin || currentPin.length === 0) return;
        currentPin = currentPin.slice(0, -1);
        renderPinDots('normal');
        setLockStatus(
          currentPin.length > 0
            ? `กำลังกรอก Sales Code (${currentPin.length}/${MAX_PIN_LENGTH} หลัก)`
            : 'กรุณาใส่ Sales Code 8 หลักเพื่อเข้าใช้งาน',
          false
        );
      }

      function clearPin() {
        if (isSubmittingPin) return;
        currentPin = '';
        renderPinDots('normal');
        setLockStatus('ล้างรหัสแล้ว • กรุณาใส่ Sales Code 8 หลัก', false);
      }

      document.querySelectorAll('#numericKeypad [data-digit]').forEach((btn) => {
        btn.addEventListener('click', () => appendDigit(btn.dataset.digit));
      });

      const btnClear = document.getElementById('btnClearPin');
      if (btnClear) btnClear.addEventListener('click', clearPin);

      const btnBackspace = document.getElementById('btnBackspacePin');
      if (btnBackspace) btnBackspace.addEventListener('click', backspaceDigit);

      const btnToggleHint = document.getElementById('btnToggleHint');
      if (btnToggleHint) {
        btnToggleHint.addEventListener('click', () => {
          const box = document.getElementById('pinHintBox');
          const label = document.getElementById('hintToggleText');
          const willShow = box.classList.contains('hidden');
          box.classList.toggle('hidden', !willShow);
          label.textContent = willShow ? 'ซ่อนข้อมูล Sales Code' : 'แสดงข้อมูล Sales Code';
        });
      }

      const btnQuickFill = document.getElementById('btnQuickFillPin');
      if (btnQuickFill) {
        btnQuickFill.addEventListener('click', () => {
          if (isSubmittingPin) return;
          currentPin = '39136705';
          renderPinDots('normal');
          setTimeout(submitPin, 140);
        });
      }

      window.addEventListener('keydown', (e) => {
        const overlay = document.getElementById('lockScreenOverlay');
        if (overlay && !overlay.classList.contains('unlocked')) {
          if (/^[0-9]$/.test(e.key)) {
            e.preventDefault();
            appendDigit(e.key);
          } else if (e.key === 'Backspace') {
            e.preventDefault();
            backspaceDigit();
          } else if (e.key === 'Escape') {
            e.preventDefault();
            clearPin();
          }
        }
      });

      const modal = document.getElementById('addRecordModal');
      const openModal = () => { if (modal) modal.classList.remove('hidden'); };
      const closeModal = () => {
        if (!modal) return;
        modal.classList.add('hidden');
        const form = document.getElementById('addRecordForm');
        if (form) form.reset();
      };

      const btnAdd = document.getElementById('btnAddRecord');
      if (btnAdd) btnAdd.addEventListener('click', openModal);

      const btnCloseX = document.getElementById('btnCloseModalX');
      if (btnCloseX) btnCloseX.addEventListener('click', closeModal);

      const btnCancel = document.getElementById('btnCancelModal');
      if (btnCancel) btnCancel.addEventListener('click', closeModal);

      if (modal) {
        modal.addEventListener('click', (e) => {
          if (e.target === modal) closeModal();
        });
      }

      const btnCloseToast = document.getElementById('btnCloseToast');
      if (btnCloseToast) {
        btnCloseToast.addEventListener('click', () => {
          const banner = document.getElementById('toastBanner');
          if (banner) banner.classList.add('hidden');
        });
      }

      renderPinDots('normal');
    })();
  </script>
</body>
</html>