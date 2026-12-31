# 🚀 ZIP Deployer — Localhost from ZIP (Termux)

Upload ZIP → auto extract → deteksi bahasa → jalan sebagai localhost beneran.
Support **PHP, Laravel, Python, Node.js, Ruby, Go, Rust, HTML statis**.

Semua dalam **1 file** (`index.php`). Ringan. Offline. Cocok untuk Termux.

---

## ✨ Fitur

- 🧠 Auto-detect bahasa dari isi ZIP
- 📦 Multi-bahasa (PHP, Laravel, Python, Node, Ruby, Go, Rust, Static)
- 🌐 Preview iframe asli dari `localhost:8081+`
- 📋 Live logs realtime di UI
- 🔢 Multi project (upload banyak ZIP sekaligus)
- 🏠 LAN access (HP lain di WiFi sama bisa akses)
- 🧹 Auto-cleanup (CTRL+C → semua child process di-kill)
- 🎨 Dark UI responsive
- 📱 Single file, gak ada dependency lain

---

## 📋 Requirements

- Termux ([F-Droid](https://f-droid.org/packages/com.termux/))
- PHP 8.x
- Python
- Browser (Chrome, Firefox, Edge, Safari)

---

╔════════════════════════════════════════════╗
║              STEP 1                        ║
║              Install                       ║
╚════════════════════════════════════════════╝

pkg update -y && pkg upgrade -y
pkg install php python -y

opsional (sesuai kebutuhan project kamu) 

pkg install nodejs -y    # Node.js / Express / React build
pkg install ruby -y      # Ruby / Rails / Sinatra
pkg install golang -y    # Go
pkg install rust -y      # Rust
pkg install unzip -y     # fallback extractor

cek :

php -v       # harus muncul PHP 8.x
python -V    # harus muncul Python 3.x

╔════════════════════════════════════════════╗
║              STEP 2                        ║
║              Buat File                     ║
╚════════════════════════════════════════════╝

mkdir -p ~/zip-deployer && cd ~/zip-deployer
nano index.php

cek file :

ls -la
# harus ada index.php

╔════════════════════════════════════════════╗
║              STEP 3                        ║
║              Jalankan                      ║
╚════════════════════════════════════════════╝

cd ~/zip-deployer
php index.php

output yang benar : 

╔════════════════════════════════════════╗
║   🚀 ZIP DEPLOYER — Running (PHP)     ║
╠════════════════════════════════════════╣
║  Local : http://localhost:8080                ║
║  LAN   : http://192.168.x.x:8080              ║
║  Stop  : CTRL+C                               ║
╚════════════════════════════════════════╝

Buka di browser: http: //localhost: 8080

Upload ZIP → langsung jalan 
