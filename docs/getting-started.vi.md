# Hướng dẫn cài đặt và sử dụng

[Về README](../README.md) · English: [Installation](installation.md) · [Usage](usage.md)

Trang này hướng dẫn từ lúc cài đến lúc dùng: cho AI như Claude Code dựng và sửa website Divi 4 qua [Easy MCP AI](https://wordpress.org/plugins/easy-mcp-ai/) và Divi 4 MCP. Phần tra cứu chi tiết chỉ có bản tiếng Anh: [từng công cụ](reference.md), [quyền và an toàn](safety.md), [skill](skills.md), [mười ví dụ trọn vẹn](examples.md).

1. [Chuẩn bị](#1-chuẩn-bị)
2. [Cài Easy MCP AI và giới hạn công cụ](#2-cài-easy-mcp-ai-và-giới-hạn-công-cụ)
3. [Cài Divi 4 MCP và bật công cụ](#3-cài-divi-4-mcp-và-bật-công-cụ)
4. [Kết nối AI](#4-kết-nối-ai)
5. [Thêm skill](#5-thêm-skill)
6. [Sử dụng](#6-sử-dụng)
7. [Hoàn tác](#7-hoàn-tác)
8. [Khi gặp lỗi](#8-khi-gặp-lỗi)
9. [Cập nhật và gỡ bỏ](#9-cập-nhật-và-gỡ-bỏ)

## 1. Chuẩn bị

- WordPress 6.9 trở lên, PHP 7.4 trở lên, theme Divi 4 hoặc theme con của Divi 4.
- Tài khoản Administrator.
- Site staging hoặc local để thử trước, và một bản sao lưu database.

Đã thử với WordPress 7.2, Divi 4.27.9 và Easy MCP AI 2.9.1 trên multisite local. Trên site đang chạy thật (WordPress 7.1) mới chạy các công cụ liệt kê và đọc của bản 0.1.1, chưa thử công cụ ghi.

Hãy làm đúng thứ tự trong trang này. Nếu kích hoạt hai plugin cùng lúc, Easy MCP AI coi phần lớn công cụ của Divi 4 MCP là đã được duyệt, và công cụ ghi sẽ bật sẵn.

## 2. Cài Easy MCP AI và giới hạn công cụ

1. Vào **Plugins → Add New Plugin**, tìm "Easy MCP AI", bấm **Install Now** rồi **Activate**.
2. Mở **Easy MCP AI → Dashboard** và xem phần **Diagnostics**.

Nhiều công cụ ghi và xóa được bật sẵn. Trước khi kết nối AI:

1. Mở **Easy MCP AI → Tools**.
2. Ở nhóm **Destructive**, bấm **Disable all**. Vẫn khôi phục revision được.
3. Ở nhóm **Unrestricted access**, bấm **Disable all**. Nhóm này gọi được các REST route khác của site: khi thử, `wp_rest_read` đọc được đơn hàng và khách hàng WooCommerce dù công cụ WooCommerce đang tắt.
4. Ở nhóm **Read**, tắt `wp_list_users`, `wp_get_user` và `wp_get_user_meta` nếu không cần. Nếu site có đơn hàng hoặc bản ghi form liên hệ, tắt thêm `wp_find_in_site`, `wp_find_in_post`, `wp_list_cpt_items`, `wp_get_cpt_item` và `wp_get_post_full`: khi thử, `wp_find_in_site` tìm được chữ trong đơn hàng và bản ghi form.
5. Để **Cloud tools** tắt. Nhóm này gửi dữ liệu ra dịch vụ bên ngoài.
6. Bấm **Save changes**, kể cả khi không đổi gì.
7. Trong **Settings**, giữ **Audit log** và **Change history** bật, **When plugins add tools** ở **Hold Write and Destructive**.

**Draft mode** trong Settings mặc định tắt, nên sửa trang đã xuất bản là lên site ngay. Mức **New content** chỉ làm các công cụ tạo mới của Easy MCP AI lưu nháp. Mức **Strict** được thiết kế để không gì lên site trực tiếp; chưa thử với Divi 4.

## 3. Cài Divi 4 MCP và bật công cụ

1. Tải [`divi4-mcp.zip`](https://github.com/dakiquang/divi4-mcp/releases/latest) ở bản phát hành mới nhất. Đừng dùng file "Source code": WordPress coi mỗi phiên bản của file đó là một plugin khác.
2. Vào **Plugins → Add New Plugin → Upload Plugin**, chọn file ZIP, bấm **Install Now** rồi **Activate**. Nếu thiếu Divi 4 hoặc Easy MCP AI, trang quản trị hiện thông báo.
3. Mở **Easy MCP AI → Tools**, tìm các ability của `divi4-mcp` trong nhóm **Plugin / Theme abilities**.
4. Bật phần cần dùng rồi bấm **Save changes**. Theo thứ tự cài ở trên, mười công cụ chỉ đọc đang bật, các công cụ ghi đang tắt.

| Việc | Bật |
|---|---|
| Dựng và mở rộng trang | `create-page`, `add-section`, `add-row` |
| Thay chữ và ảnh trên cả trang | `replace-in-layout` |
| Đổi hoặc gỡ thiết lập, khóa phần tử | `change-attributes`, `lock-elements` |
| Nội dung động, điều kiện hiển thị | `set-dynamic-content`, `set-display-conditions` |
| Dùng lại thiết kế | **`apply-library-item`**, `create-library-item` |
| Đổi tên, xếp loại, bỏ mẫu Library | **`update-library-item`** |
| Biến phần tử thành global hoặc tách riêng | **`change-global-element`** |
| Nhập layout từ site khác | **`import-layout`** |
| Màu và preset | **`update-global-colors`**, **`update-presets`**, **`promote-styles`**, `style-elements` |
| Header, footer và template | `create-template`, **`update-template`** |
| Font, logo, link mạng xã hội của site | **`update-site-design`**, **`add-font`**, `clear-css-cache` |
| CSS riêng của một trang | **`update-page-css`** |
| Hoàn tác thay đổi về màu, preset, template, cài đặt site và mẫu Library | **`undo-site-change`** |
| Gỡ màu và preset không dùng | **`remove-unused-styles`** |

Các công cụ in đậm thuộc nhóm **Destructive** vì có thể thay cả trang hoặc đổi nhiều trang cùng lúc. Nếu AI chỉ viết nội dung thì bốn dòng đầu là đủ.

Muốn sửa module, cần bật thêm `wp_get_page_layout`, `wp_list_layout_elements` và `wp_update_page_layout` của Easy MCP AI. Muốn hoàn tác trên trang, cần `wp_list_revisions` và `wp_restore_revision`. Muốn sửa trang đang công khai qua bản sao, cần `wp_duplicate_post`, `wp_create_preview_link` và `wp_republish_post` (công cụ cuối nằm ở nhóm **Destructive**).

**Multisite:** quản trị mạng tải hai plugin lên, sau đó từng site cần dùng tự kích hoạt và cài đặt. Công cụ, token và cài đặt thuộc riêng từng site. Đừng dùng **Network Activate**: hai plugin sẽ bật trên mọi site, kể cả site chưa ai giới hạn công cụ.

## 4. Kết nối AI

Tạo một tài khoản WordPress riêng cho AI: vai trò Editor nếu chỉ làm trang và Library, Administrator nếu đổi cả màu, preset và template. Đừng dùng tài khoản của bạn: công cụ sửa module (`wp_update_page_layout`) từ chối khi **người khác** đang mở trang trong builder, nhưng không chặn khi builder mở bằng chính tài khoản đó, và lần lưu sau trong builder sẽ ghi đè bản AI vừa sửa.

### Site có HTTPS: đăng nhập qua trình duyệt

1. Mở **Easy MCP AI → Connections → Connect an AI client**, chọn ứng dụng.
2. Làm theo các bước hiện ra. Với Claude Code: chạy lệnh được cho, rồi gõ `/mcp` trong Claude Code để đăng nhập.
3. Đăng nhập bằng tài khoản dành cho AI, chọn quyền rồi bấm **Approve**.

Cách này viết theo readme của Easy MCP AI, chúng tôi chưa tự thử.

### Site local không có HTTPS: dùng API token

1. Mở **Easy MCP AI → Connections → API tokens → Create token**.
2. Đặt tên và chọn tài khoản dành cho AI.
3. Chọn **Read-only** nếu chỉ xem, **Custom** nếu cần sửa. Token Custom chỉ có các công cụ được chọn, nên nhớ thêm công cụ của Divi 4 MCP. **Full access** gồm cả công cụ được thêm sau này.
4. Chọn hạn dùng, bấm **Create token** và copy. Token chỉ hiện một lần.

Với Claude Code, đưa token vào biến môi trường. Lệnh này chờ dán token và không hiện gì trên màn hình:

```bash
read -rs WP_MCP_TOKEN && export WP_MCP_TOKEN
```

Thêm server bằng **MCP URL** ở Dashboard của Easy MCP AI. Giữ nguyên dấu nháy đơn để file cấu hình lưu tên biến, không lưu token:

```bash
claude mcp add --transport http my-divi-site http://example.localhost/wp-json/easy-mcp-ai/v1/mcp --header 'Authorization: Bearer ${WP_MCP_TOKEN}'
```

Kiểm tra. Dòng của site phải kết thúc bằng `Connected`:

```bash
claude mcp list
```

Với Codex, dùng lệnh này thay cho lệnh `claude mcp add`:

```bash
codex mcp add my-divi-site --url http://example.localhost/wp-json/easy-mcp-ai/v1/mcp --bearer-token-env-var WP_MCP_TOKEN
```

`codex exec` từ chối công cụ ghi vì không hỏi duyệt được. Khi sửa trang, hãy dùng `codex` ở chế độ tương tác. [Chi tiết](connecting-clients.md#codex) (tiếng Anh).

Mỗi terminal chạy Claude Code hoặc Codex đều cần có biến này. Không commit token và không dán token vào khung chat.

**Ngắt truy cập:** **Dashboard → Pause AI access** dừng mọi kết nối. **Connections → API tokens → Revoke** dừng một token.

## 5. Thêm skill

Skill là hướng dẫn mà AI đọc khi làm việc với Divi 4. Không có skill, công cụ vẫn chạy nhưng AI phải tự dò thứ tự các bước và cách viết giá trị.

```bash
git clone --depth 1 https://github.com/dakiquang/divi4-mcp.git
```

Với Claude Code:

```bash
mkdir -p ~/.claude/skills && cp -R divi4-mcp/skills/divi4* ~/.claude/skills/
```

Với Codex:

```bash
mkdir -p ~/.agents/skills && cp -R divi4-mcp/skills/divi4* ~/.agents/skills/
```

| Skill | Dùng khi |
|---|---|
| `divi4` | Mọi việc với Divi 4 |
| `divi4-workflows` | Việc lớn, nhiều bước: làm lại giao diện, form liên hệ, template bài viết, sửa cho điện thoại, chuyển layout sang site khác |
| `divi4-ui-styling` | Tạo giao diện nhất quán bằng màu global và preset |
| `divi4-ui-ux-pro-max` | Chưa có phong cách: chọn màu, font, bố cục, hoặc rà soát một trang. Phần tìm kiếm cần Python 3 trên máy chạy AI |

### Giúp AI chọn đúng công cụ

Lúc bắt đầu, Claude Code chỉ thấy tên công cụ, rồi tự tìm khi cần. Nếu AI nói không sửa được Divi hoặc dùng nhầm công cụ:

1. Nói rõ là trang Divi: "Đổi chữ ở footer của site Divi này", thay vì chỉ "đổi footer".
2. Nhờ AI "tìm công cụ có chữ divi4". Mọi công cụ của plugin bắt đầu bằng `wp_ability_divi4_mcp_`. Ví dụ `replace-in-layout` trong tài liệu là công cụ `wp_ability_divi4_mcp_replace_in_layout`.
3. Nếu không thấy, nhờ AI gọi `wp_list_disabled_tools` để biết công cụ nào đang tắt.
4. Tắt những công cụ không dùng tới. Càng ít công cụ, AI càng ít nhầm.
5. Ghi quy tắc vào `CLAUDE.md` (Claude Code) hoặc `AGENTS.md` (Codex) của thư mục làm việc:

```markdown
## Website

- Site chạy Divi 4. Chỉ sửa qua MCP server `my-divi-site`.
- Dùng skill `divi4`. Công cụ Divi bắt đầu bằng `wp_ability_divi4_mcp_`; sửa module bằng `wp_update_page_layout`.
- Trang đang công khai thì sửa trên bản sao và gửi link xem trước.
- Trước khi đổi màu, preset hoặc template, chạy thử và cho biết những trang nào đổi.
- Thiếu công cụ thì gọi `wp_list_disabled_tools` và cho biết cần bật gì.
```

Trang [How an AI client finds the tools](ai-clients.md) (tiếng Anh) giải thích kỹ hơn, có bảng các công cụ dễ nhầm và cách để site tự phát skill cho mọi AI kết nối vào.

## 6. Sử dụng

Nói bằng ngôn ngữ thường ngày, nêu rõ trang và thay đổi cần làm.

Dưới đây là các câu mẫu. Muốn xem AI gọi công cụ gì, theo thứ tự nào, xem [Examples](examples.md) (tiếng Anh): đổi số điện thoại trên trang đang công khai, dựng landing page, đổi màu thương hiệu, sửa footer, gom nút giống nhau thành preset, banner hiện trong hai tuần, template bài viết, chuyển trang sang site khác, hoàn tác, và khi thiếu công cụ.

**Trang**

- "Đọc trang 42 và liệt kê các section, module."
- "Ở trang 42, đổi tiêu đề thành 'Đội ngũ'. Cho xem trước, chưa lưu."
- "Đổi số 0900 123 456 thành 0911 000 111 ở mọi chỗ trên trang 42. Làm trên bản sao và cho tôi link xem trước."
- "Thay logo cũ (ảnh 310) bằng ảnh 415 trên trang 42."
- "Tạo trang nháp 'About us' có header lớn, ba cột giá trị của công ty và nút liên hệ."
- "Thêm một section hai cột bên dưới section thứ hai của trang 42."
- "Cho nút ở section đầu của trang 42 dẫn tới phần liên hệ."

**Library, màu và preset**

- "Lưu bảng giá của trang 42 vào Library rồi thêm vào trang 57."
- "Đổi tên mẫu 'Bảng giá' trong Library thành 'Bảng giá 2027'." Mẫu global đang có trang dùng thì không bỏ vào Thùng rác được.
- "Tạo màu global cho màu xanh #1f7a4d và dùng cho mọi nút ở trang 42."
- "Màu xanh #1f7a4d đang dùng ở những trang nào?"
- "Tạo preset 'Button / main' màu xanh này, chữ trắng, bo góc. Không đặt làm mặc định."
- "Các nút giống nhau ở trang 42 chưa có preset: tạo preset từ nút đầu rồi gắn cho tất cả." Trang trông như cũ, nhưng từ đó chỉ cần sửa một preset.
- "Biến phần liên hệ của trang 42 thành global rồi thêm vào trang 57."
- "Xuất trang 42 ở site này rồi nhập sang site kia, cho xem trước." Layout vào Library của site kia. Ảnh không được chép theo.

**Nội dung động và điều kiện hiển thị**

- "Tạo template bài viết: tiêu đề, ngày, ảnh đại diện rồi tới nội dung. Để tắt." Custom field đã gắn vào trang thì ai xem trang cũng thấy.
- "Chỉ hiện section thứ hai của trang 42 đến hết 15/03/2027." Điều kiện chỉ ẩn phần tử, **không bảo vệ nội dung**. Nếu site có cache trang hoặc CDN, hãy loại trang này khỏi cache.

**Font và cài đặt của site**

- "Site này đang dùng font và màu nào?"
- "Đổi font tiêu đề cả site sang Lora, cho xem trước." Hãy đóng Theme Options và Customizer trước khi đổi: plugin không nhận ra khi chúng đang mở, và chúng sẽ lưu đè giá trị cũ.
- "Trang 42 vẫn hiện giao diện cũ. Xóa CSS của trang này."

**Template**

- "Tạo template cho trang tìm kiếm với footer riêng. Để tắt."
- "Nhân bản template 'Shop', làm header mới cho bản sao và chỉ hiện ở trang nháp 88." Ưng rồi thì nhờ AI đưa header đó sang template 'Shop'. Phần nào của 'Shop' đang dùng layout của template mặc định thì bản sao vẫn dùng chung: sửa layout đó là đổi cả site, và AI sẽ cảnh báo.

| Việc | Điều xảy ra |
|---|---|
| Trang mới | Luôn lưu nháp |
| Sửa trang đã xuất bản | Lên site ngay. Hãy nhờ AI làm trên bản sao, hoặc cho xem trước |
| Mẫu Library global | Vẫn liên kết. Sửa mẫu thì mọi trang đang dùng đổi theo |
| Màu hoặc preset | Mọi trang đang dùng đổi theo. Hãy hỏi AI trước: `inspect-styles` liệt kê từng trang và số phần tử |
| Preset đặt làm mặc định | Đổi mọi phần tử cùng loại chưa có preset riêng, trên cả site |
| Template mới | Đang tắt, nên chưa trang nào đổi cho tới khi bật |
| Template không có header hoặc footer riêng | Dùng layout của template mặc định. Sửa layout đó là đổi cả site |

**Sửa trang đang công khai qua bản sao:** AI nhân bản trang thành bản nháp, sửa bản nháp và gửi link xem trước. Khi bạn đồng ý, AI đưa bản nháp thay vào trang gốc. Địa chỉ trang giữ nguyên.

- Đừng sửa trang gốc trong lúc bản sao chờ duyệt: bản sao sẽ thay cả trang mà không cảnh báo.
- Giữ nguyên tiêu đề của bản sao, vì nó sẽ thành tiêu đề của trang.
- Ai có link xem trước đều mở được bản sao. Link có hạn 1 giờ, xin dài hơn được, tối đa 24 giờ.
- Mẫu Library global, màu, preset và template dùng chung cho nhiều trang, nên sửa chúng là lên site ngay, kể cả khi đang làm trên bản sao.

**Trước khi đổi màu, preset và template,** hãy đóng mọi Divi Builder và chờ khoảng 3 phút. Builder đang mở giữ bản riêng của toàn bộ màu và preset, rồi lưu đè lên bản mới hơn. Plugin từ chối các thay đổi này khi nhận ra builder đang mở, nhưng không nhận ra builder bị bỏ yên hơn 1 giờ: hãy tải lại tab đó trước khi bấm lưu.

Lưu xong, mở trang để kiểm trên máy tính và điện thoại. Công cụ báo nội dung đã lưu, không báo trang trông ra sao.

## 7. Hoàn tác

| Thay đổi | Cách làm |
|---|---|
| Trang, mẫu Library hoặc layout | Nhờ AI "hoàn tác lần sửa cuối ở trang 42", hoặc dùng **Easy MCP AI → Change history** |
| CSS riêng của trang | Nhờ AI trả lại CSS cũ ngay trong cuộc trò chuyện đó. Không có revision |
| Màu global, preset, template, cài đặt site; tên và danh mục của mẫu Library | Nhờ AI "hoàn tác lần đổi màu cuối", hoặc hỏi "tuần này đã đổi những preset nào?" |

Dòng cuối dùng `list-site-changes` và `undo-site-change`. Hai công cụ này giữ 50 thay đổi gần nhất trong 30 ngày, và chỉ gồm thay đổi do plugin này thực hiện. Thay đổi làm trong Divi thì dùng lịch sử của Divi. Change history của Easy MCP AI có ghi các thay đổi này nhưng không khôi phục được.

Nếu cùng một màu, preset hoặc template đã bị đổi tiếp sau đó, hãy hoàn tác lần đổi sau trước.

**Gỡ màu và preset thừa:** nhờ AI "gỡ những màu global không dùng ở đâu cả". AI chỉ gỡ được khi không trang, mẫu Library, template hay preset nào dùng, kể cả trong Thùng rác. Trong 30 ngày vẫn hoàn tác được.

## 8. Khi gặp lỗi

| Thông báo hoặc hiện tượng | Cách xử lý |
|---|---|
| "AI clients can't connect. The site isn't on HTTPS." | Đăng nhập qua trình duyệt cần HTTPS. Site local thì dùng API token |
| 401 | Token sai, hết hạn, đã thu hồi hoặc của site khác. Kiểm `WP_MCP_TOKEN` có trong terminal này chưa |
| Đăng nhập qua trình duyệt không chạy | Server có thể chặn các địa chỉ bắt đầu bằng `/.well-known/` (trả 403). Nhờ nhà cung cấp hosting mở, hoặc dùng API token |
| "The tool policy could not be saved …" | Easy MCP AI chưa thiết lập xong, thường gặp khi vừa kích hoạt bằng WP-CLI. Mở `/wp-json/easy-mcp-ai/v1/mcp` trên site đó một lần rồi lưu lại |
| Thiếu công cụ | Công cụ đang tắt trong **Tools**, hoặc token không bao gồm |
| "… changed since it was read" | Có người vừa lưu. Đọc lại rồi sửa lại |
| "… has post … open in the editor" | Nhờ người đó đóng builder, chờ khoảng 3 phút rồi thử lại |
| "These pages are open in an editor …" / "… has the Theme Builder open …" | Đóng mọi Divi Builder trên site, chờ khoảng 3 phút rồi thử lại |
| "Nothing was changed: the texts or the image were not found …" | Ghi chữ đúng như hiện trên trang, không kèm HTML, đúng hoa thường. Chữ có một phần in đậm hoặc là link thì không tìm được nguyên cụm |
| "Change … is no longer in place …" | Màu, preset, template hoặc cài đặt đó đã bị đổi tiếp. Hoàn tác lần đổi sau trước |
| "… is still named in …" | Màu hoặc preset vẫn còn nơi dùng, có thể trong Thùng rác. Đổi ở đó trước |
| "Template … is already used on …" | Mỗi vị trí chỉ có một template. Sửa điều kiện của template kia trước |
| "Divi has no font …" | Dùng đúng tên trong danh sách font của Divi. Font mà Divi chưa có thì nhờ AI thêm bằng `add-font`, hoặc tải lên trong Divi Builder |
| "Divi's Role Editor does not give this account …" | Cho phép quyền đó trong **Divi → Role Editor** |
| "WordPress's save filters also change the rest of the page" | Trang có HTML mà tài khoản này không được đăng, ví dụ iframe. Nhờ tài khoản có quyền thực hiện |
| Vẫn thấy trang cũ | Xóa cache của plugin cache hoặc CDN |

Danh sách đầy đủ có ở [Troubleshooting](troubleshooting.md) (tiếng Anh).

## 9. Cập nhật và gỡ bỏ

**Cập nhật:** WordPress không báo có bản mới, vì plugin không nằm trên WordPress.org. Muốn nhận tin, chọn **Watch → Custom → Releases** trên GitHub. Tải file ZIP mới lên như lần đầu, chọn thay bản hiện tại, bật công cụ mới ở **Tools** nếu cần (công cụ ghi mới đang tắt, các lựa chọn cũ giữ nguyên) và copy lại các skill. [Changelog](../CHANGELOG.md) ghi thay đổi của từng bản.

Nếu đang dùng 0.3.0, hãy cập nhật lên 0.3.1 trở lên. Ở 0.3.0, hoàn tác một số thay đổi bị lỗi hoặc vẫn giữ giá trị mới, và bản sao của template có thể mất script, iframe. Cập nhật xong vẫn hoàn tác được những thay đổi đã lưu từ 0.3.0. Trừ một trường hợp: nếu 0.3.0 vừa khôi phục template từ Thùng rác vừa sửa nó trong cùng một bước, giá trị trước đó không được lưu.

**Gỡ bỏ:** tắt rồi xóa Divi 4 MCP trong **Plugins**. Danh sách thay đổi của plugin cũng bị xóa, nên không hoàn tác được nữa. Trang, mẫu Library, màu, preset và template vẫn là nội dung Divi bình thường.

Tắt Easy MCP AI thì cài đặt còn nguyên. Xóa plugin này thì mất token, log và lịch sử thay đổi, trên mọi site của mạng multisite.
