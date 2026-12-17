# Mini ATS -- Tổng hợp yêu cầu và nghiệp vụ hệ thống

> Tài liệu tổng hợp các yêu cầu đã thống nhất trong quá trình phân tích
> Mini ATS. Dùng làm tài liệu tham chiếu khi thiết kế Use Case, DFD,
> ERD, Database, phân công công việc và triển khai PHP thuần.

## 1. Tổng quan dự án

-   **Tên hệ thống:** Mini ATS (Applicant Tracking System).
-   **Mục tiêu:** Xây dựng hệ thống quản lý tuyển dụng trực tuyến, hỗ
    trợ doanh nghiệp quản lý tin tuyển dụng, hồ sơ ứng viên và quy trình
    tuyển dụng; hỗ trợ ứng viên tìm việc, ứng tuyển và theo dõi hồ sơ.
-   **Đối tượng sử dụng:** Ứng viên, tài khoản công ty, HR và Admin.
-   **Phạm vi:** Ứng dụng web, truy cập bằng trình duyệt.
-   **Công nghệ đã lựa chọn:**
    -   Backend: PHP thuần (Native PHP).
    -   Kiến trúc: MVC kết hợp Service Layer.
    -   Truy cập dữ liệu: PDO và Prepared Statements.
    -   Frontend: HTML, CSS, JavaScript, Tailwind CSS.
    -   Cơ sở dữ liệu: MySQL.
    -   Hạ tầng CSDL dự kiến: Aiven Cloud.
-   **Nguyên tắc:** Ưu tiên nghiệp vụ ATS cốt lõi, thiết kế vừa sức với
    phạm vi môn học; không phụ thuộc vào framework PHP lớn.

## 2. Các tác nhân và vai trò

### 2.1. Ứng viên (Candidate)

-   Đăng ký, đăng nhập và quản lý tài khoản.
-   Quản lý thông tin cá nhân và CV.
-   Tìm kiếm, lọc và xem tin tuyển dụng.
-   Lưu tin tuyển dụng yêu thích.
-   Nộp hồ sơ ứng tuyển và theo dõi trạng thái.
-   Rút hồ sơ khi còn đủ điều kiện.
-   Xem thông báo và lịch phỏng vấn.
-   Yêu cầu đặt lại mật khẩu khi quên mật khẩu.

### 2.2. Tài khoản công ty (Company Account)

Mỗi công ty đăng ký một tài khoản quản lý công ty. Tài khoản này đại
diện cho công ty trên hệ thống, không phải tài khoản HR thông thường.

-   Đăng ký tài khoản công ty.
-   Quản lý/cập nhật hồ sơ công ty: tên, logo, địa chỉ, lĩnh vực, thông
    tin giới thiệu và các thông tin liên quan.
-   Tạo tài khoản HR trực thuộc công ty.
-   Quản lý các tài khoản HR của công ty, bao gồm xem danh sách và
    khóa/mở khóa khi cần.
-   Có thể được cấp quyền tham gia các hoạt động tuyển dụng theo phạm vi
    được quy định.

### 2.3. Nhân sự tuyển dụng (HR)

-   Đăng nhập bằng tài khoản do tài khoản công ty tạo.
-   Quản lý tin tuyển dụng thuộc công ty mình.
-   Xem hồ sơ ứng tuyển vào các tin tuyển dụng thuộc công ty mình.
-   Xét duyệt và cập nhật trạng thái hồ sơ.
-   Tạo, cập nhật hoặc hủy lịch phỏng vấn.
-   Ghi nhận kết quả/nhận xét tuyển dụng nếu phạm vi triển khai có chức
    năng đánh giá.
-   Xem thông báo và thống kê phục vụ tuyển dụng.

### 2.4. Quản trị viên (Admin)

-   Quản lý tài khoản và phân quyền toàn hệ thống.
-   Giám sát người dùng, công ty và hoạt động tuyển dụng.
-   Có quyền quản trị hoặc xử lý các trường hợp cần can thiệp toàn hệ
    thống.
-   Các quyền cụ thể cần được quy định trong ma trận phân quyền, tránh
    mặc định Admin thực hiện mọi nghiệp vụ thay cho HR.

## 3. Mô hình tài khoản và phân quyền

### 3.1. Nguyên tắc thiết kế

-   Dùng một bảng tài khoản dùng chung, ví dụ `Users`, để lưu thông tin
    đăng nhập.
-   Phân biệt loại tài khoản bằng trường vai trò (`role`) hoặc cơ chế
    phân quyền tương đương.
-   Tài khoản công ty và tài khoản HR là hai loại tài khoản khác nhau.
-   Mỗi tài khoản HR thuộc về một công ty thông qua khóa ngoại
    `company_id`.
-   Một công ty có một tài khoản công ty quản lý và có thể có nhiều tài
    khoản HR.
-   Ứng viên là tài khoản độc lập, không thuộc công ty.
-   Không cho HR truy cập dữ liệu tuyển dụng của công ty khác.

### 3.2. Quan hệ khái quát

-   `Company` 1 -- N `HR User`.
-   `Company` 1 -- 1 `Company Account` theo mô hình hiện tại.
-   `User` có thể liên kết với hồ sơ chuyên biệt tương ứng, chẳng hạn hồ
    sơ ứng viên hoặc thông tin HR/công ty.
-   Tài khoản công ty quản lý hồ sơ công ty và các tài khoản HR trực
    thuộc.

### 3.3. Ma trận quyền sơ bộ

  -----------------------------------------------------------------------
  Nghiệp vụ        Candidate        Company             HR          Admin
                                    Account                
  ----------- -------------- -------------- -------------- --------------
  Quản lý hồ              Có   Có thông tin   Có thông tin       Quản trị
  sơ cá nhân                      tài khoản      tài khoản 

  Cập nhật hồ          Không             Có          Không  Có quyền quản
  sơ công ty                                                          trị

  Tạo/quản lý          Không             Có          Không  Có quyền quản
  tài khoản                                                           trị
  HR                                                       

  Đăng và              Không     Theo quyền Có, trong công  Quản trị/kiểm
  quản lý tin                      được cấp        ty mình          duyệt
  tuyển dụng                                               

  Ứng tuyển               Có          Không          Không          Không

  Xem hồ sơ   Hồ sơ của mình     Theo quyền Tin thuộc công     Theo quyền
  ứng tuyển                        được cấp        ty mình       quản trị

  Xét duyệt            Không     Theo quyền             Có     Theo quyền
  hồ sơ                            được cấp                      quản trị

  Quản lý       Xem lịch của     Theo quyền             Có     Theo quyền
  lịch phỏng            mình       được cấp                      quản trị
  vấn                                                      

  Quản trị             Không          Không          Không             Có
  toàn hệ                                                  
  thống                                                    
  -----------------------------------------------------------------------

> Cần chốt rõ tài khoản công ty có trực tiếp đăng tin/xét duyệt hay chỉ
> quản lý hồ sơ công ty và tài khoản HR. Có thể giới hạn nghiệp vụ tuyển
> dụng cho HR để phân định trách nhiệm rõ ràng.

## 4. Danh sách 15 nhóm chức năng

Bảy nhóm chức năng ban đầu và tám nhóm bổ sung được tổng hợp thành danh
sách sau.

  ------------------------------------------------------------------------
                           STT Nhóm chức năng        Nội dung chính
  ---------------------------- --------------------- ---------------------
                             1 Tài khoản và phân     Đăng ký, đăng nhập,
                               quyền                 đăng xuất, đổi mật
                                                     khẩu, phân quyền và
                                                     kiểm soát truy cập.

                             2 Quản lý tin tuyển     Tạo, xem, sửa,
                               dụng                  đóng/xóa tin; quản lý
                                                     thời hạn và trạng
                                                     thái tin.

                             3 Quản lý CV            Tải lên, xem, cập
                                                     nhật và xóa CV của
                                                     ứng viên.

                             4 Quản lý ứng tuyển     Nộp CV, xem lịch sử
                                                     ứng tuyển và theo dõi
                                                     trạng thái hồ sơ.

                             5 Xét duyệt hồ sơ       HR xem hồ sơ và cập
                                                     nhật trạng thái ứng
                                                     tuyển.

                             6 Tìm kiếm và lọc       Tìm việc theo tên
                                                     công việc, chức vụ,
                                                     lĩnh vực, địa điểm và
                                                     công ty.

                             7 Thống kê và báo cáo   Thống kê số ứng viên
                                                     theo vị trí, tin
                                                     tuyển dụng và tỷ lệ
                                                     ứng tuyển/lượt xem
                                                     nếu có dữ liệu lượt
                                                     xem.

                             8 Quản lý lịch phỏng    HR tạo, sửa, hủy
                               vấn                   lịch; ứng viên xem
                                                     lịch; HR cập nhật kết
                                                     quả.

                             9 Lưu tin tuyển dụng    Ứng viên lưu và bỏ
                               yêu thích             lưu tin tuyển dụng.

                            10 Rút hồ sơ ứng tuyển   Ứng viên rút hồ sơ
                                                     khi hồ sơ còn ở trạng
                                                     thái cho phép rút.

                            11 Thông báo hệ thống    Thông báo các sự kiện
                                                     như thay đổi trạng
                                                     thái hồ sơ và lịch
                                                     phỏng vấn.

                            12 Quên mật khẩu và khôi Gửi liên kết/mã xác
                               phục mật khẩu         thực đặt lại mật khẩu
                                                     và cho phép tạo mật
                                                     khẩu mới.

                            13 Ghi nhớ bộ lọc tìm    Ghi nhớ tiêu chí lọc
                               kiếm                  trong phiên làm việc
                                                     bằng PHP Session.

                            14 Flash Message         Hiển thị thông báo
                                                     tạm thời sau thao tác
                                                     và tự xóa sau khi
                                                     hiển thị.

                            15 Quản lý hồ sơ công ty Tài khoản công ty cập
                               và tài khoản HR       nhật thông tin công
                                                     ty và tạo/quản lý tài
                                                     khoản HR trực thuộc.
  ------------------------------------------------------------------------

## 5. Quy trình nghiệp vụ chính

### 5.1. Đăng ký và quản lý tài khoản công ty

1.  Công ty đăng ký tài khoản trên hệ thống.
2.  Hệ thống kiểm tra thông tin đăng ký và tạo tài khoản công ty.
3.  Tài khoản công ty đăng nhập.
4.  Tài khoản công ty cập nhật hồ sơ công ty.
5.  Tài khoản công ty tạo tài khoản HR và gán HR vào công ty của mình.
6.  HR đăng nhập bằng thông tin tài khoản được cấp.
7.  HR chỉ được thao tác trên dữ liệu tuyển dụng thuộc công ty mình.

**Quy tắc cần có:** - Email/tên đăng nhập phải duy nhất. - HR phải gắn
với một công ty hợp lệ. - Tài khoản công ty chỉ quản lý HR thuộc chính
công ty đó. - Không cho phép HR tự thay đổi `company_id` để chuyển sang
công ty khác. - Khi khóa tài khoản HR, HR không thể tiếp tục đăng nhập
hoặc thực hiện nghiệp vụ.

### 5.2. Đăng tin tuyển dụng

1.  HR đăng nhập.
2.  HR tạo tin tuyển dụng và nhập thông tin vị trí, mô tả công việc, yêu
    cầu, địa điểm, mức lương và hạn ứng tuyển.
3.  Hệ thống kiểm tra dữ liệu.
4.  Tin được lưu và chuyển sang trạng thái phù hợp.
5.  Ứng viên chỉ nhìn thấy tin đang được công khai và còn hiệu lực.

**Trạng thái gợi ý:** Bản nháp, Đang tuyển, Đã đóng, Hết hạn. Nếu có
bước Admin kiểm duyệt thì bổ sung trạng thái Chờ duyệt và Bị từ chối.

### 5.3. Ứng viên tìm việc và ứng tuyển

1.  Ứng viên tìm kiếm hoặc lọc tin tuyển dụng.
2.  Ứng viên xem chi tiết tin.
3.  Ứng viên có thể lưu tin vào danh sách yêu thích.
4.  Ứng viên chọn CV phù hợp và gửi đơn ứng tuyển.
5.  Hệ thống kiểm tra tin còn nhận hồ sơ và ứng viên chưa ứng tuyển
    trùng vào cùng tin.
6.  Hệ thống tạo hồ sơ ứng tuyển và thông báo kết quả thao tác.
7.  Ứng viên theo dõi trạng thái trong lịch sử ứng tuyển.

**Quy tắc gợi ý:** - Không cho ứng tuyển vào tin đã đóng/hết hạn. -
Không tạo nhiều đơn ứng tuyển trùng lặp cho cùng một ứng viên và tin
tuyển dụng, trừ khi nghiệp vụ cho phép nộp lại. - Lưu lại CV được sử
dụng tại thời điểm ứng tuyển để tránh việc ứng viên sửa CV hiện tại làm
thay đổi hồ sơ đã gửi.

### 5.4. HR xét duyệt hồ sơ

1.  HR mở danh sách ứng viên ứng tuyển vào tin thuộc công ty mình.
2.  HR xem thông tin ứng viên và CV đã nộp.
3.  HR đánh giá hồ sơ.
4.  HR cập nhật trạng thái xét duyệt.
5.  Hệ thống ghi nhận người thực hiện, thời gian và trạng thái mới.
6.  Hệ thống tạo thông báo cho ứng viên.

**Trạng thái tham khảo:** Chờ xét duyệt, Đang xem xét, Mời phỏng vấn,
Đạt, Không đạt, Đã rút. Cần thống nhất danh sách trạng thái cuối cùng
trước khi thiết kế Database.

### 5.5. Quản lý lịch phỏng vấn

1.  HR chọn hồ sơ ứng tuyển cần phỏng vấn.
2.  HR nhập thời gian, hình thức, địa điểm/đường dẫn và ghi chú.
3.  Hệ thống lưu lịch phỏng vấn.
4.  Ứng viên nhận thông báo và xem lịch.
5.  HR có thể cập nhật hoặc hủy lịch.
6.  Sau phỏng vấn, HR cập nhật kết quả nếu có triển khai.

**Quy tắc:** Lịch phỏng vấn phải gắn với một hồ sơ ứng tuyển cụ thể; chỉ
HR có quyền trên hồ sơ đó mới được quản lý lịch.

### 5.6. Rút hồ sơ ứng tuyển

1.  Ứng viên mở lịch sử ứng tuyển.
2.  Ứng viên chọn hồ sơ muốn rút.
3.  Hệ thống kiểm tra trạng thái hiện tại.
4.  Nếu đủ điều kiện, hệ thống cập nhật trạng thái thành Đã rút.
5.  Hệ thống ghi nhận thời gian rút và thông báo cho HR.

**Quy tắc:** Không cho rút hồ sơ đã kết thúc tuyển dụng hoặc đã ở trạng
thái không cho phép rút. Điều kiện chính xác cần được thống nhất.

### 5.7. Quên mật khẩu và khôi phục mật khẩu

1.  Người dùng chọn Quên mật khẩu.
2.  Nhập email đã đăng ký.
3.  Hệ thống tạo token/mã xác thực ngẫu nhiên, có thời hạn.
4.  Hệ thống gửi liên kết hoặc mã xác thực qua email.
5.  Người dùng xác thực và nhập mật khẩu mới.
6.  Hệ thống kiểm tra token còn hạn, chưa sử dụng và cập nhật mật khẩu
    đã băm.
7.  Token được đánh dấu đã sử dụng hoặc vô hiệu hóa.

**Yêu cầu bảo mật:** Không lưu mật khẩu dạng rõ; token đặt lại mật khẩu
phải khó đoán, có thời hạn, chỉ sử dụng một lần. Phản hồi khi nhập email
nên tránh tiết lộ email có tồn tại trong hệ thống hay không.

### 5.8. Thông báo hệ thống

Các sự kiện có thể tạo thông báo: - Ứng viên nộp hồ sơ thành công. - HR
nhận được hồ sơ ứng tuyển mới. - HR thay đổi trạng thái hồ sơ. - HR tạo,
cập nhật hoặc hủy lịch phỏng vấn. - Ứng viên được thông báo lịch phỏng
vấn. - Các sự kiện quan trọng khác được bổ sung theo phạm vi.

Thông báo hệ thống là dữ liệu cần lưu trong Database để người dùng có
thể xem lại, đánh dấu đã đọc và không bị mất khi kết thúc phiên đăng
nhập.

## 6. Quy định sử dụng PHP Session

Session dùng để lưu trạng thái tạm thời giữa các HTTP request, không
thay thế Database.

  -----------------------------------------------------------------------
  Trường hợp              Dữ liệu có thể lưu      Thời gian tồn tại
                          trong Session           
  ----------------------- ----------------------- -----------------------
  Đăng nhập               ID người dùng, vai trò, Theo cấu hình phiên
                          thông tin cần thiết cho 
                          phiên                   

  Ghi nhớ bộ lọc          Từ khóa, địa điểm, lĩnh Trong phiên làm việc
                          vực, tiêu chí lọc       

  Flash Message           Nội dung và loại thông  Đến lần hiển thị kế
                          báo thành công/thất bại tiếp

  CSRF                    Token chống giả mạo yêu Theo phiên hoặc vòng
                          cầu                     đời token

  Biểu mẫu nhiều bước     Dữ liệu tạm chưa gửi    Trong phiên, có thể đặt
                          hoàn tất                thời hạn
  -----------------------------------------------------------------------

**Lưu ý:** - Gọi `session_regenerate_id()` sau khi đăng nhập thành công
để hạn chế Session Fixation. - Hủy Session khi đăng xuất. - Thiết lập
cookie Session phù hợp, ưu tiên `HttpOnly`, `Secure` khi chạy HTTPS và
`SameSite`. - Kiểm tra quyền ở phía server cho từng thao tác; không chỉ
ẩn nút trên giao diện. - Không lưu mật khẩu, token khôi phục mật khẩu
hoặc dữ liệu nhạy cảm không cần thiết trong Session. - Flash Message chỉ
là thông báo tạm thời; thông báo hệ thống phải được lưu trong Database.

## 7. Định hướng thiết kế cơ sở dữ liệu

Database được trình bày thành một mục độc lập trong Chương 2, không lặp
lại ERD và thiết kế bảng bên trong từng chức năng.

### 7.1. Các nhóm bảng dự kiến

Đây là danh sách định hướng để phân tích ERD, chưa phải thiết kế cuối
cùng.

  ------------------------------------------------------------------------
  Nhóm dữ liệu            Bảng/thực thể tham khảo  Mục đích
  ----------------------- ------------------------ -----------------------
  Tài khoản               `Users`, `Roles` hoặc    Đăng nhập và phân quyền
                          trường role trong        
                          `Users`                  

  Hồ sơ người dùng        `Candidates`,            Thông tin chuyên biệt
                          `Companies`              của ứng viên và công ty

  Nhân sự công ty         `Users` với `company_id` Quản lý HR trực thuộc
                                                   công ty

  Tuyển dụng              `JobPosts`               Tin tuyển dụng

  CV                      `CVs`                    Thông tin và tệp CV

  Ứng tuyển               `Applications`           Hồ sơ ứng tuyển

  Lịch sử xét duyệt       `ApplicationHistories`   Theo dõi thay đổi trạng
                                                   thái

  Lịch phỏng vấn          `Interviews`             Thời gian và kết quả
                                                   phỏng vấn

  Tin yêu thích           `FavoriteJobs`           Quan hệ ứng viên -- tin
                                                   tuyển dụng

  Thông báo               `Notifications`          Thông báo lưu trữ lâu
                                                   dài

  Khôi phục mật khẩu      `PasswordResetTokens`    Token đặt lại mật khẩu

  Lượt xem tin            `JobViews` (nếu cần)     Dữ liệu tính tỷ lệ ứng
                                                   tuyển/lượt xem
  ------------------------------------------------------------------------

### 7.2. Các quan hệ nghiệp vụ cần thể hiện

-   Một công ty có nhiều tài khoản HR.
-   Một công ty có nhiều tin tuyển dụng.
-   Một ứng viên có thể có nhiều CV.
-   Một ứng viên có thể gửi nhiều hồ sơ ứng tuyển.
-   Một tin tuyển dụng có thể nhận nhiều hồ sơ ứng tuyển.
-   Một hồ sơ ứng tuyển gắn với một ứng viên, một tin tuyển dụng và CV
    được sử dụng.
-   Một hồ sơ ứng tuyển có thể có nhiều bản ghi lịch sử xét duyệt.
-   Một hồ sơ ứng tuyển có thể có một hoặc nhiều lịch phỏng vấn.
-   Ứng viên và tin tuyển dụng có quan hệ N--N thông qua bảng tin yêu
    thích.
-   Một người dùng có thể nhận nhiều thông báo.

### 7.3. Cấu trúc mục Database trong Chương 2

**2.3. Thiết kế cơ sở dữ liệu** - 2.3.1. Sơ đồ thực thể liên kết
(ERD). - 2.3.2. Danh sách các bảng dữ liệu. - 2.3.3. Chi tiết thiết kế
các bảng: cột, kiểu dữ liệu, PK, FK và ràng buộc. - 2.3.4. Mô tả các mối
quan hệ và quy tắc toàn vẹn dữ liệu.

## 8. Kiến trúc và nguyên tắc triển khai

### 8.1. MVC kết hợp Service Layer

-   **View:** Hiển thị giao diện HTML, CSS, JavaScript và Tailwind CSS.
-   **Controller:** Tiếp nhận HTTP request, kiểm tra dữ liệu đầu vào,
    gọi Service và trả về View/response.
-   **Service:** Xử lý nghiệp vụ như ứng tuyển, xét duyệt, quản lý công
    ty, lịch phỏng vấn và thông báo.
-   **Model/Data Access:** Truy vấn và thao tác MySQL thông qua PDO.

### 8.2. Yêu cầu bảo mật cơ bản

-   Dùng PDO Prepared Statements để truy vấn có tham số.
-   Băm mật khẩu bằng cơ chế phù hợp của PHP, không lưu mật khẩu dạng
    rõ.
-   Kiểm tra dữ liệu đầu vào ở phía server.
-   Kiểm tra quyền sở hữu dữ liệu: HR chỉ thao tác dữ liệu công ty mình.
-   Chống CSRF cho các thao tác thay đổi dữ liệu.
-   Escape dữ liệu đầu ra phù hợp để giảm nguy cơ XSS.
-   Kiểm tra loại tệp, dung lượng và tên tệp khi tải CV lên; không cho
    thực thi tệp tải lên.
-   Kiểm soát Session và quyền truy cập ở phía server.
-   Sử dụng HTTPS khi triển khai thực tế.

## 9. Cấu trúc Chương 2 đề xuất

# Chương 2: Phân tích và Thiết kế hệ thống

**2.1. Tổng quan và danh sách chức năng** - 2.1.1. Các tác nhân của hệ
thống. - 2.1.2. Danh sách các chức năng.

**2.2. Phân tích và thiết kế chức năng** - 2.2.1. Tài khoản và phân
quyền. - 2.2.2. Quản lý tin tuyển dụng. - 2.2.3. Quản lý CV. - 2.2.4.
Quản lý ứng tuyển. - 2.2.5. Xét duyệt hồ sơ. - 2.2.6. Tìm kiếm và lọc. -
2.2.7. Thống kê và báo cáo. - 2.2.8. Quản lý lịch phỏng vấn. - 2.2.9.
Lưu tin tuyển dụng yêu thích. - 2.2.10. Rút hồ sơ ứng tuyển. - 2.2.11.
Thông báo hệ thống. - 2.2.12. Quên mật khẩu và khôi phục mật khẩu. -
2.2.13. Ghi nhớ bộ lọc tìm kiếm. - 2.2.14. Flash Message. - 2.2.15. Quản
lý hồ sơ công ty và tài khoản HR.

Mỗi chức năng nghiệp vụ có thể trình bày: - Mô tả chức năng. - Biểu đồ
Use Case. - Biểu đồ DFD phù hợp.

**2.3. Thiết kế cơ sở dữ liệu** - 2.3.1. Sơ đồ ERD tổng thể. - 2.3.2.
Danh sách các bảng. - 2.3.3. Chi tiết thiết kế bảng. - 2.3.4. Mô tả quan
hệ và ràng buộc dữ liệu.

## 10. Các điểm cần chốt trước khi thiết kế chi tiết

1.  **Tài khoản công ty:** Công ty tự đăng ký và được sử dụng ngay hay
    cần Admin xác minh trước khi hoạt động?
2.  **Quyền của tài khoản công ty:** Chỉ quản lý hồ sơ công ty và HR,
    hay cũng được trực tiếp đăng tin và xét duyệt ứng viên?
3.  **Quyền HR:** HR có được xem toàn bộ hồ sơ ứng tuyển của công ty hay
    chỉ hồ sơ thuộc tin do chính HR phụ trách?
4.  **CV:** Một ứng viên được lưu nhiều CV hay chỉ có một CV chính? Khi
    ứng tuyển có được chọn CV cụ thể không?
5.  **Ứng tuyển trùng:** Có cho phép ứng viên nộp lại hồ sơ vào cùng một
    tin sau khi đã rút không?
6.  **Rút hồ sơ:** Những trạng thái nào cho phép rút?
7.  **Lịch phỏng vấn:** Một hồ sơ có thể có nhiều vòng phỏng vấn không?
8.  **Thông báo:** Có cần gửi email hay chỉ cần thông báo trong website?
9.  **Quên mật khẩu:** Hệ thống có cấu hình SMTP/email để gửi liên kết
    khôi phục không?
10. **Tin tuyển dụng:** Có cần Admin duyệt trước khi tin được công khai
    không?

Các điểm trên là những quyết định nghiệp vụ cần thống nhất trước khi
chốt ERD và các ràng buộc Database.

------------------------------------------------------------------------

## 11. Phạm vi ưu tiên triển khai

### Ưu tiên triển khai cốt lõi

-   Tài khoản, phân quyền và Session.
-   Quản lý công ty và HR.
-   Quản lý tin tuyển dụng.
-   Quản lý CV.
-   Tìm kiếm, lưu tin yêu thích.
-   Ứng tuyển, xét duyệt và rút hồ sơ.
-   Quản lý lịch phỏng vấn.
-   Thông báo hệ thống.
-   Thống kê cơ bản.

### Chức năng hỗ trợ

-   Quên và khôi phục mật khẩu.
-   Ghi nhớ bộ lọc bằng Session.
-   Flash Message.

### Nguyên tắc chốt phạm vi

Chỉ mở rộng thêm chức năng sau khi các luồng nghiệp vụ cốt lõi chạy ổn
định. Các chức năng AI như đọc CV tự động, gợi ý việc làm bằng AI hoặc
sàng lọc CV hàng loạt không nằm trong danh sách 15 nhóm chức năng đã
chốt ở tài liệu này.
