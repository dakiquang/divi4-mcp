# Cài đặt và sử dụng

[English](getting-started.md)

Cách cho AI đọc và sửa trang Divi 4 bằng [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/), và vai trò của divi4-mcp.

| Phần | Trạng thái |
|---|---|
| Easy MCP AI: đọc và sửa trang Divi 4 | Dùng được ngay. Mục 1 đến 5 |
| divi4-mcp: trang mới, section, Library, màu, template | **Chưa có code.** Mục 6 |

Đã kiểm ngày 30/12/2026 với Easy MCP AI 2.9.1, Divi 4.27.9, WordPress 7.2 và Claude Code 2.1.351 trên site local. Chưa thử đăng nhập qua trình duyệt (OAuth) vì cần HTTPS; phần đó viết theo readme của plugin.

## 1. Cài Easy MCP AI

Làm trên site staging hoặc local trước, và sao lưu database.

1. Vào **Plugins → Add New Plugin**, tìm "Easy MCP AI", bấm **Install Now** rồi **Activate**.
2. Mở **Easy MCP AI → Dashboard** và xem phần **Diagnostics**.

Với multisite, kích hoạt trên từng site cần dùng. Token và cài đặt thuộc riêng từng site; token của site khác bị từ chối với lỗi 401.

## 2. Giới hạn quyền của AI

Nhiều công cụ ghi và xóa được bật sẵn. Trước khi kết nối:

1. Mở **Easy MCP AI → Tools**.
2. Ở nhóm **Destructive**, bấm **Disable all**. Vẫn khôi phục revision được.
3. Ở nhóm **Unrestricted access**, bấm **Disable all**. Nhóm này gọi được các REST route khác của site: khi thử, `wp_rest_read` đọc được đơn hàng và khách hàng WooCommerce dù công cụ WooCommerce đang tắt.
4. Ở **Read → WordPress Core**, tắt các công cụ người dùng (`wp_list_users`, `wp_get_user`, `wp_get_user_meta`) nếu không cần.
5. Để **Cloud tools** tắt. Nhóm này gửi dữ liệu ra dịch vụ bên ngoài.
6. Bấm **Save changes**.
7. Trong **Settings**, giữ **Audit log** và **Change history** bật, **When plugins add tools** ở **Hold Write and Destructive**.

**Draft mode** trong Settings mặc định tắt, nên sửa trang đã xuất bản là lên site ngay. Mức **New content** chỉ làm các công cụ tạo mới của Easy MCP AI lưu nháp; sửa trang đã xuất bản vẫn lên ngay. Mức **Strict** được thiết kế để không gì lên site trực tiếp; chưa thử với Divi 4.

## 3. Kết nối AI

Tạo một tài khoản WordPress riêng cho AI, chỉ có đủ quyền cho việc cần làm. Mọi công cụ chạy theo quyền của tài khoản đó và Role Editor của Divi.

### Site có HTTPS: đăng nhập qua trình duyệt

1. Mở **Easy MCP AI → Connections → Connect an AI client**, chọn ứng dụng.
2. Làm theo các bước hiện ra. Với Claude Code: dán lệnh, rồi gõ `/mcp` trong Claude Code để đăng nhập.
3. Chọn quyền rồi bấm **Approve**.

### Site local không có HTTPS: dùng API token

1. Mở **Easy MCP AI → Connections → API tokens → Create token**.
2. Đặt tên và chọn tài khoản WordPress.
3. Chọn **Read-only** nếu chỉ xem, **Custom** nếu cần sửa. **Full access** gồm cả công cụ được thêm sau này.
4. Chọn hạn dùng, bấm **Create token** và copy. Token chỉ hiện một lần.
5. Đưa token vào biến môi trường. Lệnh này chờ dán token và không hiện gì trên màn hình:

```bash
read -rs WP_MCP_TOKEN && export WP_MCP_TOKEN
```

6. Thêm server. Giữ nguyên dấu nháy đơn để file cấu hình lưu tên biến, không lưu token. Thay địa chỉ bằng **MCP URL** ở Dashboard:

```bash
claude mcp add --transport http my-divi-site http://example.localhost/wp-json/easy-mcp-ai/v1/mcp --header 'Authorization: Bearer ${WP_MCP_TOKEN}'
```

7. Kiểm tra. Dòng của site phải kết thúc bằng `Connected`:

```bash
claude mcp list
```

Biến này phải có trong mọi terminal dùng để mở Claude Code. Không commit token và không dán token vào chat.

## 4. Sửa trang Divi 4

Yêu cầu bằng lời thường, nêu rõ trang và thay đổi:

- "Đọc trang 42 và liệt kê các section, module."
- "Trang 42: đổi tiêu đề thành 'Our team'. Cho xem dry run trước."
- "Site này có module Divi nào để làm gallery?"
- "Nhân bản section thứ hai của trang 42 rồi đổi nội dung thành …"
- "Hoàn tác thay đổi gần nhất của trang 42."

Đóng trang trong Divi Builder trước. Khi tài khoản **khác** đang mở trang, lệnh sửa bị từ chối. Nếu builder mở bằng chính tài khoản của AI thì lệnh sửa không bị chặn, và lần lưu sau trong builder sẽ ghi đè thay đổi của AI. Vì vậy AI cần tài khoản riêng.

AI dùng các công cụ sau:

| Bước | Công cụ |
|---|---|
| Tìm module và field, kể cả module bên thứ ba | `wp_list_layout_elements` với `builder: "divi4"`. Field ở tab Design cần `tab: "design"` |
| Đọc trang và lấy `version` | `wp_get_page_layout` |
| Xem trước | `wp_update_page_layout` với `dry_run: true` |
| Lưu | Lệnh trên, bỏ `dry_run` |
| Hoàn tác | `wp_list_revisions`, rồi `wp_restore_revision` |

Ví dụ thêm một module text vào cột và điền nội dung:

```json
{
  "post_id": 42,
  "version": "<version lấy từ wp_get_page_layout>",
  "dry_run": true,
  "ops": [
    { "op": "insert", "element_type": "et_pb_text", "parent": "0.0.0" },
    { "op": "set_text", "element": "$op1", "value": "<p>Hello</p>" }
  ]
}
```

`0.0.0` là địa chỉ cột đầu, trong row đầu, của section đầu. `$op1` là module mà thao tác thứ nhất vừa thêm.

Lưu xong, mở trang để kiểm trên desktop và mobile. Mọi thay đổi nằm ở **Easy MCP AI → Change history**.

### Chưa làm được

| Việc | Cách làm tạm khi divi4-mcp chưa hỗ trợ |
|---|---|
| Bắt đầu từ trang rỗng | Tạo trang trong Divi với một section và row, rồi để AI điền nội dung |
| Thêm section hoặc row rỗng | Nhân bản cái có sẵn |
| Áp hoặc lưu mẫu Library, tạo template Theme Builder, đổi màu global hoặc preset | Làm trong Divi |

## 5. Khi gặp lỗi

| Thông báo hoặc hiện tượng | Cách xử lý |
|---|---|
| "AI clients can't connect. The site isn't on HTTPS." | Đăng nhập qua trình duyệt cần HTTPS. Site local thì dùng API token |
| 401 | Token sai, hết hạn, đã thu hồi hoặc của site khác. Kiểm `WP_MCP_TOKEN` có trong terminal này chưa |
| "The layout … changed since it was read" | Đọc lại trang rồi sửa lại |
| "… has post … open in the editor" | Nhờ người đó đóng builder rồi thử lại |
| "WordPress's save filters also change the rest of the page" | Trang có HTML mà tài khoản này không được đăng, ví dụ iframe. Nhờ tài khoản có quyền thực hiện |
| Trang rỗng báo không có builder | Xem "Chưa làm được" |
| Thiếu công cụ | Công cụ đang tắt trong **Tools**, hoặc token không bao gồm |

**Ngắt truy cập:** **Dashboard → Pause AI access** dừng mọi kết nối. **Connections → API tokens → Revoke** dừng một token.

**Gỡ bỏ:** tắt plugin thì cài đặt còn nguyên. Xóa plugin thì mất token, log và lịch sử thay đổi, trên mọi site của mạng multisite. Các trang giữ nguyên.

## 6. divi4-mcp

Chưa có gì để cài. [README](../README.md#scope) liệt kê phần dự định làm. Mục này sẽ được viết đủ khi có bản 0.1.0.

Plugin sẽ cần WordPress 6.9 trở lên, Divi 4.27.9, PHP 7.4 trở lên và Easy MCP AI. Công cụ của plugin sẽ nằm ở **Easy MCP AI → Tools**, nhóm **Plugin / Theme abilities**. Với cài đặt khuyên dùng, công cụ ghi sẽ tắt cho tới khi được bật.
