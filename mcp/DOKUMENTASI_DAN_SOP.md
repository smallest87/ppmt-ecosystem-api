Berikut dokumentasi lengkap sistem ekstraksi konteks YAML, generator IR & diagram Mermaid, aplikasi *preview* FastAPI, diagram global, serta SOP operasionalnya yang siap disimpan ke file Markdown (misalnya `D:\proyek_laravel\ppmt-ecosystem-api\mcp\DOKUMENTASI_DAN_SOP.md`).

---

```markdown
# Dokumentasi Sistem & SOP Operasional — Laravel Context, IR, Mermaid Preview & Global Diagram

Dokumen ini merangkum arsitektur, struktur direktori, modul inti, aplikasi *preview* vektor berbasis FastAPI, pembangkit diagram global, serta Standar Operasional Prosedur (SOP) untuk menjalankan dan memperbarui seluruh artefak di lingkungan `mcp/`.

---

## 1. Gambaran Arsitektur Sistem

Sistem ini dirancang untuk mengekstrak informasi arsitektural dari proyek Laravel secara otomatis menjadi dua jalur utama yang saling terhubung:

1. **Jalur Konteks AI (`context_tools/` → `output/context/`)**
   Menghasilkan berkas `*_context.yaml` yang ringkas dan padat informasi (seperti *method*, *guards*, *models*, relasi, *casts*, *fillable*, *abilities*, *middleware*, *resource fields*, dan operasi *schema migration*) agar mudah dibaca AI/LLM maupun *agent* MCP tanpa memboroskan *token*.
2. **Jalur Diagram & Visualisasi (`diagram_tools/` → `output/diagrams/`)**
   Mengubah hasil ekstraksi menjadi **Intermediate Representation (IR)** (`*_diagram_ir.yaml`), lalu merendernya melalui `mermaid_renderer.py` menjadi berkas diagram Mermaid (`.mmd`) seperti `flowchart`, `sequence`, `mindmap`, dan `erd`.
3. **Jalur Preview Vektor (`preview_app/`)**
   Menjalankan server **FastAPI** yang memindai seluruh berkas `.mmd` di `output/diagrams/`, mengelompokkannya berdasarkan **folder → artefak/file → jenis diagram** (`erd`, `flowchart`, `sequence`, `mindmap`, dsb.), dan merendernya sebagai **vektor SVG** menggunakan **Mermaid 12.4.0** dengan fitur *zoom* ber-pivot titik kursor mouse, *pan/drag*, *fit*, dan *reset*.

---

## 2. Struktur Direktori (`mcp/`)

```text
mcp/
├── .venv/                          # Virtual environment Python
├── shared/                         # Helper bersama (AST/brace parser, YAML I/O, batch runner)
│   ├── php_ast.py
│   ├── yaml_io.py
│   └── batch_runner.py
├── context_tools/                  # Ekstraktor konteks YAML per domain Laravel
│   ├── route_context.py            # (opsional jika sudah dipindahkan ke pola seragam)
│   ├── controller_context.py
│   ├── model_context.py
│   ├── policy_context.py
│   ├── middleware_context.py
│   ├── resource_context.py
│   └── migration_context.py
├── diagram_tools/                  # Generator IR YAML & renderer Mermaid terpadu
│   ├── route_ir.py                 # (opsional jika sudah dipindahkan ke pola seragam)
│   ├── controller_ir.py
│   ├── model_ir.py
│   ├── policy_ir.py
│   ├── middleware_ir.py
│   ├── resource_ir.py
│   ├── migration_ir.py
│   └── mermaid_renderer.py
├── preview_app/                    # Aplikasi web FastAPI untuk preview diagram (.mmd)
│   ├── app.py
│   └── web/
│       └── index.html
├── output/                         # Seluruh hasil generasi (tidak dicampur dengan kode skrip)
│   ├── context/
│   │   ├── routes/
│   │   ├── controllers/
│   │   ├── models/
│   │   ├── policies/
│   │   ├── middlewares/
│   │   ├── resources/
│   │   └── migrations/
│   └── diagrams/
│       ├── routes/
│       ├── controllers/
│       ├── models/
│       ├── policies/
│       ├── middlewares/
│       ├── resources/
│       ├── migrations/
│       └── global/
├── sandbox/                        # Area uji coba skrip/fitur baru sebelum dipromosikan
└── refresh_all.ps1                 # Skrip pembaharu massal (opsional / disarankan)

```

---

## 3. Rincian Modul & Komponen

### A. `shared/`

* **`php_ast.py`**: Menangani pencarian kurung kurawal seimbang (`find_matching_brace`), akhir pernyataan (`find_statement_end`), konversi `snake_case`, ekstraksi *body class*, serta penentuan `MCP_ROOT` dan `PROJECT_ROOT`.
* **`yaml_io.py`**: Menyediakan `CompactDumper` untuk YAML konteks yang ringkas (`dump_compact_yaml`), *dumper* YAML terstruktur untuk IR (`dump_ir_yaml`), serta pembaca file YAML (`load_yaml_file`).
* **`batch_runner.py`**: Menjalankan pemrosesan satu berkas `.php` maupun pemindaian rekursif seluruh direktori (`process_php_target`).

### B. `context_tools/` & `diagram_tools/`

* **Controllers**: `controller_context.py` & `controller_ir.py` → `flowchart`, `sequence`, `mindmap`.
* **Models**: `model_context.py` & `model_ir.py` → `erd`, `flowchart`, `mindmap`.
* **Policies**: `policy_context.py` & `policy_ir.py` → `flowchart`, `sequence`, `mindmap`.
* **Middlewares**: `middleware_context.py` & `middleware_ir.py` → `flowchart`, `sequence`, `mindmap`.
* **Resources**: `resource_context.py` & `resource_ir.py` → `flowchart`, `erd`, `mindmap`.
* **Migrations**: `migration_context.py` & `migration_ir.py` → `erd`, `flowchart`, `mindmap` (menangkap `Schema::create/table/dropIfExists/drop/rename`, kolom & tipe, indeks, serta *foreign key* beserta `references`, `on`, `constrained`, `onDelete`, `onUpdate`).
* **`mermaid_renderer.py`**: *Renderer* terpadu yang membaca berkas `*_diagram_ir.yaml` lintas domain dan menghasilkan berkas `.mmd` sesuai `kind` IR.

### C. `preview_app/`

* **`app.py`**: Server FastAPI dengan endpoint:
* `GET /` — menyajikan `web/index.html`.
* `GET /api/diagrams?domain=...&q=...` — mengembalikan daftar berkas `.mmd` di bawah `output/diagrams/`.
* `GET /api/diagram?path=...` — mengembalikan isi `.mmd` dengan validasi *path* agar aman dari *directory traversal*.


* **`web/index.html`**: Antarmuka web berbasis **Mermaid 12.4.0** (`https://cdnjs.cloudflare.com/ajax/libs/mermaid/12.4.0/mermaid.min.js`) dengan:
* Pengelompokan **Folder → Artefak/File → Tombol Jenis Diagram** (`erd`, `flowchart`, `sequence`, `mindmap`, dsb.).
* Filter domain, pencarian teks, serta tombol *Buka semua* / *Tutup semua*.
* Render vektor SVG (`htmlLabels: false` pada *flowchart* + penyesuaian dimensi SVG berbasis `viewBox`) sehingga tetap tajam saat di-*zoom*.
* *Zoom in / zoom out* menggunakan **pivot titik kursor mouse**, *drag* untuk menggeser kanvas, tombol `Fit`, dan tombol `Reset`.



---

## 4. SOP — Standar Operasional Prosedur

### SOP-01: Persiapan Lingkungan Kerja

1. Buka PowerShell dan arahkan ke folder `mcp`:
```powershell
cd D:\proyek_laravel\ppmt-ecosystem-api\mcp

```


2. Aktifkan *virtual environment*:
```powershell
.\.venv\Scripts\Activate.ps1

```


3. Pastikan dependensi utama (`pyyaml`, `fastapi`, `uvicorn`) tersedia di `.venv`:
```powershell
pip install pyyaml fastapi uvicorn

```



---

### SOP-02: Memperbarui Seluruh Context YAML, IR YAML, dan Diagram Mermaid

Gunakan SOP ini setiap kali ada perubahan pada *controller*, *model*, *policy*, *middleware*, *resource*, atau *migration* di proyek Laravel.

1. Jalankan ekstraksi **Context YAML**:
```powershell
python context_tools\controller_context.py
python context_tools\model_context.py
python context_tools\policy_context.py
python context_tools\middleware_context.py
python context_tools\resource_context.py
python context_tools\migration_context.py

```


2. Jalankan pembuatan **Diagram IR YAML**:
```powershell
python diagram_tools\controller_ir.py
python diagram_tools\model_ir.py
python diagram_tools\policy_ir.py
python diagram_tools\middleware_ir.py
python diagram_tools\resource_ir.py
python diagram_tools\migration_ir.py

```


3. Render ulang seluruh diagram **Mermaid (`.mmd`)**:
```powershell
python diagram_tools\mermaid_renderer.py

```


4. *(Opsional)* Jika menggunakan skrip `refresh_all.ps1`, cukup jalankan:
```powershell
.\refresh_all.ps1

```



---

### SOP-03: Memproses Satu File Tertentu Saja (Mode Cepat)

Gunakan SOP ini bila hanya ingin menguji atau memperbarui satu file tanpa memproses seluruh folder:

```powershell
# Contoh pada satu file controller
python context_tools\controller_context.py ..\app\Http\Controllers\Api\V1\GovernanceController.php
python diagram_tools\controller_ir.py ..\app\Http\Controllers\Api\V1\GovernanceController.php
python diagram_tools\mermaid_renderer.py output\diagrams\controllers\Api\V1\governance_controller_diagram_ir.yaml

```

---

### SOP-04: Menjalankan Aplikasi Preview FastAPI di Browser

1. Dari folder `D:\proyek_laravel\ppmt-ecosystem-api\mcp` (dengan `.venv` aktif), jalankan *server* FastAPI:
```powershell
uvicorn preview_app.app:app --reload --port 8001

```


2. Buka browser ke alamat:
```text
[http://127.0.0.1:8001](http://127.0.0.1:8001)

```


3. Cara penggunaan di browser:
* Pilih **Domain** (opsional) atau ketik kata kunci di kotak pencarian.
* Klik header folder untuk membuka/menutup daftar artefak.
* Klik tombol jenis diagram (`erd`, `flowchart`, `sequence`, `mindmap`, dsb.) pada artefak yang diinginkan.
* Gunakan **scroll roda mouse** di atas kanvas untuk *zoom in / zoom out* dengan titik pusat di posisi kursor.
* Gunakan **klik kiri + tahan lalu geser (drag)** untuk menggeser posisi diagram.
* Gunakan tombol `-`, `+`, `Fit`, atau `Reset` di *topbar* sesuai kebutuhan.


4. Untuk menghentikan *server*, tekan `Ctrl + C` di terminal PowerShell.

---

### SOP-05: Membuat & Memperbarui Diagram Global (`sandbox` → `output/diagrams/global`)

1. Jalankan pembangun diagram global dari `sandbox`:
```powershell
python sandbox\global_diagram_builder.py

```


2. Berkas hasil akan tersimpan di `output\diagrams\global\`:
* `system_global_flowchart.mmd`
* `system_global_erd.mmd`
* `system_global_mindmap.mmd`


3. Buka `http://127.0.0.1:8001` dan pilih folder `global` untuk memeriksa hasil secara visual.

---

### SOP-06: Eksperimen Fitur / Parser Baru di `sandbox/`

1. Setiap kali menguji *parser* baru (misalnya tipe migrasi baru, *form request*, atau tata letak diagram baru), buat skrip uji terlebih dahulu di `sandbox\`.
2. Verifikasi hasil keluaran dan tampilan di browser.
3. Setelah stabil dan teruji, pindahkan logika inti ke `shared/`, `context_tools/`, atau `diagram_tools/`, arahkan *output* ke `output\context\<domain>\` dan `output\diagrams\<domain>\`, lalu hapus berkas percobaan yang sudah tidak dipakai di `sandbox\`.

---

### SOP-07: Audit Kebersihan Output & Troubleshooting Umum

1. **Cek apakah ada file `.yaml` atau `.mmd` yang terselip di luar `output/`:**
```powershell
Get-ChildItem -Recurse -Include "*.yaml","*.mmd" | Where-Object { $_.FullName -notmatch "\\output\\" }

```


2. **Halaman `http://127.0.0.1:8001` menampilkan `{"detail":"Not Found"}`:**
* Pastikan `preview_app\app.py` memuat *route* `@app.get("/")`, `@app.get("/api/diagrams")`, dan `@app.get("/api/diagram")`.
* Pastikan tidak ada proses `uvicorn` lama yang masih menahan port `8001`.


3. **SyntaxError saat menjalankan skrip Python:**
* Hindari karakter escape tanda kutip ganda (`\"`) di dalam *f-string* pada versi Python yang tidak mendukungnya; simpan string ke variabel terlebih dahulu sebelum diteruskan ke fungsi.



```

---

### Cara Menyimpan Menjadi File `.md`
Jalankan perintah berikut di PowerShell (di dalam `D:\proyek_laravel\ppmt-ecosystem-api\mcp`) jika kamu ingin langsung menyimpannya ke berkas fisik `DOKUMENTASI_DAN_SOP.md`:

```powershell
# Tempelkan isi markdown di atas ke DOKUMENTASI_DAN_SOP.md menggunakan editor favoritmu, atau buka:
code DOKUMENTASI_DAN_SOP.md

```

Apakah ada bagian SOP atau rincian modul tertentu yang ingin kamu tambahkan—misalnya bagian konfigurasi MCP `server.py` saat sudah disusun?