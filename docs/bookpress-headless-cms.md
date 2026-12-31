# BookPress Headless CMS (tích hợp bên thứ 3)

Tài liệu này áp dụng cho **BookPress site `bookowl` (id=2, OCU)** và là quy chuẩn endpoint công khai.

## Quy tắc domain (BẮT BUỘC)

- **Domain public chuẩn cho site OCU (`bookowl`, id=2):** `https://ocu.bookowl.org`
- Nginx/ứng dụng đã map `ocu.bookowl.org` -> tenant BookPress `/bookpress/bookowl`.
- **Dùng path public sạch (clean path) trên tenant domain**:
  - Headless CMS: `https://ocu.bookowl.org/api/headless/...`
  - BookPress site API: `https://ocu.bookowl.org/api/...` (cart/catalog/checkout/...)
  - Dashboard/site editor (trình duyệt): `https://ocu.bookowl.org/dashboard/...`
- **KHÔNG dùng path nội bộ** `/bookpress/{siteId}/...` hay `/bookpress/api/{siteId}/...` làm endpoint public cho bên thứ 3 (đây là shape routing nội bộ).
- **KHÔNG dùng `ocu.bookpress.org` trong tài liệu/ví dụ tích hợp** cho đến khi DNS + SSL của domain đó được trỏ về origin này và cert sẵn sàng. (Có thể tồn tại map nginx nội bộ, nhưng DNS public hiện chưa phải origin.)
- Endpoint global trên main host vẫn hoạt động cho Headless CMS: `https://bookowl.org/api/headless/...` (chỉ dùng khi thực sự cần global; tích hợp site OCU ưu tiên domain tenant `ocu.bookowl.org`).

## Headless CMS

- Base URL: `https://ocu.bookowl.org/api/headless`
- Auth header: `X-API-Key: <key>`
- Quyền ghi (POST/PUT/PATCH/DELETE) yêu cầu API key có scope phù hợp.
- Quyền đọc phụ thuộc resource (`public_read`); vẫn nên gửi key khi tích hợp server-to-server.

### Kiểm tra nhanh

```bash
# discovery
curl -sS https://ocu.bookowl.org/api/headless

# namespace ecommerce
curl -sS https://ocu.bookowl.org/api/headless/ecommerce

# list products
curl -sS "https://ocu.bookowl.org/api/headless/ecommerce/products?limit=20&offset=0"
```

## Sản phẩm (đọc)

- `GET /api/headless/ecommerce/products?limit=20&offset=0`
- `GET /api/headless/ecommerce/products/{external_id}`
- Query hỗ trợ: `limit`, `offset`, `q` (search), filter theo field qua query param.

Ví dụ:

```bash
curl -sS "https://ocu.bookowl.org/api/headless/ecommerce/products?limit=20&offset=0" \
  -H "X-API-Key: <HEADLESS_API_KEY>"
```

## Đơn hàng (đặt hàng / đọc)

- `POST /api/headless/ecommerce/orders` (tạo đơn, **bắt buộc** `X-API-Key` có scope `ecommerce:orders:write`)
- `GET /api/headless/ecommerce/orders?limit=20&offset=0` (đọc, scope `ecommerce:orders:read`)
- `GET /api/headless/ecommerce/orders/{external_id}`

Body mẫu tạo đơn (site OCU):

```json
{
  "external_id": "ORDER-UNIQUE-ID",
  "code": "ORDER-UNIQUE-ID",
  "status": "pending",
  "source": "ocu.bookowl.org",
  "total_amount": 1000,
  "customer_name": "Tên khách",
  "subsite_id": "bookowl",
  "store_id": "2",
  "business_id": "218756"
}
```

Ví dụ:

```bash
curl -sS -X POST "https://ocu.bookowl.org/api/headless/ecommerce/orders" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: <HEADLESS_API_KEY>" \
  -d '{
    "external_id":"ORDER-UNIQUE-ID",
    "code":"ORDER-UNIQUE-ID",
    "status":"pending",
    "source":"ocu.bookowl.org",
    "total_amount":1000,
    "customer_name":"Tên khách",
    "subsite_id":"bookowl",
    "store_id":"2",
    "business_id":"218756"
  }'
```

## Phân quyền / credential

- Tạo key Headless CMS (CLI): `php witals headless:key create --name="..." --scope="ecommerce:products:read,ecommerce:orders:read,ecommerce:orders:write"`
- Liệt kê/revoke: `php witals headless:key list` / `php witals headless:key revoke <id>`
- **Không commit key/token vào repo**. Lưu trong secret manager / biến môi trường phía bên thứ 3.
- Với BookPress owner-scoped site API (`/bookpress/api/{siteId}/...` nội bộ, public qua tenant `/api/...`), dùng Bearer token đăng nhập của owner/root khi thật sự cần; ưu tiên Headless API key scoped cho tích hợp machine-to-machine.

## Ghi chú vận hành

- Sau khi đổi code PHP: `systemctl restart bookowl-roadrunner`.
- Headless ecommerce đọc `business_id` từ `ECOMMERCE_HEADLESS_BUSINESS_ID` (fallback `NHANH_SYNC_BUSINESS_ID`).
- Nếu thêm domain tenant mới: cập nhật `config/domains.json` và chạy `bookowl-agents nginx-sync` (hoặc timer/service tương ứng), đảm bảo DNS+SSL trỏ về origin trước khi công bố.
