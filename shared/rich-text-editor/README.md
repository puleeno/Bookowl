# RichTextEditor (Tiptap)

Bộ soạn thảo HTML dùng chung của PrestoWorld, hiện đang được Ecommerce module dùng cho mô tả sản phẩm. Tài liệu này mô tả API, cách nhúng và các việc cần làm trước khi đưa component vào core.

## 1. Vị trí & trạng thái

| Mục | Giá trị |
| --- | --- |
| Source | `shared/rich-text-editor/` |
| Entry | `shared/rich-text-editor/index.ts` |
| Alias tiêu thụ | `@presto/editor` → `shared/rich-text-editor/index.ts` (`modules/Ecommerce/vite.config.ts:15`) |
| Nơi đang dùng | `modules/Ecommerce/src/components/pages/ProductsScreen.tsx:1021` (mô tả sản phẩm) |
| Trạng thái | Đã chạy production trong Ecommerce bundle, **chưa nằm trong core** |

```
shared/rich-text-editor/
├── RichTextEditor.tsx   # component + toEditorHtml + toolbar
├── styles.ts            # PTE_CSS + ensurePteStyles()
├── index.ts             # public exports
└── tsconfig.json        # typecheck độc lập (noEmit)
```

## 2. Stack & phụ thuộc

- React 19 (`react`, `react-dom` là peer — core/host phải cung cấp single instance)
- Tiptap v3: `@tiptap/react`, `@tiptap/starter-kit`, `@tiptap/extension-placeholder`, `@tiptap/extension-image` (đều `^3.32.0`)
- Không dùng CSS framework; style inject bằng JS
- `StarterKit` v3 đã bao gồm `Link` + `Underline`, nên toolbar dùng được `setLink`/`toggleUnderline` mà không cần cài thêm extension

Cài đặt khi tách thành package:

```bash
npm i @tiptap/react @tiptap/starter-kit @tiptap/extension-placeholder @tiptap/extension-image
npm i -D @types/react @types/react-dom
```

> Khi build module, Tiptap được bundle vào bundle của module. React/ReactDOM phải external (IIFE + global `React`, `ReactDOM`, `ReactDOMClient`, `ReactJSXRuntime`) để tránh lỗi "Invalid hook call" do 2 bản React.

## 3. API

```ts
import { RichTextEditor, toEditorHtml, type RichTextEditorProps } from '@presto/editor';
import { PTE_CSS, ensurePteStyles } from '@presto/editor';
```

### `RichTextEditorProps`

| Prop | Kiểu | Mặc định | Mô tả |
| --- | --- | --- | --- |
| `value` | `string` | — (bắt buộc) | Nội dung HTML hiện tại. Chấp nhận cả plain text và tự normalize. |
| `onChange` | `(html: string) => void` | — (bắt buộc) | Gọi mỗi lần nội dung đổi, trả về HTML đã serialize. |
| `placeholder` | `string` | `'Nhập nội dung…'` | Placeholder khi rỗng (chỉ áp dụng lúc khởi tạo editor). |
| `minHeight` | `number` | `200` | Chiều cao tối thiểu vùng soạn thảo (px). |
| `disabled` | `boolean` | `false` | Chuyển editor sang read-only, toolbar vẫn hiển thị. |
| `id` | `string` | — | Gắn vào wrapper `.pte-wrap` (dùng cho label/`aria-labelledby`). |
| `ariaLabel` | `string` | — | Nhãn cho toolbar và vùng `EditorContent`. |
| `className` | `string` | — | Class thêm vào wrapper để override style theo ngữ cảnh. |

### Exports khác

- `toEditorHtml(value: string): string` — chuẩn hóa dữ liệu legacy trước khi nạp vào editor:
  - Nếu chuỗi có thẻ HTML (`<tag ...>`) → giữ nguyên.
  - Nếu là plain text → escape `& < >` rồi đổi `\n` thành `<br>`.
  - Dùng lại được ở backend/SSR khi cần render nội dung cũ.
- `PTE_CSS: string` — toàn bộ CSS của editor, dùng khi cần nhúng vào stylesheet tổng.
- `ensurePteStyles(): void` — inject `<style data-presto-editor="1">` đúng một lần; an toàn khi `document` không tồn tại (SSR).

### Ví dụ

```tsx
const [description, setDescription] = useState(form.description ?? '');

<RichTextEditor
  value={description}
  onChange={setDescription}
  placeholder="Mô tả chi tiết sản phẩm…"
  minHeight={260}
  ariaLabel="Mô tả chi tiết sản phẩm"
/>
```

## 4. Luồng dữ liệu

1. `useEditor` khởi tạo với `content: toEditorHtml(value)`.
2. Mỗi thay đổi → `onUpdate` → `onChange(e.getHTML())`. Callback được giữ trong `useRef` để không phải khởi tạo lại editor khi parent re-render.
3. Khi `value` từ bên ngoài thay đổi, component so sánh `toEditorHtml(value)` với `editor.getHTML()`; nếu khác mới `setContent(..., { emitUpdate: false })` — tránh vòng lặp `onChange`.
4. `disabled` thay đổi → `editor.setEditable()`.

**Lưu ý:** editor là uncontrolled sau khi khởi tạo. `placeholder` và `extensions` chỉ đọc ở lần mount đầu; muốn đổi phải remount (key) hoặc mở rộng component.

## 5. Toolbar & phím tắt

| Nhóm | Nút | Hành vi |
| --- | --- | --- |
| Lịch sử | Undo / Redo | `undo()` / `redo()`, disable theo `can().undo()/redo()` |
| Tiêu đề | H2, H3 | `toggleHeading`, chỉ 2 cấp |
| Inline | B, I, S, U | `toggleBold/Italic/Strike/Underline` |
| Khối | Bullet, Ordered, Quote, Code block | `toggleBulletList/OrderedList/Blockquote/CodeBlock` |
| Chèn | Link, Image | `window.prompt` URL; link rỗng = bỏ link |
| Khác | Clear formatting | `unsetAllMarks().clearNodes()` |

Phím tắt mặc định của Tiptap (`Mod` = Ctrl/Cmd): undo/redo, bold, italic, underline, link (Ctrl+K), v.v. Trạng thái active của nút lấy từ `useEditorState`.

Hành vi link: nếu con trỏ đang trong link → prompt với URL hiện tại (`extendMarkRange('link')`); nhập rỗng để bỏ link. Ảnh: `Image.configure({ allowBase64: false })`, chèn qua URL, `alt` để trống.

## 6. Styling

- Toàn bộ style nằm trong `PTE_CSS` (`styles.ts:1`), inject một lần bởi `ensurePteStyles()` với attribute `data-presto-editor="1"`.
- Class chính: `.pte-wrap`, `.pte-toolbar`, `.pte-sep`, `.pte-btn`, `.pte-btn.pte-on`, `.pte-btn.pte-glyph`, `.pte-btn.pte-head`, `.pte-body`; nội dung nằm trong `.pte-body .ProseMirror`.
- Màu sắc theo tông Polaris (`#005bd3`, `#e3e3e3`, `#303030`…), font Inter fallback system.
- Override: truyền `className` và viết CSS `.pte-wrap.my-context ...`; hoặc thay hẳn `PTE_CSS` nếu nhúng vào design system.
- Placeholder dùng `p.is-editor-empty:first-child::before` + `data-placeholder`.
- Chưa có CSS variables / dark mode; khi core hóa nên chuyển màu sang token.

## 7. Giới hạn hiện tại (cần biết trước khi core hóa)

- Chèn ảnh/link dùng `window.prompt`, chưa có upload, chưa có dialog.
- `alt` ảnh luôn rỗng; không có resize/caption.
- Không có table, màu chữ, align, checklist, markdown paste tùy biến.
- Không sanitize HTML ở client; **bắt buộc sanitize ở backend trước khi render công khai**.
- Toolbar label/title/prompt đang hardcode tiếng Việt.
- Không có prop cấu hình toolbar/extensions/i18n.
- Không render gì khi `editor` chưa sẵn sàng (`if (!editor) return null`) → nội dung không có trong HTML server-side đầu tiên.
- `onChange` bắn HTML đầy đủ mỗi keystroke; parent nên debounce nếu autosave.

## 8. Bảo mật & lưu trữ

- Output là HTML do Tiptap serialize, không phải markdown. Lưu nguyên chuỗi HTML (TEXT/LONGTEXT).
- Allowlist đề xuất khi sanitize server-side:
  `p, br, h2, h3, strong, b, em, i, u, s, strike, ul, ol, li, blockquote, pre, code, a[href], img[src|alt], hr`.
- Chặn `script`, `style`, event handler (`on*`), `javascript:`/`data:` URL trong `href`/`src` (base64 ảnh đã tắt ở editor nhưng vẫn phải chặn khi sanitize).
- Render ở storefront phải qua sanitizer (ví dụ `Kses`/`PostService::sanitize` nếu đi qua pipeline core) — không render raw input từ API admin.

## 9. Checklist đưa vào core

1. **Tách package**: copy nguyên `shared/rich-text-editor/` vào package UI của core, giữ entry export như `index.ts`.
2. **Khai báo dependency**: Tiptap vào `dependencies`/`peerDependencies` của package core; React là peer. Không để hai bản Tiptap/React trong cùng bundle.
3. **Đường import**: thay alias `@presto/editor` bằng import package core; Ecommerce module bỏ alias trong `vite.config.ts` sau khi chuyển.
4. **SSR**: giữ guard `typeof document === 'undefined'` trong `ensurePteStyles`; nếu core render server, dùng dynamic import hoặc client-only boundary cho editor. `RichTextEditor` trả `null` trước khi editor mount.
5. **i18n**: thay các chuỗi hardcode (`Nhập nội dung…`, title nút, prompt link/ảnh) bằng props hoặc i18n của core.
6. **Theme**: chuyển `PTE_CSS` sang token/design system; giữ khả năng override qua `className`.
7. **Mở rộng API** (khuyến nghị trước khi đóng băng API core):
   - `toolbar?: string[] | false` — chọn/bỏ nhóm nút.
   - `extensions?: Extensions` — thêm extension (table, color…).
   - `onImageUpload?: (file: File) => Promise<string>` — thay prompt URL.
   - `onLinkClick?: (href) => void` / dialog component.
   - `sanitize?: (html) => string` — hook trước khi gọi `onChange`.
   - `placeholder` cập nhật runtime (hiện chỉ có hiệu lực lúc mount).
8. **Test tối thiểu**:
   - Gõ text + toolbar bold/italic/underline/list/quote/code → `onChange` trả HTML đúng.
   - Nạp plain text nhiều dòng → hiển thị đúng xuống dòng, không mất nội dung.
   - `disabled` → không sửa được, toolbar không tác động.
   - Link: set/sửa/bỏ; ảnh: chèn URL, hiển thị `max-width: 100%`.
   - Không có lỗi console; `ensurePteStyles()` chỉ inject 1 thẻ style dù mount nhiều editor.
   - E2E selector: `.pte-wrap`, `.pte-toolbar .pte-btn[title="…"]`, `.pte-body .ProseMirror`.
9. **Rollout**: dữ liệu cũ dạng plain text vẫn đọc được nhờ `toEditorHtml`; khi lưu lần đầu sẽ thành HTML. Không cần migration dữ liệu, nhưng nên sanitize lại khi đọc/ghi.

## 10. Tham chiếu code

- Khởi tạo editor, sync `value`, `disabled`: `shared/rich-text-editor/RichTextEditor.tsx:158`
- Chuẩn hóa legacy: `shared/rich-text-editor/RichTextEditor.tsx:22`
- Toolbar + active state: `shared/rich-text-editor/RichTextEditor.tsx:185`, `:238`
- Link/Image prompt: `shared/rich-text-editor/RichTextEditor.tsx:209`, `:228`
- CSS + inject: `shared/rich-text-editor/styles.ts:1`, `:43`
- Ví dụ sử dụng: `modules/Ecommerce/src/components/pages/ProductsScreen.tsx:1021`
