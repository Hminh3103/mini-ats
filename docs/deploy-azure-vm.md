# Deploy Mini ATS lên Azure Virtual Machine

Hướng dẫn cho tài khoản **Azure for Students**. Toàn bộ ứng dụng chạy trên một VM Ubuntu:

```
Trình duyệt ──HTTP/HTTPS──> VM Ubuntu
                              ├─ Nginx  (root: /var/www/mini-ats/public)
                              ├─ PHP-FPM
                              ├─ MySQL  (chỉ nghe 127.0.0.1, không mở ra ngoài)
                              └─ /var/lib/mini-ats/{uploads,logs}  CV và log
```

File trong `deploy/vm/`:

| File | Vai trò |
|---|---|
| `setup.sh` | Cài Nginx, PHP, MySQL; tạo DB + user riêng; ghi `.env`; cấu hình Nginx; tuỳ chọn HTTPS |
| `update.sh` | Kéo code mới nhất về VM và reload PHP-FPM |
| `nginx.conf` | Document root `public/`, mọi URL đi qua `index.php` |
| `php.ini` | Nâng giới hạn upload (mặc định 2 MB < giới hạn CV 5 MB) |
| `mysql.cnf` | Giảm RAM của MySQL cho VM 1 GB, chỉ nghe localhost |

> Trước khi tạo: xem **Portal → Education → Free services** để biết size VM nào miễn phí, và đặt **Budget alert** trong *Cost Management*.

---

## Bước 0. Đưa code lên GitHub

VM sẽ `git clone` repo, nên code mới nhất (gồm thư mục `deploy/vm/`) phải được **commit và push** lên một branch trên GitHub.

Nếu repo **private**, khi clone trên VM dùng URL có Personal Access Token (chỉ quyền đọc repo):
`https://<token>@github.com/<user>/mini-ats.git` – `setup.sh` sẽ xóa token khỏi `.git/config` sau đó, nên mỗi lần `update.sh` cần repo public hoặc cấu hình deploy key. Đơn giản nhất cho đồ án: để repo **public** (không commit `.env`).

## Bước 1. Xác định region được phép

Tài khoản sinh viên chỉ được tạo tài nguyên ở vài region. Portal → **Policy → Assignments → Allowed resource deployment regions → View assignment → Parameters**. Chọn một region trong danh sách, ưu tiên gần Việt Nam (Southeast Asia, East Asia…).

## Bước 2. Tạo VM

Portal → **Virtual machines → Create → Azure virtual machine**:

**Basics**

| Mục | Giá trị |
|---|---|
| Resource group | `mini-ats-group` (dùng lại cũng được) |
| Virtual machine name | `mini-ats-vm` |
| Region | region ở bước 1 |
| Availability options | **No infrastructure redundancy required** |
| Security type | **Standard** |
| Image | **Ubuntu Server 24.04 LTS – x64 Gen2** |
| Size | **See all sizes** → nhóm *B-Series v2* → **Standard_B2ats_v2** (2 vCPU, 1 GB) hoặc **Standard_B1s**. Cột giá luôn hiện giá niêm yết; phần miễn phí (750 giờ/tháng) được trừ khi tính hoá đơn – đối chiếu ở *Education → Free services*. Không chọn size mặc định D2s_v3 (~96 USD/tháng) |
| Authentication type | **SSH public key** – để Azure tạo key mới, **tải file `.pem` về và giữ kỹ** |
| Username | `azureuser` |
| Public inbound ports | **Allow selected ports** → **HTTP (80), HTTPS (443), SSH (22)** |

**Disks:** OS disk type **Premium SSD**, OS disk size **64 GiB (P6)** – gói free tính theo loại P6 (tối đa 2 disk); chọn loại/size khác có thể bị tính tiền riêng.

**Networking:** giữ mặc định (tạo VNet, Public IP). Tick **Delete public IP and NIC when VM is deleted**.

**Management / Monitoring:** có thể tắt *Boot diagnostics* cho đỡ tốn storage. Bật **Auto-shutdown** nếu chỉ cần chạy lúc demo.

Bấm **Review + create → Create**, tải private key khi được hỏi.

### Đặt DNS name (để có tên miền miễn phí)

VM → **Overview → DNS name → Not configured** → đặt **DNS name label**, ví dụ `mini-ats-minh`, assignment **Static** → Save.
Bạn sẽ có tên dạng `mini-ats-minh.<region>.cloudapp.azure.com` (xem lại ở Overview), dùng được cho HTTPS.

## Bước 3. SSH vào VM

Trên Windows (PowerShell), với file key đã tải:

```powershell
ssh -i $HOME\Downloads\mini-ats-vm_key.pem azureuser@<Public IP hoặc DNS name>
```

Nếu báo *permissions are too open*, chạy rồi thử lại:

```powershell
icacls $HOME\Downloads\mini-ats-vm_key.pem /inheritance:r /grant:r "$($env:USERNAME):R"
```

## Bước 4. Cài đặt

Trên VM:

```bash
sudo git clone -b <branch> https://github.com/<user>/mini-ats.git /var/www/mini-ats
sudo SERVER_NAME=mini-ats-minh.<region>.cloudapp.azure.com EMAIL=<email-cua-ban> \
     bash /var/www/mini-ats/deploy/vm/setup.sh
```

- `EMAIL` + `SERVER_NAME` → script tự lấy chứng chỉ **HTTPS Let's Encrypt** và chuyển HTTP sang HTTPS. Bỏ `EMAIL` nếu chỉ cần HTTP.
- Thêm `SEED_DEMO=1` để nạp dữ liệu demo. Tài khoản demo dùng chung mật khẩu công khai `Password123` (kể cả Admin) – **đổi mật khẩu Admin ngay** sau khi nạp.
- Script có thể chạy lại an toàn: không tạo lại database đã có, giữ nguyên mật khẩu DB trong `.env`.

Mật khẩu DB được sinh ngẫu nhiên và chỉ lưu trong `/var/www/mini-ats/.env` trên VM.

## Bước 5. Kiểm tra

1. Mở `https://mini-ats-minh.<region>.cloudapp.azure.com` – trang việc làm hiển thị.
2. Mở `/login`, đăng ký ứng viên, upload CV ≤ 5 MB, đăng xuất/đăng nhập lại.
3. Log khi có lỗi:
   ```bash
   sudo tail -n 50 /var/log/nginx/error.log
   sudo journalctl -u php*-fpm -n 50
   ```
4. Email (quên mật khẩu): VM không gửi thư được, nội dung thư nằm ở `/var/lib/mini-ats/logs/mail.log`.

## Cập nhật code về sau

Push code lên branch đó, rồi trên VM:

```bash
sudo bash /var/www/mini-ats/deploy/vm/update.sh
```

Khi có migration mới trong `database/migrations/`, chạy thủ công: `sudo mysql mini_ats < /var/www/mini-ats/database/migrations/<file>.sql` (sao lưu trước: `sudo mysqldump mini_ats > backup.sql`).

## Lỗi thường gặp

| Triệu chứng | Cách xử lý |
|---|---|
| Tạo VM báo `RequestDisallowedByAzure` | Region không được phép – xem bước 1. |
| Không mở được web, SSH vẫn vào được | VM → **Networking** kiểm tra rule cho cổng 80/443. |
| `setup.sh: $'\r': command not found` | File bị đổi sang CRLF trước khi commit; `deploy/vm/.gitattributes` giữ LF – commit lại rồi `git pull`. |
| Certbot lỗi | DNS name chưa đặt/sai, hoặc cổng 80 chưa mở. Sửa xong chạy lại `setup.sh` với `EMAIL`. |
| Trang 500 | Xem `/var/log/nginx/error.log`; tạm đặt `APP_DEBUG=true` trong `.env` để xem chi tiết rồi tắt lại. |
| MySQL tự tắt, web báo lỗi DB | Thiếu RAM; script đã tạo swap 2 GB. Kiểm tra `free -h`, `sudo systemctl status mysql`. |

## Chi phí

- Dùng size và disk thuộc **free services** thì không trừ credit trong 12 tháng (trong giới hạn 750 giờ/tháng – đủ chạy 1 VM cả tháng).
- **Public IP** và băng thông có thể bị tính phí nhỏ vào credit.
- Tắt VM bằng nút **Stop** trên Portal (trạng thái *Stopped (deallocated)*) mới ngừng tính giờ; `shutdown` trong SSH thì không.
- Không dùng nữa: xóa cả Resource Group.
