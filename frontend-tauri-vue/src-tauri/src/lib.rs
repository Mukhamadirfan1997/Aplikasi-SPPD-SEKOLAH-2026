use std::{
    collections::{HashMap, HashSet},
    fs,
    io::{Read, Write},
    net::{TcpListener, TcpStream},
    path::{Path, PathBuf},
    process::Command as StdCommand,
    sync::Mutex,
    time::{Duration, Instant},
};

use base64::Engine;
use serde::Serialize;
use tauri::{Manager, RunEvent, WebviewUrl, WebviewWindowBuilder};
use tauri_plugin_shell::{process::CommandChild, process::CommandEvent, ShellExt};

#[cfg(windows)]
use std::os::windows::process::CommandExt;
#[cfg(windows)]
use windows_sys::Win32::System::Threading::CREATE_NO_WINDOW;

/// Jalankan perintah bantu tanpa memunculkan jendela konsol di Windows.
fn tanpa_jendela(command: &mut StdCommand) -> &mut StdCommand {
    #[cfg(windows)]
    command.creation_flags(CREATE_NO_WINDOW);
    command
}

/// Status server PHP yang dibaca layar "Menyiapkan aplikasi...".
#[derive(Clone, Serialize, Default)]
#[serde(rename_all = "snake_case")]
struct StatusServer {
    port: u16,
    alamat: String,
    siap: bool,
    pesan: String,
    log: String,
}

/// State bersama untuk proses PHP sidecar dan lokasi berkas aplikasi.
struct AppState {
    child: Mutex<Option<CommandChild>>,
    status: Mutex<StatusServer>,
    data_dir: PathBuf,
    laravel_dir: PathBuf,
    php_dir: PathBuf,
    php_exe: PathBuf,
}

/// Titik masuk aplikasi Tauri.
pub fn run() {
    let app = tauri::Builder::default()
        .plugin(tauri_plugin_shell::init())
        .plugin(tauri_plugin_dialog::init())
        .plugin(tauri_plugin_opener::init())
        .plugin(tauri_plugin_updater::Builder::new().build())
        .setup(|app| {
            let handle = app.handle().clone();

            let resource_dir = app
                .path()
                .resource_dir()
                .unwrap_or_else(|_| PathBuf::from("."));

            let laravel_dir = pilih_folder_laravel(&resource_dir);
            let php_dir = pilih_folder_php(&resource_dir);
            let php_exe = pilih_php_exe(&resource_dir, &php_dir);

            let data_dir = app
                .path()
                .app_data_dir()
                .unwrap_or_else(|_| PathBuf::from(".").join("sppd-sekolah-data"));

            siapkan_folder_data(&data_dir);

            let log_file = data_dir.join("logs").join("server.log");

            app.manage(AppState {
                child: Mutex::new(None),
                status: Mutex::new(StatusServer {
                    pesan: "Menyiapkan aplikasi...".into(),
                    log: log_file.to_string_lossy().to_string(),
                    ..Default::default()
                }),
                data_dir,
                laravel_dir,
                php_dir,
                php_exe,
            });

            if let Err(galat) = jalankan_server(&handle) {
                if let Some(state) = handle.try_state::<AppState>() {
                    let mut status = state.status.lock().unwrap();
                    status.siap = false;
                    status.pesan = galat.clone();
                    catat_log(&state.data_dir, &format!("GAGAL MENYIAPKAN: {galat}"));
                }
            }

            Ok(())
        })
        .on_window_event(|window, event| {
            // Hanya jendela utama yang menghentikan server. Menutup jendela
            // pratinjau tidak boleh mematikan aplikasi/server.
            if window.label() == "main"
                && matches!(event, tauri::WindowEvent::CloseRequested { .. })
            {
                // Jendela pratinjau cetak ikut ditutup agar aplikasi benar-benar
                // berhenti saat jendela utama ditutup.
                if let Some(pratinjau) = window.app_handle().get_webview_window("pratinjau-cetak") {
                    let _ = pratinjau.close();
                }

                matikan_server(window.app_handle());
            }
        })
        .invoke_handler(tauri::generate_handler![
            status_server,
            simpan_berkas_unduhan,
            mulai_ulang_aplikasi,
            hentikan_sidecar,
            buka_folder_log,
            buka_pratinjau,
            buka_di_browser
        ])
        .build(tauri::generate_context!())
        .expect("gagal membangun aplikasi Tauri");

    app.run(|handle, event| {
        if let RunEvent::Exit = event {
            matikan_server(handle);
        }
    });
}

/// Status terkini server PHP untuk frontend.
#[tauri::command]
fn status_server(state: tauri::State<'_, AppState>) -> StatusServer {
    state.status.lock().unwrap().clone()
}

/// Simpan berkas unduhan ke lokasi yang dipilih pengguna lewat dialog simpan.
#[tauri::command]
fn simpan_berkas_unduhan(path: String, isi: Vec<u8>) -> Result<(), String> {
    if path.trim().is_empty() {
        return Err("Lokasi penyimpanan tidak boleh kosong.".into());
    }

    fs::write(&path, isi).map_err(|galat| format!("Berkas gagal disimpan: {galat}"))
}

/// Hentikan lalu jalankan ulang server PHP (dipakai setelah restore data).
#[tauri::command]
fn mulai_ulang_aplikasi(app: tauri::AppHandle) -> Result<StatusServer, String> {
    matikan_server(&app);

    if let Some(state) = app.try_state::<AppState>() {
        // Paksa pemeriksaan migrasi setelah database dipulihkan.
        let _ = fs::remove_file(state.data_dir.join(".skema"));
    }

    jalankan_server(&app)?;
    let state = app.state::<AppState>();
    let status = state.status.lock().unwrap().clone();
    Ok(status)
}

/// Buka folder log agar pengguna bisa melampirkan pesan galat.
#[tauri::command]
fn buka_folder_log(app: tauri::AppHandle) -> Result<(), String> {
    let state = app.state::<AppState>();
    let folder = state.data_dir.join("logs");
    fs::create_dir_all(&folder).map_err(|e| e.to_string())?;
    let mut perintah = StdCommand::new("explorer");
    tanpa_jendela(&mut perintah)
        .arg(folder)
        .spawn()
        .map_err(|e| e.to_string())?;
    Ok(())
}

/// Buka pratinjau cetak di jendela aplikasi sendiri (WebView2), bukan di
/// browser luar. Jendela yang sudah ada dipakai ulang dan diarahkan ke URL baru.
///
/// Command ini sengaja `async`: pembuatan jendela WebView2 di Windows bisa
/// deadlock bila dipanggil dari command sinkron, dan gejalanya jendela putih
/// tanpa isi.
#[tauri::command]
async fn buka_pratinjau(app: tauri::AppHandle, url: String) -> Result<(), String> {
    if !url.starts_with("http://") && !url.starts_with("https://") {
        return Err("Alamat pratinjau tidak valid.".to_string());
    }

    let alamat = url
        .parse::<tauri::Url>()
        .map_err(|e| format!("Alamat pratinjau tidak valid: {e}"))?;

    if let Some(jendela) = app.get_webview_window("pratinjau-cetak") {
        jendela
            .navigate(alamat)
            .map_err(|e| format!("Gagal membuka pratinjau: {e}"))?;
        let _ = jendela.set_focus();
        return Ok(());
    }

    WebviewWindowBuilder::new(&app, "pratinjau-cetak", WebviewUrl::External(alamat))
        .title("Pratinjau Cetak - SPPD Sekolah")
        .inner_size(1100.0, 850.0)
        .min_inner_size(760.0, 560.0)
        .center()
        .build()
        .map_err(|e| format!("Gagal membuka pratinjau: {e}"))?;

    Ok(())
}

/// Buka URL di browser bawaan Windows (cadangan bila jendela pratinjau gagal).
#[tauri::command]
fn buka_di_browser(app: tauri::AppHandle, url: String) -> Result<(), String> {
    use tauri_plugin_opener::OpenerExt;

    if !url.starts_with("http://") && !url.starts_with("https://") {
        return Err("Alamat pratinjau tidak valid.".to_string());
    }

    app.opener()
        .open_url(url, None::<&str>)
        .map_err(|e| format!("Gagal membuka browser: {e}"))
}

/// Siapkan folder data pengguna (AppData) agar data aman saat pembaruan.
fn siapkan_folder_data(data: &Path) {
    for folder in [
        "database",
        "storage/app/public",
        "storage/app/cadangan",
        "storage/framework/cache",
        "storage/framework/sessions",
        "storage/framework/views",
        "storage/logs",
        "logs",
    ] {
        let _ = fs::create_dir_all(data.join(folder));
    }
}

/// Tentukan folder Laravel: resource installer, atau folder proyek saat dev.
fn pilih_folder_laravel(resource_dir: &Path) -> PathBuf {
    if let Ok(khusus) = std::env::var("SPPD_LARAVEL_DIR") {
        return PathBuf::from(khusus);
    }

    let resource = resource_dir.join("laravel");
    if resource.join("artisan").is_file() {
        return resource;
    }

    Path::new(env!("CARGO_MANIFEST_DIR"))
        .parent()
        .and_then(Path::parent)
        .map(Path::to_path_buf)
        .unwrap_or(resource)
}

/// Tentukan folder PHP portable (berisi DLL, ext, dan php.ini).
fn pilih_folder_php(resource_dir: &Path) -> PathBuf {
    if let Ok(khusus) = std::env::var("SPPD_PHP_DIR") {
        return PathBuf::from(khusus);
    }

    let resource = resource_dir.join("php");
    if resource.join("php.exe").is_file() {
        return resource;
    }

    PathBuf::from("C:/xampp/php")
}

/// Tentukan berkas php.exe yang dipakai untuk perintah artisan.
fn pilih_php_exe(resource_dir: &Path, php_dir: &Path) -> PathBuf {
    let di_resource = php_dir.join("php.exe");
    if di_resource.is_file() {
        return di_resource;
    }

    let di_samping = resource_dir.join("php.exe");
    if di_samping.is_file() {
        return di_samping;
    }

    PathBuf::from("php.exe")
}

/// Buang aset frontend bernama hash dari versi lama yang ditinggalkan pemasang.
/// Daftar aset yang berlaku ditulis siapkan-sidecar.ps1 ke manifest-aset.json.
fn bersihkan_aset_lama(state: &AppState) {
    let manifest = state
        .laravel_dir
        .join("public/app/manifest-aset.json");
    let Ok(isi) = fs::read_to_string(&manifest) else {
        return;
    };
    let Ok(daftar) = serde_json::from_str::<Vec<String>>(&isi) else {
        return;
    };

    let aktif: HashSet<String> = daftar.into_iter().collect();
    let folder = state.laravel_dir.join("public/app/assets");
    let Ok(entri) = fs::read_dir(&folder) else {
        return;
    };

    let mut dibuang = 0;
    for berkas in entri.flatten() {
        let nama = berkas.file_name().to_string_lossy().into_owned();
        if berkas.path().is_file()
            && !aktif.contains(&nama)
            && fs::remove_file(berkas.path()).is_ok()
        {
            dibuang += 1;
        }
    }

    if dibuang > 0 {
        catat_log(&state.data_dir, &format!("ASET_LAMA_DIBUANG={}", dibuang));
    }
}

/// Jalankan PHP built-in server (satu proses) setelah menyiapkan data & migrasi.
fn jalankan_server(app: &tauri::AppHandle) -> Result<(), String> {
    let state = app.state::<AppState>();
    let dimulai = Instant::now();

    if !state.laravel_dir.join("artisan").is_file() {
        return Err(format!(
            "Folder aplikasi Laravel tidak ditemukan di {}.",
            state.laravel_dir.display()
        ));
    }

    matikan_proses_yatim(&state);

    let port = pilih_port(&state);
    let env = siapkan_environment(&state, port)?;

    let database = state.data_dir.join("database").join("database.sqlite");
    if !database.is_file() {
        fs::write(&database, []).map_err(|e| {
            format!("Berkas database tidak dapat dibuat di folder data: {e}")
        })?;
    }

    if perlu_migrasi(&state) {
        jalankan_migrasi(&state, &env)?;
    }

    bersihkan_aset_lama(&state);

    {
        let mut status = state.status.lock().unwrap();
        status.port = port;
        status.alamat = format!("http://127.0.0.1:{port}");
        status.siap = false;
        status.pesan = "Menjalankan server PHP...".into();
    }

    let php_ini = state.php_dir.join("php.ini");
    if !php_ini.is_file() {
        return Err(format!(
            "Berkas php.ini tidak ditemukan di {}. Pemasangan aplikasi tidak lengkap.",
            php_ini.display()
        ));
    }

    let ext = state.php_dir.join("ext");
    let publik = state.laravel_dir.join("public");
    let router = state
        .laravel_dir
        .join("vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php");

    if !router.is_file() {
        return Err("Berkas router Laravel tidak ditemukan. Pemasangan aplikasi tidak lengkap.".into());
    }

    let log_php = state.data_dir.join("logs").join("php-error.log");
    let mut env_server = env.clone();
    let path_lama = std::env::var("PATH").unwrap_or_default();
    env_server.insert(
        "PATH".into(),
        format!("{};{}", state.php_dir.display(), path_lama),
    );

    let perintah = app
        .shell()
        .sidecar("php")
        .map_err(|e| format!("PHP portable tidak dapat dijalankan: {e}"))?;

    let perintah = perintah
        .arg("-c")
        .arg(jalur(&php_ini))
        .arg("-d")
        .arg(format!("extension_dir={}", jalur(&ext)))
        .arg("-d")
        .arg(format!("error_log={}", jalur(&log_php)))
        .arg("-S")
        .arg(format!("0.0.0.0:{port}"))
        .arg(jalur(&router))
        .current_dir(PathBuf::from(jalur(&publik)))
        .envs(env_server);

    let (mut rx, child) = perintah
        .spawn()
        .map_err(|e| format!("Server PHP gagal dijalankan: {e}"))?;

    let pid = child.pid();
    let _ = fs::write(state.data_dir.join("php.pid"), pid.to_string());

    *state.child.lock().unwrap() = Some(child);

    // Simpan port yang dipakai agar ditampilkan di halaman Pengaturan.
    let server_json = serde_json::json!({
        "port": port,
        "alamat": format!("http://127.0.0.1:{port}"),
        "diperbarui": waktu_sekarang(),
    });
    let _ = fs::write(
        state.data_dir.join("server.json"),
        serde_json::to_string_pretty(&server_json).unwrap_or_default(),
    );

    // Tulis keluaran PHP ke log agar galat mudah dilacak.
    let log_file = state.data_dir.join("logs").join("server.log");
    tauri::async_runtime::spawn(async move {
        while let Some(peristiwa) = rx.recv().await {
            let teks = match peristiwa {
                CommandEvent::Stdout(baris) => format!("[php] {}", String::from_utf8_lossy(&baris)),
                CommandEvent::Stderr(baris) => format!("[php:err] {}", String::from_utf8_lossy(&baris)),
                CommandEvent::Error(galat) => format!("[php:gagal] {galat}"),
                CommandEvent::Terminated(selesai) => format!("[php:berhenti] {selesai:?}"),
                _ => continue,
            };
            tulis_baris(&log_file, &teks);
        }
    });

    catat_log(
        &state.data_dir,
        &format!("SIDECAR_DIHIDUPKAN_MS={}", dimulai.elapsed().as_millis()),
    );

    // Perbarui status setelah server benar-benar menjawab /api/ping.
    let handle = app.clone();
    let log_dir = state.data_dir.clone();
    std::thread::spawn(move || {
        let mulai = Instant::now();
        let mut siap = false;

        while mulai.elapsed() < Duration::from_secs(30) {
            if ping(port) {
                siap = true;
                break;
            }
            std::thread::sleep(Duration::from_millis(200));
        }

        tulis_baris(
            &log_dir.join("logs").join("server.log"),
            &format!("SERVER_SIAP_MS={}", mulai.elapsed().as_millis()),
        );

        if let Some(state) = handle.try_state::<AppState>() {
            let mut status = state.status.lock().unwrap();
            if siap {
                status.siap = true;
                status.pesan = format!("Server siap di http://127.0.0.1:{port}");
            } else {
                status.siap = false;
                status.pesan = format!(
                    "Server PHP belum menjawab di port {port}. Lihat log di {}.",
                    state.data_dir.join("logs").display()
                );
            }
        }
    });

    Ok(())
}

/// Pilih port 8000; bila terpakai cari port cadangan 8001-8020.
fn pilih_port(state: &AppState) -> u16 {
    let tersimpan = fs::read_to_string(state.data_dir.join("server.json"))
        .ok()
        .and_then(|isi| serde_json::from_str::<serde_json::Value>(&isi).ok())
        .and_then(|json| json.get("port").and_then(|p| p.as_u64()))
        .map(|p| p as u16);

    let mut kandidat = Vec::new();
    if let Some(p) = tersimpan {
        if p > 0 {
            kandidat.push(p);
        }
    }
    kandidat.push(8000);
    kandidat.extend(8001..=8020);

    for port in kandidat {
        if port_tersedia(port) {
            return port;
        }
    }

    8000
}

/// Cek apakah port benar-benar bebas untuk server PHP baru.
///
/// Windows mengizinkan bind `0.0.0.0` walaupun `127.0.0.1` pada port yang
/// sama sudah dipakai program lain, jadi selain mencoba bind kita juga
/// memastikan tidak ada layanan yang menjawab di port tersebut.
fn port_tersedia(port: u16) -> bool {
    let alamat = match format!("127.0.0.1:{port}").parse() {
        Ok(alamat) => alamat,
        Err(_) => return false,
    };

    if TcpStream::connect_timeout(&alamat, Duration::from_millis(250)).is_ok() {
        return false;
    }

    TcpListener::bind(("0.0.0.0", port)).is_ok() && TcpListener::bind(("127.0.0.1", port)).is_ok()
}

/// Buat/perbarui .env di folder AppData dan kembalikan variabel lingkungannya.
fn siapkan_environment(state: &AppState, port: u16) -> Result<HashMap<String, String>, String> {
    let env_path = state.data_dir.join(".env");
    let db_path = state.data_dir.join("database").join("database.sqlite");
    let storage = state.data_dir.join("storage");

    let mut key = String::new();
    if env_path.is_file() {
        if let Ok(isi) = fs::read_to_string(&env_path) {
            for baris in isi.lines() {
                if let Some(nilai) = baris.strip_prefix("APP_KEY=") {
                    key = nilai.trim().trim_matches('"').to_string();
                }
            }
        }
    }

    if key.is_empty() {
        let mut acak = [0u8; 32];
        rand::Rng::fill(&mut rand::thread_rng(), &mut acak);
        key = format!(
            "base64:{}",
            base64::engine::general_purpose::STANDARD.encode(acak)
        );
    }

    let isi = format!(
        "APP_NAME=\"SPPD Sekolah\"\n\
         APP_ENV=production\n\
         APP_DEBUG=false\n\
         APP_KEY={key}\n\
         APP_URL=http://127.0.0.1:{port}\n\
         APP_LOCALE=id\n\
         APP_FALLBACK_LOCALE=id\n\
         APP_FAKER_LOCALE=id_ID\n\
         BCRYPT_ROUNDS=12\n\
         LOG_CHANNEL=single\n\
         LOG_LEVEL=warning\n\
         DB_CONNECTION=sqlite\n\
         DB_DATABASE=\"{}\"\n\
         LARAVEL_STORAGE_PATH=\"{}\"\n\
         SESSION_DRIVER=file\n\
         SESSION_LIFETIME=120\n\
         CACHE_STORE=file\n\
         QUEUE_CONNECTION=sync\n\
         FILESYSTEM_DISK=local\n\
         MAIL_MAILER=log\n",
        jalur(&db_path),
        jalur(&storage),
    );

    fs::write(&env_path, isi)
        .map_err(|e| format!("Berkas .env tidak dapat ditulis di folder data: {e}"))?;

    let mut env = HashMap::new();
    env.insert("APP_ENV".into(), "production".into());
    env.insert("APP_DEBUG".into(), "false".into());
    env.insert("APP_KEY".into(), key);
    env.insert("APP_URL".into(), format!("http://127.0.0.1:{port}"));
    env.insert("APP_LOCALE".into(), "id".into());
    env.insert("APP_FALLBACK_LOCALE".into(), "id".into());
    env.insert("DB_CONNECTION".into(), "sqlite".into());
    env.insert("DB_DATABASE".into(), jalur(&db_path));
    env.insert("LARAVEL_STORAGE_PATH".into(), jalur(&storage));
    env.insert("SESSION_DRIVER".into(), "file".into());
    env.insert("CACHE_STORE".into(), "file".into());
    env.insert("QUEUE_CONNECTION".into(), "sync".into());
    env.insert("FILESYSTEM_DISK".into(), "local".into());
    env.insert("LOG_CHANNEL".into(), "single".into());
    env.insert("LOG_LEVEL".into(), "warning".into());
    env.insert("LOG_DEPRECATIONS_CHANNEL".into(), "null".into());

    Ok(env)
}

/// Jalankan migrasi hanya bila berkas migrasi terakhir berubah atau DB baru.
fn perlu_migrasi(state: &AppState) -> bool {
    let penanda = state.data_dir.join(".skema");
    let terakhir = migrasi_terakhir(&state.laravel_dir);
    let tersimpan = fs::read_to_string(&penanda).ok();

    state.data_dir.join("database/database.sqlite").metadata().map(|m| m.len()).unwrap_or(0) == 0
        || tersimpan.as_deref() != Some(terakhir.as_str())
}

fn jalankan_migrasi(state: &AppState, env: &HashMap<String, String>) -> Result<(), String> {
    let penanda = state.data_dir.join(".skema");
    let terakhir = migrasi_terakhir(&state.laravel_dir);

    let php_ini = state.php_dir.join("php.ini");
    let ext = state.php_dir.join("ext");

    catat_log(
        &state.data_dir,
        &format!(
            "MIGRASI memakai php={} ini={} ext={} laravel={}",
            state.php_exe.display(),
            php_ini.display(),
            ext.display(),
            state.laravel_dir.display()
        ),
    );

    let mut perintah = StdCommand::new(jalur(&state.php_exe));
    let keluaran = tanpa_jendela(&mut perintah)
        .arg("-c")
        .arg(jalur(&php_ini))
        .arg("-d")
        .arg(format!("extension_dir={}", jalur(&ext)))
        .arg("artisan")
        .arg("migrate")
        .arg("--force")
        .arg("--no-interaction")
        .current_dir(PathBuf::from(jalur(&state.laravel_dir)))
        .envs(env)
        .output()
        .map_err(|e| format!("Perintah migrasi tidak dapat dijalankan: {e}"))?;

    let stdout = String::from_utf8_lossy(&keluaran.stdout);
    let stderr = String::from_utf8_lossy(&keluaran.stderr);

    catat_log(
        &state.data_dir,
        &format!("MIGRASI\n{stdout}\n{stderr}"),
    );

    if !keluaran.status.success() {
        return Err(format!(
            "Migrasi database gagal. Berkas database mungkin terkunci atau rusak, atau disk penuh. \
             Periksa log di {}. {}",
            state.data_dir.join("logs/server.log").display(),
            stderr.lines().last().unwrap_or("")
        ));
    }

    fs::write(penanda, terakhir)
        .map_err(|e| format!("Penanda migrasi tidak dapat ditulis: {e}"))?;

    Ok(())
}

fn migrasi_terakhir(laravel: &Path) -> String {
    let mut berkas: Vec<String> = fs::read_dir(laravel.join("database/migrations"))
        .map(|daftar| {
            daftar
                .flatten()
                .filter_map(|item| {
                    let nama = item.file_name().to_string_lossy().to_string();
                    nama.strip_suffix(".php").map(str::to_string)
                })
                .collect()
        })
        .unwrap_or_default();

    berkas.sort();
    berkas.pop().unwrap_or_else(|| "0".into())
}

/// Hentikan proses PHP milik aplikasi ini, termasuk sisa proses yatim.
fn matikan_server(app: &tauri::AppHandle) {
    let _ = matikan_server_inner(app, false);
}

/// `tunggu = true` dipakai sebelum pemasang menyalin berkas: `taskkill` dijalankan
/// lewat `status()` agar proses benar-benar mati sebelum NSIS menyalin DLL.
/// Tutup jendela memakai `spawn()` supaya aplikasi tidak menunggu.
fn matikan_server_inner(app: &tauri::AppHandle, tunggu: bool) -> Option<u32> {
    let dimulai = Instant::now();
    let mut pid_terkunci = None;

    if let Some(state) = app.try_state::<AppState>() {
        if let Some(child) = state.child.lock().unwrap().take() {
            let pid = child.pid();
            pid_terkunci = Some(pid);
            let _ = child.kill();
            hentikan_pid(pid, tunggu);
        } else if let Ok(pid) = fs::read_to_string(state.data_dir.join("php.pid")) {
            // Sidecar yatim dari sesi sebelumnya juga bisa mengunci DLL.
            if let Ok(pid) = pid.trim().parse::<u32>() {
                pid_terkunci = Some(pid);
                hentikan_pid(pid, tunggu);
            }
        }

        let _ = fs::remove_file(state.data_dir.join("php.pid"));
        catat_log(
            &state.data_dir,
            &format!("SERVER_DIMATIKAN_MS={}", dimulai.elapsed().as_millis()),
        );
    }

    pid_terkunci
}

/// Pengaman tambahan bila `child.kill()` belum sempat menghentikan PHP.
fn hentikan_pid(pid: u32, tunggu: bool) {
    let siapkan = |perintah: &mut StdCommand| {
        #[cfg(windows)]
        tanpa_jendela(perintah);
        perintah.args(["/PID", &pid.to_string(), "/T", "/F"]);
    };

    if tunggu {
        let mut perintah = StdCommand::new("taskkill");
        siapkan(&mut perintah);
        let _ = perintah.status();
    } else {
        let mut perintah = StdCommand::new("taskkill");
        siapkan(&mut perintah);
        let _ = perintah.spawn();
    }
}

/// Hentikan sidecar PHP sebelum pemasang menyalin berkas.
///
/// Saat instalasi dimulai, plugin updater menutup aplikasi secara paksa sehingga
/// `RunEvent::Exit` tidak sempat berjalan. PHP yang masih hidup mengunci DLL di
/// folder `php` dan NSIS lalu gagal dengan "Tidak bisa menulis pada berkas".
/// Frontend memanggil perintah ini sesudah unduhan selesai, tepat sebelum
/// `Update::install()`.
#[tauri::command]
fn hentikan_sidecar(app: tauri::AppHandle) -> Result<(), String> {
    let dimulai = Instant::now();
    let _ = matikan_server_inner(&app, true);
    // Beri Windows waktu melepas handle DLL sebelum installer menimpa berkas.
    std::thread::sleep(Duration::from_millis(300));
    if let Some(state) = app.try_state::<AppState>() {
        catat_log(
            &state.data_dir,
            &format!("SIDECAR_DIHENTIKAN_MS={}", dimulai.elapsed().as_millis()),
        );
    }
    Ok(())
}

/// Matikan sisa proses PHP yang masih tercatat dari sesi sebelumnya.
///
/// Pemindaian WMI melalui PowerShell sengaja tidak dipakai lagi: kueri
/// `Get-CimInstance Win32_Process` bisa menunda pembukaan aplikasi beberapa
/// detik. Penutupan normal sudah menghapus `php.pid`, sehingga kondisi normal
/// tidak memanggil perintah apa pun. Bila aplikasi sebelumnya crash, PID yang
/// tersimpan tetap dibersihkan lewat `taskkill`.
fn matikan_proses_yatim(state: &AppState) {
    if let Ok(pid) = fs::read_to_string(state.data_dir.join("php.pid")) {
        if let Ok(pid) = pid.trim().parse::<u32>() {
            let mut perintah = StdCommand::new("taskkill");
            let _ = tanpa_jendela(&mut perintah)
                .args(["/PID", &pid.to_string(), "/T", "/F"])
                .spawn();
        }
        let _ = fs::remove_file(state.data_dir.join("php.pid"));
    }
}

/// Cek cepat endpoint /api/ping memakai socket TCP biasa.
fn ping(port: u16) -> bool {
    let alamat = format!("127.0.0.1:{port}");
    let Ok(mut aliran) = TcpStream::connect_timeout(
        &alamat.parse().unwrap_or_else(|_| "127.0.0.1:1".parse().unwrap()),
        Duration::from_millis(250),
    ) else {
        return false;
    };

    let _ = aliran.set_read_timeout(Some(Duration::from_millis(500)));
    let permintaan = format!("GET /api/ping HTTP/1.1\r\nHost: 127.0.0.1:{port}\r\nConnection: close\r\n\r\n");
    if aliran.write_all(permintaan.as_bytes()).is_err() {
        return false;
    }

    let mut balasan = String::new();
    let _ = aliran.read_to_string(&mut balasan);

    balasan.starts_with("HTTP/1.1 200") || balasan.starts_with("HTTP/1.0 200")
}


fn catat_log(data: &Path, teks: &str) {
    let log = data.join("logs").join("server.log");
    tulis_baris(&log, teks);
}

fn tulis_baris(log: &Path, teks: &str) {
    if let Some(folder) = log.parent() {
        let _ = fs::create_dir_all(folder);
    }
    if let Ok(mut berkas) = fs::OpenOptions::new().create(true).append(true).open(log) {
        let _ = writeln!(berkas, "{} {}", waktu_sekarang(), teks);
    }
}

fn waktu_sekarang() -> String {
    chrono::Local::now().format("%Y-%m-%d %H:%M:%S").to_string()
}

fn jalur(path: &Path) -> String {
    let teks = path.to_string_lossy().to_string();
    // Tauri di Windows mengembalikan jalur verbatim (\\?\...). PHP tidak
    // mengenali awalan itu untuk -c/extension_dir, jadi bersihkan dulu.
    let teks = if let Some(sisa) = teks.strip_prefix(r"\\?\UNC\") {
        format!(r"\\{}", sisa)
    } else if let Some(sisa) = teks.strip_prefix(r"\\?\") {
        sisa.to_string()
    } else {
        teks
    };

    teks.replace('\\', "/")
}
