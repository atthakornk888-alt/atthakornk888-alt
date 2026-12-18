<?php
/* =========================================================
   login.php : ล็อกอินด้วยรหัส 8 หลัก ตรวจกับ Google Sheet
   + SweetAlert2 + ตรวจอัตโนมัติ + แยก Role (Admin / User)
   ========================================================= */
session_start();

// ===== ตั้งค่า =====
const SHEET_ID      = '1s8ryThaemImSb7JfUFQCOx3NKnPNvFr6GWKrALQ48h0';
const SHEET_GID     = '0';         // gid ของแท็บ (ดูจาก URL)
const CODE_COL      = null;        // null = หาอัตโนมัติ | หรือระบุเอง 0=A, 1=B, ...
const NAME_COL      = null;        // null = หาอัตโนมัติ
const ROLE_COL      = null;        // null = หาอัตโนมัติ | หรือระบุเองคอลัมน์สิทธิ์
const HEADER_ROWS   = 1;           // จำนวนแถวหัวตาราง
const CACHE_SECONDS = 60;          // เก็บแคชชีตกี่วินาที
const MAX_ATTEMPTS  = 5;           // กรอกผิดได้กี่ครั้งก่อนล็อก
const LOCK_SECONDS  = 60;          // ล็อกกี่วินาที
const REDIRECT_TO   = 'home.php';  // หน้าหลังล็อกอินสำเร็จ
const CONTACT_TEXT  = 'โทร 02-XXX-XXXX หรือ LINE: @yourline';

// ===== ออกจากระบบ =====
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . basename(__FILE__) . '?bye=1');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

/* ---------- ฟังก์ชันช่วย ---------- */
function out(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function fetchSheetCsv(): ?string {
    $cache = sys_get_temp_dir() . '/sheet_' . md5(SHEET_ID . '_' . SHEET_GID) . '.csv';
    if (is_file($cache) && time() - filemtime($cache) < CACHE_SECONDS) {
        return file_get_contents($cache);
    }

    $url = 'https://docs.google.com/spreadsheets/d/' . SHEET_ID . '/export?format=csv&gid=' . SHEET_GID;
    $data = false;
    $status = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_USERAGENT      => 'Mozilla/5.0',
        ]);
        $data   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    } else {
        $ctx  = stream_context_create(['http' => ['timeout' => 10, 'follow_location' => 1]]);
        $data = @file_get_contents($url, false, $ctx);
        $status = $data !== false ? 200 : 0;
    }

    $ok = $data !== false && $status === 200 && stripos(ltrim($data), '<') !== 0;
    if ($ok) {
        @file_put_contents($cache, $data, LOCK_EX);
        return $data;
    }
    return is_file($cache) ? file_get_contents($cache) : null;
}

function parseCsv(string $csv): array {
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

function normalizeCode(string $v): string {
    $d = preg_replace('/\D/', '', $v);
    if ($d === '' || strlen($d) > 8) return '';
    return str_pad($d, 8, '0', STR_PAD_LEFT);
}

function detectColumns(array $rows): array {
    $header  = $rows[0] ?? [];
    $data    = array_slice($rows, HEADER_ROWS);
    $codeCol = CODE_COL;
    $nameCol = NAME_COL;
    $roleCol = ROLE_COL;

    // หาคอลัมน์รหัสอัตโนมัติ
    if ($codeCol === null && HEADER_ROWS > 0) {
        foreach ($header as $i => $h) {
            if (preg_match('/รหัส|code|pin|pass/iu', $h)) { $codeCol = $i; break; }
        }
    }
    if ($codeCol === null) {
        $best = -1; $codeCol = 0;
        $cols = $rows ? max(array_map('count', $rows)) : 0;
        for ($c = 0; $c < $cols; $c++) {
            $n = 0;
            foreach ($data as $r) {
                if (preg_match('/^\d{6,8}$/', $r[$c] ?? '')) $n++;
            }
            if ($n > $best) { $best = $n; $codeCol = $c; }
        }
    }

    // หาคอลัมน์ชื่ออัตโนมัติ
    if ($nameCol === null) {
        $nameCol = -1;
        if (HEADER_ROWS > 0) {
            foreach ($header as $i => $h) {
                if ($i !== $codeCol && preg_match('/ชื่อ|name/iu', $h)) { $nameCol = $i; break; }
            }
        }
    }

    // หาคอลัมน์สิทธิ์ (Role) อัตโนมัติ
    if ($roleCol === null) {
        $roleCol = -1;
        if (HEADER_ROWS > 0) {
            foreach ($header as $i => $h) {
                if ($i !== $codeCol && $i !== $nameCol && preg_match('/role|สิทธิ์|สถานะ|admin|กลุ่ม/iu', $h)) { 
                    $roleCol = $i; 
                    break; 
                }
            }
        }
    }

    return [$codeCol, $nameCol, $roleCol];
}

/* ---------- จำกัดจำนวนครั้งที่กรอกผิด (ต่อ IP) ---------- */
function attemptFile(): string {
    return sys_get_temp_dir() . '/login_attempts_' . md5($_SERVER['REMOTE_ADDR'] ?? 'x') . '.json';
}
function getAttempts(): array {
    $d = is_file(attemptFile()) ? json_decode(@file_get_contents(attemptFile()), true) : null;
    return is_array($d) ? $d + ['count' => 0, 'until' => 0] : ['count' => 0, 'until' => 0];
}
function lockRemaining(): int {
    return max(0, getAttempts()['until'] - time());
}
function registerFail(): array {
    $a = getAttempts();
    if ($a['until'] && $a['until'] <= time()) $a = ['count' => 0, 'until' => 0];
    $a['count']++;
    if ($a['count'] >= MAX_ATTEMPTS) {
        $a['until'] = time() + LOCK_SECONDS;
        $a['count'] = 0;
    }
    file_put_contents(attemptFile(), json_encode($a), LOCK_EX);
    return $a;
}
function clearFails(): void {
    @unlink(attemptFile());
}

/* =========================================================
   POST : ตรวจสอบรหัส
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        out(false, 'เซสชันหมดอายุ ระบบจะรีเฟรชหน้าให้', ['expired' => true]);
    }

    if ($wait = lockRemaining()) {
        out(false, 'กรอกผิดหลายครั้ง', ['locked' => $wait]);
    }

    $code = preg_replace('/\D/', '', $_POST['code'] ?? '');
    if (strlen($code) !== 8) {
        out(false, 'กรุณากรอกตัวเลขให้ครบ 8 หลัก');
    }

    $csv = fetchSheetCsv();
    if ($csv === null) {
        out(false, 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาติดต่อเจ้าหน้าที่', ['server_error' => true]);
    }

    $rows = parseCsv($csv);
    [$codeCol, $nameCol, $roleCol] = detectColumns($rows);
    $header = HEADER_ROWS > 0 ? $rows[0] : [];

    foreach (array_slice($rows, HEADER_ROWS) as $i => $r) {
        if (normalizeCode($r[$codeCol] ?? '') === $code) {
            $name = $nameCol >= 0 ? ($r[$nameCol] ?? '') : '';
            
            // ตรวจสอบสิทธิ์ (Role) ถ้าในชีตมีคำว่า admin หรือ ผู้ดูแล ให้เป็นสิทธิ์ admin
            $rawRole = $roleCol >= 0 ? strtolower($r[$roleCol] ?? '') : '';
            $role = (str_contains($rawRole, 'admin') || str_contains($rawRole, 'ผู้ดูแล')) ? 'admin' : 'user';

            $info = [];
            foreach ($header as $hi => $h) {
                if ($h !== '') $info[$h] = $r[$hi] ?? '';
            }

            session_regenerate_id(true);
            clearFails();
            $_SESSION['user'] = [
                'code'     => $code,
                'name'     => $name,
                'role'     => $role,
                'row'      => $i + HEADER_ROWS + 1,
                'data'     => $info,
                'login_at' => time(),
            ];
            out(true, 'เข้าสู่ระบบสำเร็จ', ['name' => $name, 'role' => $role, 'redirect' => REDIRECT_TO]);
        }
    }

    $a = registerFail();
    if ($a['until'] > time()) {
        out(false, 'กรอกผิดหลายครั้ง', ['locked' => LOCK_SECONDS]);
    }
    out(false, 'รหัสไม่ถูกต้อง', ['left' => MAX_ATTEMPTS - $a['count']]);
}

if (!empty($_SESSION['user'])) {
    header('Location: ' . REDIRECT_TO);
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>เข้าสู่ระบบ</title>
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    :root {
      --red: #E4002B;
      --red-soft: #FFE5EA;
      --purple: #8E2DE2;
      --blue: #2F80ED;
      --white: #FFFFFF;
      --text: #333333;
      --gray: #888888;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
    body {
      font-family: 'Prompt', sans-serif;
      min-height: 100vh; min-height: 100dvh;
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      padding: 20px; overflow-x: hidden;
      background: linear-gradient(-45deg, var(--red), var(--purple), var(--blue), var(--purple), var(--red));
      background-size: 400% 400%; animation: gradientMove 15s ease infinite;
    }
    @keyframes gradientMove { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
    .bg-circle { position: fixed; border-radius: 50%; pointer-events: none; z-index: 0; }
    .c1 { width: 520px; height: 520px; top: -200px; right: -160px; border: 2px solid rgba(255,255,255,0.18); }
    .c2 { width: 360px; height: 360px; bottom: -140px; left: -120px; background: rgba(255,255,255,0.08); }
    .c3 { width: 140px; height: 140px; top: 18%; left: 10%; border: 2px solid rgba(255,255,255,0.2); }
    .login-card {
      position: relative; z-index: 1; background: var(--white); width: 100%; max-width: 440px;
      border-radius: 24px; padding: 40px 32px 32px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25); text-align: center;
      animation: fadeUp 0.6s ease;
    }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    .logo { width: 120px; height: auto; margin-bottom: 18px; }
    h1 { font-size: 24px; font-weight: 600; color: var(--red); margin-bottom: 6px; }
    .subtitle { font-size: 14px; color: var(--gray); margin-bottom: 26px; }
    .code-inputs { display: flex; justify-content: center; gap: 8px; margin-bottom: 24px; }
    .code-inputs input {
      width: 42px; height: 54px; text-align: center; font-size: 22px; font-weight: 600;
      font-family: inherit; color: var(--red); background: var(--white); border: 2px solid #E6E6E6;
      border-radius: 10px; outline: none; transition: all 0.2s; caret-color: var(--red);
    }
    .code-inputs input:focus, .code-inputs input.active { border-color: var(--red); box-shadow: 0 0 0 4px var(--red-soft); }
    .code-inputs input.filled { border-color: var(--red); background: var(--red-soft); animation: pop 0.2s ease; }
    .code-inputs input:disabled { opacity: 0.5; }
    @keyframes pop { 50% { transform: scale(1.12); } }
    .code-inputs.error input { border-color: var(--red); animation: shake 0.4s; }
    @keyframes shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }
    .hint { font-size: 12px; color: #aaa; margin-top: -12px; margin-bottom: 8px; }
    .keypad { display: none; grid-template-columns: repeat(3, 1fr); gap: 14px 22px; justify-items: center; margin: 0 auto; max-width: 290px; }
    .keypad.locked { opacity: 0.4; pointer-events: none; }
    .key {
      width: 72px; height: 72px; border-radius: 50%; border: none; background: #F4F4F7; color: var(--text);
      font-family: inherit; cursor: pointer; display: flex; flex-direction: column; align-items: center; justify-content: center;
      transition: background 0.15s, transform 0.1s, color 0.15s; user-select: none; touch-action: manipulation;
    }
    .key .num { font-size: 28px; font-weight: 400; line-height: 1; }
    .key .letters { font-size: 9px; letter-spacing: 2px; color: #aaa; margin-top: 3px; height: 10px; }
    .key:active, .key.pressed { background: linear-gradient(135deg, var(--red), var(--purple)); color: var(--white); transform: scale(0.93); }
    .key:active .letters, .key.pressed .letters { color: rgba(255,255,255,0.8); }
    .key.action { background: transparent; font-size: 15px; color: var(--red); font-weight: 500; }
    .key.action:active { background: var(--red-soft); color: var(--red); }
    .key.action svg { width: 28px; height: 28px; }
    .links { margin-top: 20px; font-size: 13px; color: var(--gray); }
    .links a { color: var(--red); text-decoration: none; font-weight: 500; cursor: pointer; }
    .links a:hover { text-decoration: underline; }
    .footer { position: relative; z-index: 1; margin-top: 22px; font-size: 12px; color: rgba(255,255,255,0.9); }
    .swal2-popup.swal-popup { font-family: 'Prompt', sans-serif; border-radius: 20px; }
    .swal2-popup.swal-popup .swal2-title { color: #333; font-weight: 600; }
    .swal-btn {
      font-family: 'Prompt', sans-serif; font-size: 16px; font-weight: 500; color: #fff;
      background: linear-gradient(90deg, var(--red), var(--purple)); border: none; border-radius: 50px;
      padding: 10px 34px; margin: 0 6px; cursor: pointer; transition: transform 0.15s, box-shadow 0.15s;
    }
    .swal-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(142, 45, 226, 0.35); }
    .swal2-timer-progress-bar { background: linear-gradient(90deg, var(--red), var(--purple)); }
    .lock-sec { color: var(--red); font-size: 22px; }
    @media (max-width: 1024px) {
      .keypad { display: grid; }
      .hint { display: none; }
      .code-inputs input { cursor: default; caret-color: transparent; }
      .logo { width: 90px; margin-bottom: 12px; }
      .subtitle { margin-bottom: 20px; }
    }
    @media (max-width: 420px) {
      body { padding: 14px; }
      .login-card { padding: 28px 14px 22px; border-radius: 20px; }
      .code-inputs { gap: 5px; }
      .code-inputs input { width: 34px; height: 46px; font-size: 18px; border-radius: 8px; }
      .keypad { gap: 12px 18px; }
    }
  </style>
</head>
<body>

  <div class="bg-circle c1"></div>
  <div class="bg-circle c2"></div>
  <div class="bg-circle c3"></div>

  <div class="login-card">
    <img src="img/logo.png" alt="Logo" class="logo">
    <h1>เข้าสู่ระบบ</h1>
    <p class="subtitle">กรุณากรอกรหัสตัวเลข 8 หลัก</p>

    <div class="code-inputs" id="codeInputs">
      <?php for ($i = 0; $i < 8; $i++): ?>
      <input type="text" inputmode="numeric" maxlength="1" autocomplete="off">
      <?php endfor; ?>
    </div>
    <p class="hint">กรอกครบ 8 หลัก ระบบจะเข้าสู่ระบบให้อัตโนมัติ</p>

    <div class="keypad" id="keypad">
      <button type="button" class="key" data-key="1"><span class="num">1</span><span class="letters"></span></button>
      <button type="button" class="key" data-key="2"><span class="num">2</span><span class="letters">ABC</span></button>
      <button type="button" class="key" data-key="3"><span class="num">3</span><span class="letters">DEF</span></button>
      <button type="button" class="key" data-key="4"><span class="num">4</span><span class="letters">GHI</span></button>
      <button type="button" class="key" data-key="5"><span class="num">5</span><span class="letters">JKL</span></button>
      <button type="button" class="key" data-key="6"><span class="num">6</span><span class="letters">MNO</span></button>
      <button type="button" class="key" data-key="7"><span class="num">7</span><span class="letters">PQRS</span></button>
      <button type="button" class="key" data-key="8"><span class="num">8</span><span class="letters">TUV</span></button>
      <button type="button" class="key" data-key="9"><span class="num">9</span><span class="letters">WXYZ</span></button>
      <button type="button" class="key action" data-key="clear">ล้าง</button>
      <button type="button" class="key" data-key="0"><span class="num">0</span><span class="letters"></span></button>
      <button type="button" class="key action" data-key="back" aria-label="ลบ">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 4H8l-7 8 7 8h13a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z"/>
          <line x1="18" y1="9" x2="12" y2="15"/><line x1="12" y1="9" x2="18" y2="15"/>
        </svg>
      </button>
    </div>

    <div class="links">ลืมรหัส? <a id="contactLink">ติดต่อเจ้าหน้าที่</a></div>
  </div>

  <div class="footer">© <?= date('Y') ?> All rights reserved.</div>

  <script>
    const CSRF         = <?= json_encode($_SESSION['csrf']) ?>;
    const INITIAL_LOCK = <?= (int) lockRemaining() ?>;
    const CONTACT_TEXT = <?= json_encode(CONTACT_TEXT, JSON_UNESCAPED_UNICODE) ?>;

    const inputs    = Array.from(document.querySelectorAll('#codeInputs input'));
    const container = document.getElementById('codeInputs');
    const keypad    = document.getElementById('keypad');
    const mobileMQ  = window.matchMedia('(max-width: 1024px)');
    let busy = false;

    const getCode  = () => inputs.map(i => i.value).join('');
    const isMobile = () => mobileMQ.matches;
    const vibrate  = (p) => { if (navigator.vibrate) navigator.vibrate(p); };

    const Alert = Swal.mixin({
      customClass: { popup: 'swal-popup', confirmButton: 'swal-btn' },
      buttonsStyling: false, returnFocus: false, heightAuto: false
    });
    const Toast = Swal.mixin({
      toast: true, position: 'top', showConfirmButton: false, timer: 2200, timerProgressBar: true,
      customClass: { popup: 'swal-popup' }, heightAuto: false
    });

    function applyMode() {
      const m = isMobile();
      inputs.forEach(i => {
        i.readOnly = m;
        i.setAttribute('inputmode', m ? 'none' : 'numeric');
      });
      if (m) document.activeElement && document.activeElement.blur();
      else if (!busy) inputs[0].focus();
      updateState();
    }
    mobileMQ.addEventListener('change', applyMode);

    function updateState() {
      const firstEmpty = inputs.findIndex(i => !i.value);
      inputs.forEach((i, idx) => {
        i.classList.toggle('filled', i.value !== '');
        i.classList.toggle('active', isMobile() && idx === firstEmpty && !busy);
      });
      if (getCode().length < 8) container.classList.remove('error');
    }

    function resetInputs() { inputs.forEach(i => { i.value = ''; i.classList.remove('filled'); }); }
    function ready() { busy = false; container.classList.remove('error'); updateState(); if (!isMobile()) inputs[0].focus(); }

    inputs.forEach((input, index) => {
      input.addEventListener('input', () => {
        if (busy) { input.value = ''; return; }
        input.value = input.value.replace(/[^0-9]/g, '').slice(-1);
        if (input.value && index < inputs.length - 1) inputs[index + 1].focus();
        updateState();
        if (getCode().length === 8) { input.blur(); verify(getCode()); }
      });
      input.addEventListener('keydown', (e) => {
        if (isMobile() || busy) return;
        if (e.key === 'Backspace' && !input.value && index > 0) {
          inputs[index - 1].focus(); inputs[index - 1].value = ''; updateState();
        }
        if (e.key === 'ArrowLeft' && index > 0) inputs[index - 1].focus();
        if (e.key === 'ArrowRight' && index < inputs.length - 1) inputs[index + 1].focus();
      });
      input.addEventListener('paste', (e) => {
        e.preventDefault();
        if (busy) return;
        const digits = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 8);
        digits.split('').forEach((d, i) => { if (inputs[i]) inputs[i].value = d; });
        updateState();
        if (digits.length === 8) { document.activeElement && document.activeElement.blur(); verify(getCode()); }
        else if (!isMobile()) { inputs[Math.min(digits.length, 7)].focus(); }
      });
      input.addEventListener('focus', () => { if (!isMobile()) input.select(); });
    });

    function pressDigit(d) {
      if (busy) return;
      const idx = inputs.findIndex(i => !i.value);
      if (idx === -1) return;
      inputs[idx].value = d; vibrate(10); updateState();
      if (getCode().length === 8) setTimeout(() => verify(getCode()), 150);
    }
    function pressBack() {
      if (busy) return;
      const filled = inputs.filter(i => i.value);
      if (!filled.length) return;
      filled[filled.length - 1].value = ''; vibrate(10); updateState();
    }
    function pressClear() { if (busy) return; resetInputs(); vibrate(15); updateState(); }

    keypad.addEventListener('click', (e) => {
      const key = e.target.closest('.key');
      if (!key) return;
      const k = key.dataset.key;
      if (k === 'back') pressBack(); else if (k === 'clear') pressClear(); else pressDigit(k);
    });

    async function verify(code) {
      if (busy) return;
      if (!/^\d{8}$/.test(code)) return;
      busy = true; updateState();
      Alert.fire({ title: 'กำลังตรวจสอบ...', allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });
      try {
        const res = await fetch(window.location.pathname, { method: 'POST', body: new URLSearchParams({ code, csrf: CSRF }) });
        const data = await res.json();
        if (data.ok) loginSuccess(data);
        else if (data.expired) location.reload();
        else if (data.locked) { container.classList.add('error'); vibrate([80, 50, 80]); resetInputs(); startLock(data.locked); }
        else {
          container.classList.add('error'); vibrate([80, 50, 80]); resetInputs();
          Alert.fire({ icon: 'error', title: 'รหัสไม่ถูกต้อง', html: data.left !== undefined ? `เหลือโอกาสอีก <b>${data.left}</b> ครั้ง` : data.message, timer: 1500, timerProgressBar: true, showConfirmButton: false }).then(ready);
        }
      } catch (err) {
        ready();
        Alert.fire({ icon: 'error', title: 'เชื่อมต่อไม่สำเร็จ', text: 'กรุณาลองใหม่', timer: 1500, showConfirmButton: false });
      }
    }

    function loginSuccess(data) {
      vibrate(30);
      Alert.fire({
        icon: 'success',
        title: data.name ? `ยินดีต้อนรับ คุณ${escapeHtml(data.name)}` : 'เข้าสู่ระบบสำเร็จ',
        html: data.role === 'admin' ? '<span style="color:#8E2DE2;font-weight:650">สิทธิ์: ผู้ดูแลระบบ (Admin)</span>' : 'สิทธิ์: ผู้ใช้ทั่วไป (User)',
        timer: 1000, showConfirmButton: false, allowOutsideClick: false
      });
      setTimeout(() => { window.location.href = data.redirect || 'home.php'; }, 1000);
    }

    function startLock(sec) {
      busy = true; keypad.classList.add('locked'); inputs.forEach(i => i.disabled = true); updateState();
      let timer;
      Alert.fire({
        icon: 'warning', title: 'กรอกผิดหลายครั้ง',
        html: `ระบบล็อกชั่วคราว กรุณารอ <b class="lock-sec">${sec}</b> วินาที`,
        timer: sec * 1000, timerProgressBar: true, showConfirmButton: false, allowOutsideClick: false,
        didOpen: () => {
          const b = Swal.getPopup().querySelector('.lock-sec');
          timer = setInterval(() => { const l = Swal.getTimerLeft(); if (l) b.textContent = Math.ceil(l / 1000); }, 200);
        },
        willClose: () => clearInterval(timer)
      }).then(() => { keypad.classList.remove('locked'); inputs.forEach(i => i.disabled = false); ready(); Toast.fire({ icon: 'info', title: 'กรอกรหัสใหม่ได้แล้ว' }); });
    }

    document.getElementById('contactLink').addEventListener('click', () => {
      Alert.fire({ icon: 'question', title: 'ลืมรหัสใช่ไหม?', html: `กรุณาติดต่อเจ้าหน้าที่<br><b>${escapeHtml(CONTACT_TEXT)}</b>`, confirmButtonText: 'ปิด' });
    });

    function escapeHtml(s) { return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

    applyMode();
    if (INITIAL_LOCK > 0) startLock(INITIAL_LOCK);
  </script>
</body>
</html>