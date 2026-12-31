<?php
// deployer.php — ZIP Deployer untuk Termux (single file)
// Jalankan: php deployer.php

// ============ CONFIG ============
define('BASE_DIR', getenv('HOME') . '/zip-deployer');
define('PROJECTS_DIR', BASE_DIR . '/projects');
define('LOGS_DIR', BASE_DIR . '/logs');
define('TMP_DIR', BASE_DIR . '/tmp');
define('STATE_FILE', BASE_DIR . '/state.json');
define('MANAGER_PORT', 8080);

// ============ UI HTML (didefinisikan duluan biar selalu ada) ============
define('UI_HTML', <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>🚀 ZIP Deployer</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;background:#0d1117;color:#e6edf3;min-height:100vh}
header{background:#161b22;border-bottom:1px solid #30363d;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;position:sticky;top:0;z-index:100}
h1{font-size:17px;color:#58a6ff}
.server-info{font-size:12px;color:#8b949e;font-family:monospace}
main{padding:20px;max-width:1200px;margin:0 auto}
.upload-zone{border:2px dashed #30363d;border-radius:14px;padding:44px 20px;text-align:center;transition:.2s;cursor:pointer;margin-bottom:22px;background:#0d1117}
.upload-zone:hover,.upload-zone.drag{border-color:#58a6ff;background:rgba(88,166,255,.05)}
.upload-zone .icon{font-size:44px;margin-bottom:10px}
.upload-zone h2{font-size:18px;margin-bottom:6px}
.upload-zone p{color:#8b949e;margin-bottom:14px;font-size:13px}
.btn{background:#238636;color:#fff;border:none;padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:.15s}
.btn:hover{background:#2ea043}
.btn:disabled{opacity:.5;cursor:not-allowed}
.btn-secondary{background:#21262d;color:#e6edf3;border:1px solid #30363d}
.btn-secondary:hover{background:#30363d}
.btn-danger{background:#da3633}
.btn-danger:hover{background:#f85149}
.btn-small{padding:6px 12px;font-size:12px}
.supported{margin-top:14px;font-size:11px;color:#6e7681;line-height:1.6}
.progress{background:#161b22;border:1px solid #30363d;border-radius:10px;padding:16px;margin-bottom:22px}
.progress-bar{height:6px;background:#21262d;border-radius:3px;overflow:hidden;margin-bottom:10px}
.progress-fill{height:100%;background:#58a6ff;transition:width .3s;width:0%}
.progress-text{font-size:13px;color:#8b949e}
.section-title{font-size:13px;text-transform:uppercase;color:#8b949e;letter-spacing:.5px;margin-bottom:12px;font-weight:600}
.projects-grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(300px,1fr))}
.project-card{background:#161b22;border:1px solid #30363d;border-radius:10px;padding:14px;transition:.15s}
.project-card:hover{border-color:#58a6ff}
.project-header{display:flex;align-items:start;justify-content:space-between;gap:8px;margin-bottom:8px}
.project-name{font-weight:600;font-size:14px;word-break:break-word}
.project-type{background:rgba(88,166,255,.15);color:#58a6ff;padding:2px 8px;border-radius:12px;font-size:10px;font-weight:700;text-transform:uppercase;flex-shrink:0}
.project-url{font-family:monospace;font-size:12px;color:#3fb950;margin-bottom:10px;word-break:break-all}
.project-actions{display:flex;gap:6px;flex-wrap:wrap}
.modal{position:fixed;inset:0;background:rgba(0,0,0,.92);z-index:1000;display:flex;flex-direction:column}
.modal[hidden]{display:none}
.modal-header{background:#161b22;padding:10px 14px;display:flex;align-items:center;gap:10px;border-bottom:1px solid #30363d;flex-wrap:wrap}
.modal-title{font-weight:600;font-size:14px}
.modal-url{font-family:monospace;font-size:12px;color:#3fb950;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}
.modal-actions{display:flex;gap:6px}
.modal-body{flex:1;display:flex;overflow:hidden;position:relative}
.modal iframe{flex:1;border:none;background:#fff}
.modal-logs{background:#0d1117;border-top:1px solid #30363d;max-height:180px;overflow-y:auto;padding:8px 14px;font-family:monospace;font-size:11px;color:#8b949e;display:none}
.modal-logs.active{display:block}
.log-line{padding:1px 0;white-space:pre-wrap;word-break:break-all}
@media(max-width:600px){
  .projects-grid{grid-template-columns:1fr}
  .upload-zone{padding:30px 14px}
  .modal-title{font-size:12px;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
}
</style>
</head>
<body>

<header>
  <h1>🚀 ZIP Deployer</h1>
  <div class="server-info" id="serverHost"></div>
</header>

<main>
  <div class="upload-zone" id="uploadZone">
    <div class="icon">📦</div>
    <h2>Upload ZIP</h2>
    <p>Drag & drop atau klik untuk pilih file</p>
    <input type="file" id="fileInput" accept=".zip" hidden>
    <button class="btn" id="btnSelect">Pilih ZIP</button>
    <div class="supported">🐘 PHP · 🐘 Laravel · 🐍 Python · 💚 Node.js · 💎 Ruby · 🐹 Go · 🦀 Rust · 📄 Static HTML</div>
  </div>

  <div class="progress" id="progress" hidden>
    <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
    <div class="progress-text" id="progressText">Menyiapkan...</div>
  </div>

  <section id="projectsSection" hidden>
    <h2 class="section-title">📂 Project Aktif</h2>
    <div class="projects-grid" id="projectsGrid"></div>
  </section>
</main>

<div class="modal" id="previewModal" hidden>
  <div class="modal-header">
    <div class="modal-title" id="modalTitle"></div>
    <div class="modal-url" id="modalUrl"></div>
    <div class="modal-actions">
      <button class="btn btn-secondary btn-small" id="btnLogs">📋 Logs</button>
      <button class="btn btn-secondary btn-small" id="btnReload">↻</button>
      <button class="btn btn-secondary btn-small" id="btnOpenTab">⤢</button>
      <button class="btn btn-secondary btn-small" id="btnClose">✕</button>
    </div>
  </div>
  <div class="modal-body">
    <iframe id="previewFrame" sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-modals allow-downloads allow-top-navigation-by-user-activation"></iframe>
  </div>
  <div class="modal-logs" id="modalLogs"></div>
</div>

<script>
const $ = id => document.getElementById(id);
const uploadZone = $('uploadZone'), fileInput = $('fileInput'), btnSelect = $('btnSelect');
const progress = $('progress'), progressFill = $('progressFill'), progressText = $('progressText');
const projectsSection = $('projectsSection'), projectsGrid = $('projectsGrid');
const previewModal = $('previewModal'), previewFrame = $('previewFrame');
const modalTitle = $('modalTitle'), modalUrl = $('modalUrl'), modalLogs = $('modalLogs');

let projects = [];
let logInterval = null;
let currentPreviewId = null;

const HOST = window.location.hostname || 'localhost';
$('serverHost').textContent = 'Server: ' + HOST + ':' + (window.location.port || 80);
function getProjectUrl(p) { return 'http://' + HOST + ':' + p.port; }
function iconFor(t){return {php:'🐘',laravel:'🐘',node:'💚',python:'🐍',ruby:'💎',go:'🐹',rust:'🦀',static:'📄'}[t]||'📦';}
function typeBadge(t){return {php:'PHP',laravel:'Laravel',node:'Node.js',python:'Python',ruby:'Ruby',go:'Go',rust:'Rust',static:'Static'}[t]||t;}

function renderProjects() {
  if (projects.length === 0) { projectsSection.hidden = true; return; }
  projectsSection.hidden = false;
  projectsGrid.innerHTML = '';
  projects.forEach(p => {
    const card = document.createElement('div');
    card.className = 'project-card';
    const url = getProjectUrl(p);
    card.innerHTML =
      '<div class="project-header">' +
        '<div class="project-name">' + iconFor(p.type) + ' ' + p.name + '</div>' +
        '<span class="project-type">' + typeBadge(p.type) + '</span>' +
      '</div>' +
      '<div class="project-url">' + url + '</div>' +
      '<div class="project-actions">' +
        '<button class="btn btn-small" data-action="preview">👁 Preview</button>' +
        '<button class="btn btn-secondary btn-small" data-action="open">⤢ Tab</button>' +
        '<button class="btn btn-secondary btn-small" data-action="logs">📋 Logs</button>' +
        '<button class="btn btn-danger btn-small" data-action="stop">⏹ Stop</button>' +
      '</div>';
    card.querySelector('[data-action="preview"]').onclick = () => openPreview(p, false);
    card.querySelector('[data-action="open"]').onclick = () => window.open(url, '_blank');
    card.querySelector('[data-action="logs"]').onclick = () => openPreview(p, true);
    card.querySelector('[data-action="stop"]').onclick = () => stopProject(p.id);
    projectsGrid.appendChild(card);
  });
}

async function fetchProjects() {
  try {
    const r = await fetch('/api/projects');
    projects = await r.json();
    renderProjects();
  } catch(e) { console.error(e); }
}

async function uploadZip(file) {
  if (!file.name.toLowerCase().endsWith('.zip')) { alert('File harus .zip'); return; }
  if (file.size > 500 * 1024 * 1024) { alert('File > 500 MB, terlalu besar'); return; }

  progress.hidden = false;
  progressFill.style.width = '0%';
  progressFill.style.background = '#58a6ff';
  progressText.textContent = 'Uploading ' + file.name + ' (' + (file.size/1024/1024).toFixed(1) + ' MB)...';
  btnSelect.disabled = true;

  let fake = 0;
  const fakeInt = setInterval(() => {
    fake = Math.min(fake + 3, 85);
    progressFill.style.width = fake + '%';
  }, 200);

  try {
    const fd = new FormData();
    fd.append('file', file, file.name);
    const r = await fetch('/api/upload', { method: 'POST', body: fd });
    clearInterval(fakeInt);
    progressFill.style.width = '100%';
    const data = await r.json();
    if (!r.ok || data.error) throw new Error(data.error || 'Upload failed');

    progressText.textContent = '✓ ' + data.name + ' running di port ' + data.port + ' (' + data.type + ')';
    await fetchProjects();
    setTimeout(() => { progress.hidden = true; }, 2500);
    setTimeout(() => {
      const proj = projects.find(p => p.id === data.id);
      if (proj) openPreview(proj, false);
    }, 500);
  } catch(err) {
    clearInterval(fakeInt);
    console.error(err);
    progressText.textContent = '✗ Error: ' + err.message;
    progressFill.style.background = '#f85149';
    progressFill.style.width = '100%';
    setTimeout(() => { progress.hidden = true; }, 6000);
  } finally {
    btnSelect.disabled = false;
  }
}

function openPreview(p, showLogs) {
  currentPreviewId = p.id;
  modalTitle.textContent = iconFor(p.type) + ' ' + p.name;
  modalUrl.textContent = getProjectUrl(p);
  previewFrame.src = getProjectUrl(p);
  previewModal.hidden = false;
  modalLogs.classList.toggle('active', showLogs);
  if (logInterval) clearInterval(logInterval);
  if (showLogs) {
    updateLogs(p.id);
    logInterval = setInterval(() => updateLogs(p.id), 2000);
  }
}

async function updateLogs(id) {
  try {
    const r = await fetch('/api/projects');
    const list = await r.json();
    const p = list.find(x => x.id === id);
    if (!p) return;
    modalLogs.innerHTML = (p.log_lines || []).map(l =>
      '<div class="log-line">' + l.replace(/</g, '&lt;') + '</div>'
    ).join('') || '<div class="log-line">(no logs yet)</div>';
    modalLogs.scrollTop = modalLogs.scrollHeight;
  } catch(e) {}
}

async function stopProject(id) {
  if (!confirm('Stop project ini?')) return;
  try {
    await fetch('/api/stop', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({id}),
    });
    await fetchProjects();
  } catch(e) { console.error(e); }
}

uploadZone.onclick = e => {
  if (e.target.tagName !== 'BUTTON' && e.target.tagName !== 'INPUT') fileInput.click();
};
btnSelect.onclick = e => { e.stopPropagation(); fileInput.click(); };
fileInput.onchange = e => {
  if (e.target.files[0]) uploadZip(e.target.files[0]);
  fileInput.value = '';
};
['dragenter','dragover'].forEach(ev => uploadZone.addEventListener(ev, e => {
  e.preventDefault(); uploadZone.classList.add('drag');
}));
['dragleave','drop'].forEach(ev => uploadZone.addEventListener(ev, e => {
  e.preventDefault(); uploadZone.classList.remove('drag');
}));
uploadZone.addEventListener('drop', e => {
  const f = e.dataTransfer.files[0];
  if (f) uploadZip(f);
});

$('btnClose').onclick = () => {
  previewModal.hidden = true;
  previewFrame.src = 'about:blank';
  if (logInterval) { clearInterval(logInterval); logInterval = null; }
};
$('btnReload').onclick = () => { previewFrame.src = previewFrame.src; };
$('btnOpenTab').onclick = () => { window.open(modalUrl.textContent, '_blank'); };
$('btnLogs').onclick = () => {
  modalLogs.classList.toggle('active');
  if (modalLogs.classList.contains('active') && currentPreviewId) {
    updateLogs(currentPreviewId);
    if (logInterval) clearInterval(logInterval);
    logInterval = setInterval(() => updateLogs(currentPreviewId), 2000);
  }
};

fetchProjects();
setInterval(fetchProjects, 5000);
</script>
</body>
</html>
HTML);

// ============ ROUTER (built-in server mode) ============
if (php_sapi_name() === 'cli-server') {
    handle_request();
    exit;
}

// ============ CLI LAUNCHER ============
run_server();
exit;

// ============ IMPLEMENTATION ============
function handle_request() {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    if (strpos($path, '/api/') === 0) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            switch ($path) {
                case '/api/upload':   handle_upload();   break;
                case '/api/projects': handle_projects(); break;
                case '/api/stop':     handle_stop();     break;
                case '/api/delete':   handle_delete();   break;
                default: json_out(['error' => 'Not found'], 404);
            }
        } catch (Throwable $e) {
            json_out(['error' => $e->getMessage()], 500);
        }
        return;
    }

    if ($path === '/' || $path === '/index.html') {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo UI_HTML;
        return;
    }

    http_response_code(404);
    echo 'Not found';
}

function run_server() {
    @mkdir(BASE_DIR, 0755, true);
    @mkdir(PROJECTS_DIR, 0755, true);
    @mkdir(LOGS_DIR, 0755, true);
    @mkdir(TMP_DIR, 0755, true);

    // Clean stale state
    @unlink(STATE_FILE);

    // Cleanup on exit
    register_shutdown_function(function () {
        cleanup_all();
    });

    // Get LAN IP
    $ip = '';
    foreach ([
        "ifconfig 2>/dev/null | grep -E 'inet ' | grep -v '127.0.0.1' | awk '{print \$2}' | head -n1",
        "ip -4 addr show 2>/dev/null | grep 'inet ' | grep -v '127.0.0.1' | awk '{print \$2}' | cut -d/ -f1 | head -n1",
        "hostname -I 2>/dev/null | awk '{print \$1}'"
    ] as $cmd) {
        $out = trim((string)@shell_exec($cmd));
        if ($out) { $ip = $out; break; }
    }
    if (!$ip) $ip = '127.0.0.1';

    echo "╔════════════════════════════════════════╗\n";
    echo "║   🚀 ZIP DEPLOYER — Running (PHP)     ║\n";
    echo "╠════════════════════════════════════════╣\n";
    printf("║  Local : http://localhost:%-4d        ║\n", MANAGER_PORT);
    printf("║  LAN   : http://%-15s:%-4d    ║\n", $ip, MANAGER_PORT);
    echo "║  Stop  : CTRL+C                        ║\n";
    echo "╚════════════════════════════════════════╝\n";
    echo "\n";

    $cmd = sprintf(
        'PHP_CLI_SERVER_WORKERS=4 %s -d upload_max_filesize=600M -d post_max_size=600M -d memory_limit=512M -d upload_tmp_dir=%s -S 0.0.0.0:%d %s',
        escapeshellarg(PHP_BINARY),
        escapeshellarg(TMP_DIR),
        MANAGER_PORT,
        escapeshellarg(__FILE__)
    );

    passthru($cmd);
}

function json_out($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function load_state() {
    if (!file_exists(STATE_FILE)) return [];
    $d = json_decode((string)@file_get_contents(STATE_FILE), true);
    return is_array($d) ? $d : [];
}

function save_state($state) {
    @file_put_contents(STATE_FILE, json_encode($state, JSON_PRETTY_PRINT));
}

function is_alive($pid) {
    exec("kill -0 " . (int)$pid . " 2>/dev/null", $o, $ret);
    return $ret === 0;
}

function find_free_port() {
    for ($p = 8081; $p < 9100; $p++) {
        $fp = @fsockopen('127.0.0.1', $p, $en, $es, 0.1);
        if (!$fp) return $p;
        @fclose($fp);
    }
    return null;
}

function read_tail($file, $lines = 100) {
    if (!file_exists($file)) return [];
    $c = @file_get_contents($file);
    if ($c === false) return [];
    $all = explode("\n", $c);
    return array_slice($all, -$lines);
}

function handle_upload() {
    if (!isset($_FILES['file'])) json_out(['error' => 'No file uploaded'], 400);
    $f = $_FILES['file'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errs = [
            UPLOAD_ERR_INI_SIZE => 'File too large (upload_max_filesize)',
            UPLOAD_ERR_FORM_SIZE => 'File too large',
            UPLOAD_ERR_PARTIAL => 'Partial upload',
            UPLOAD_ERR_NO_FILE => 'No file',
            UPLOAD_ERR_NO_TMP_DIR => 'No tmp dir',
            UPLOAD_ERR_CANT_WRITE => 'Cannot write',
            UPLOAD_ERR_EXTENSION => 'PHP extension error',
        ];
        json_out(['error' => $errs[$f['error']] ?? "Upload error {$f['error']}"], 400);
    }

    $filename = basename($f['name']);
    if (!preg_match('/\.zip$/i', $filename)) json_out(['error' => 'File harus .zip'], 400);

    $name = pathinfo($filename, PATHINFO_FILENAME);
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name) ?: 'project';

    $work_id = 'work-' . time() . '-' . bin2hex(random_bytes(3));
    $work_dir = PROJECTS_DIR . '/' . $work_id;
    @mkdir($work_dir, 0755, true);

    $zip_path = $work_dir . '/_upload.zip';
    if (!move_uploaded_file($f['tmp_name'], $zip_path)) {
        json_out(['error' => 'Failed to save uploaded file'], 500);
    }

    $source = $work_dir . '/source';
    @mkdir($source, 0755, true);

    try {
        extract_zip($zip_path, $source);
    } catch (Throwable $e) {
        @unlink($zip_path);
        @shell_exec('rm -rf ' . escapeshellarg($work_dir));
        json_out(['error' => $e->getMessage()], 400);
    }
    @unlink($zip_path);

    // Flatten single subfolder (common for GitHub ZIPs)
    $items = array_values(array_filter(scandir($source), fn($x) => $x[0] !== '.' && $x !== '__MACOSX'));
    if (count($items) === 1 && is_dir($source . '/' . $items[0])) {
        $inner = $source . '/' . $items[0];
        foreach (scandir($inner) as $x) {
            if ($x === '.' || $x === '..') continue;
            @rename($inner . '/' . $x, $source . '/' . $x);
        }
        @rmdir($inner);
    }

    $type = detect_type($source);

    try {
        [$pid, $port, $cmd] = spawn_project($source, $type, $name, $work_id);
    } catch (Throwable $e) {
        @shell_exec('rm -rf ' . escapeshellarg($work_dir));
        json_out(['error' => $e->getMessage()], 500);
    }

    json_out([
        'id'    => $pid,
        'port'  => $port,
        'type'  => $type,
        'name'  => $name,
        'url'   => "http://localhost:$port",
        'cmd'   => $cmd,
    ]);
}

function handle_projects() {
    $state = load_state();
    $changed = false;
    $out = [];
    foreach ($state as $id => $info) {
        if (!is_alive($info['pid'])) {
            unset($state[$id]);
            $changed = true;
            continue;
        }
        $info['id'] = $id;
        $info['log_lines'] = read_tail($info['log_file'] ?? '', 100);
        $info['running'] = true;
        $out[] = $info;
    }
    if ($changed) save_state($state);
    json_out($out);
}

function handle_stop() {
    $data = json_decode((string)file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    if (!$id) json_out(['error' => 'Missing id'], 400);
    $state = load_state();
    if (!isset($state[$id])) json_out(['error' => 'Not found'], 404);
    stop_project($id, $state);
    json_out(['ok' => true]);
}

function handle_delete() {
    $data = json_decode((string)file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    if (!$id) json_out(['error' => 'Missing id'], 400);
    $state = load_state();
    if (isset($state[$id])) {
        stop_project($id, $state);
        $dir = dirname($state[$id]['path']);
        @shell_exec('rm -rf ' . escapeshellarg($dir));
    }
    json_out(['ok' => true]);
}

function stop_project($id, &$state) {
    if (!isset($state[$id])) return false;
    $pid = (int)$state[$id]['pid'];
    @shell_exec("pkill -TERM -P $pid 2>/dev/null");
    @shell_exec("kill -TERM $pid 2>/dev/null");
    usleep(300000);
    @shell_exec("pkill -KILL -P $pid 2>/dev/null");
    @shell_exec("kill -KILL $pid 2>/dev/null");
    unset($state[$id]);
    save_state($state);
    return true;
}

function cleanup_all() {
    $state = load_state();
    foreach ($state as $id => $info) {
        stop_project($id, $state);
    }
    @unlink(STATE_FILE);
}

function extract_zip($zip_path, $dest) {
    if (class_exists('ZipArchive')) {
        $z = new ZipArchive();
        if ($z->open($zip_path) !== true) throw new Exception('Invalid ZIP file');
        $ok = $z->extractTo($dest);
        $z->close();
        if (!$ok) throw new Exception('ZipArchive extract failed');
        return;
    }
    // Fallback: gunakan command unzip
    $out = [];
    exec('unzip -oq ' . escapeshellarg($zip_path) . ' -d ' . escapeshellarg($dest) . ' 2>&1', $out, $ret);
    if ($ret > 1) throw new Exception('unzip error: ' . implode(' ', $out));
}

function detect_type($dir) {
    if (file_exists("$dir/artisan")) return 'laravel';
    if (file_exists("$dir/package.json")) return 'node';
    if (file_exists("$dir/Gemfile") || file_exists("$dir/config.ru")) return 'ruby';
    if (file_exists("$dir/go.mod")) return 'go';
    if (file_exists("$dir/Cargo.toml")) return 'rust';

    foreach (['app.py','main.py','server.py','run.py','manage.py'] as $f) {
        if (file_exists("$dir/$f")) return 'python';
    }
    if (file_exists("$dir/requirements.txt") || file_exists("$dir/pyproject.toml")) return 'python';

    // Check for PHP files
    $hasPhp = false;
    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $f) {
            if ($f->isFile() && strtolower($f->getExtension()) === 'php') {
                $hasPhp = true;
                break;
            }
        }
    } catch (Throwable $e) {}
    if ($hasPhp) return 'php';

    return 'static';
}

function spawn_project($dir, $type, $name, $work_id) {
    $port = find_free_port();
    if (!$port) throw new Exception('No free port available (8081-9100 semua terpakai)');

    [$cmd, $cwd] = build_command($dir, $type, $port);

    $log_file = LOGS_DIR . '/' . $work_id . '.log';
    @mkdir(dirname($log_file), 0755, true);

    // Build shell script: cd, set env, spawn detached, echo PID
    $script = "cd " . escapeshellarg($cwd) . "\n"
            . "export PORT=$port HOST=0.0.0.0 BROWSER=none\n"
            . "nohup " . $cmd . " > " . escapeshellarg($log_file) . " 2>&1 </dev/null &\n"
            . "echo \$!\n";

    $pid = trim((string)shell_exec($script));
    if (!is_numeric($pid)) {
        throw new Exception("Spawn failed, tidak dapat PID: '" . substr($pid, 0, 100) . "'");
    }

    // Wait for process to be alive + port listening (max 10s)
    $ready = false;
    sleep(1);
    for ($i = 0; $i < 20; $i++) {
        if (!is_alive($pid)) {
            $logs = read_tail($log_file, 50);
            throw new Exception("Process exited immediately:\n" . implode("\n", $logs));
        }
        $fp = @fsockopen('127.0.0.1', $port, $en, $es, 0.3);
        if ($fp) { @fclose($fp); $ready = true; break; }
        usleep(500000);
    }
    if (!is_alive($pid)) {
        $logs = read_tail($log_file, 50);
        throw new Exception("Process died while starting:\n" . implode("\n", $logs));
    }
    // If not ready yet but process alive, still proceed (may need more time)

    $state = load_state();
    $state[$work_id] = [
        'pid'      => (int)$pid,
        'port'     => $port,
        'type'     => $type,
        'name'     => $name,
        'path'     => $dir,
        'cwd'      => $cwd,
        'cmd'      => $cmd,
        'log_file' => $log_file,
        'started'  => time(),
    ];
    save_state($state);

    return [$work_id, $port, $cmd];
}

function build_command($dir, $type, $port) {
    switch ($type) {
        case 'laravel':
            return ["php artisan serve --host=0.0.0.0 --port=$port", $dir];

        case 'php':
            $root = $dir;
            if (file_exists("$dir/public/index.php")) $root = "$dir/public";
            return ["php -S 0.0.0.0:$port -t " . escapeshellarg($root), $dir];

        case 'node':
            $pkg = [];
            if (file_exists("$dir/package.json")) {
                $pkg = @json_decode((string)@file_get_contents("$dir/package.json"), true) ?: [];
            }
            $scripts = $pkg['scripts'] ?? [];
            if (isset($scripts['start'])) return ['npm start', $dir];
            $cands = [];
            if (isset($pkg['main'])) $cands[] = $pkg['main'];
            $cands = array_merge($cands, ['server.js','app.js','index.js','main.js']);
            foreach ($cands as $c) {
                if (file_exists("$dir/$c")) return ['node ' . escapeshellarg($c), $dir];
            }
            return ['node index.js', $dir];

        case 'python':
            foreach (['app.py','main.py','server.py','run.py'] as $c) {
                if (file_exists("$dir/$c")) return ['python -u ' . escapeshellarg($c), $dir];
            }
            if (file_exists("$dir/manage.py")) {
                return ["python manage.py runserver 0.0.0.0:$port --noreload", $dir];
            }
            return ["python -u -m http.server $port --bind 0.0.0.0", $dir];

        case 'ruby':
            if (file_exists("$dir/config.ru")) return ["rackup -o 0.0.0.0 -p $port", $dir];
            return ["ruby -run -e httpd . -p $port -b 0.0.0.0", $dir];

        case 'go':
            return ['go run .', $dir];

        case 'rust':
            return ['cargo run', $dir];

        default:
            return ["python -u -m http.server $port --bind 0.0.0.0", $dir];
    }
}
