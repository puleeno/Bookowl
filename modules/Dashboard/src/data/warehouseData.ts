import { type WarehouseLocation, type OutboundDispatchSlip, type WarehouseTransferSlip, type ShopOrder, type InventoryBookItem } from '../types';

// ============================================================================
// 1. DANH SÁCH CÁC KHO HÀNG TRONG HỆ THỐNG HIỆU SÁCH BOOKOWL
// ============================================================================
export const BOOKSTORE_WAREHOUSES: WarehouseLocation[] = [
  {
    id: 'wh-hcm-main',
    code: 'WH-HCM-MAIN',
    name: 'Kho Tổng Miền Nam (Thủ Đức - TP.HCM)',
    type: 'central',
    typeName: 'Kho Tổng Trung Tâm (Main Hub)',
    address: 'Lô B2, Khu Công Nghệ Cao, TP. Thủ Đức, TP.HCM',
    city: 'TP.HCM',
    manager: 'Trần Văn Kho (Trưởng kho tổng)',
    phone: '0908 445 112',
    capacityMax: 60000,
    currentStock: 42500,
    priorityScore: 1,
    allowDirectFulfillment: true,
    supportsExpress2H: false,
    notes: 'Kho quy mô pallet xe tải, chuyên nhập trực tiếp từ NXB và xuất sỉ/lẻ toàn miền Nam & miền Trung.',
  },
  {
    id: 'wh-store-q1',
    code: 'WH-STORE-Q1',
    name: 'Kho Cửa Hàng Trưng Bày (Quận 1 - TP.HCM)',
    type: 'retail_store',
    typeName: 'Kho Cửa Hàng Bán Lẻ (Retail Store)',
    address: 'Số 45 Đường Hai Bà Trưng, Phường Bến Nghé, Quận 1, TP.HCM',
    city: 'TP.HCM',
    manager: 'Lê Thanh Mai (Quản lý cửa hàng)',
    phone: '0912 334 556',
    capacityMax: 6000,
    currentStock: 4800,
    priorityScore: 2,
    allowDirectFulfillment: true,
    supportsExpress2H: true,
    notes: 'Ưu tiên giữ sách phục vụ khách mua trực tiếp và xuất đơn giao hỏa tốc 2H nội thành TP.HCM.',
  },
  {
    id: 'wh-hn-hub',
    code: 'WH-HN-HUB',
    name: 'Kho Chi Nhánh Miền Bắc (Cầu Giấy - Hà Nội)',
    type: 'satellite_branch',
    typeName: 'Kho Chi Nhánh Vệ Tinh (Northern Branch)',
    address: 'Tầng 1, Tòa Nhà Tri Thức, Phố Duy Tân, Quận Cầu Giấy, Hà Nội',
    city: 'Hà Nội',
    manager: 'Vũ Đức Nam (Chi nhánh trưởng)',
    phone: '0934 889 001',
    capacityMax: 25000,
    currentStock: 18200,
    priorityScore: 1,
    allowDirectFulfillment: true,
    supportsExpress2H: true,
    notes: 'Phục vụ toàn bộ độc giả Hà Nội & các tỉnh phía Bắc, giảm 50% chi phí vận chuyển liên miền.',
  },
  {
    id: 'wh-rare-used',
    code: 'WH-RARE-USED',
    name: 'Kho Sách Cũ & Sưu Tầm Hiếm (Củ Chi - TP.HCM)',
    type: 'vintage_rare',
    typeName: 'Kho Sách Xưa, Hiếm & Đấu Giá (Rare & Vintage)',
    address: 'Khu Lưu Trữ Đặc Biệt, Tỉnh Lộ 8, Củ Chi, TP.HCM',
    city: 'TP.HCM',
    manager: 'Nguyễn Văn Cổ (Chuyên gia giám định sách)',
    phone: '0988 776 554',
    capacityMax: 15000,
    currentStock: 8900,
    priorityScore: 3,
    allowDirectFulfillment: true,
    supportsExpress2H: false,
    notes: 'Kiểm soát nhiệt độ & độ ẩm nghiêm ngặt, chuyên sách bản in đầu tiên, chữ ký tác giả và sách đấu giá.',
  },
  {
    id: 'wh-event-consignment',
    code: 'WH-FAIR-EVENT',
    name: 'Kho Gian Hàng Hội Sách (Hội Chợ & Ký Gửi)',
    type: 'consignment_fair',
    typeName: 'Kho Lưu Động Sự Kiện (Event & Consignment)',
    address: 'Gian A-18, Phố Đi Bộ Nguyễn Huệ, Quận 1, TP.HCM',
    city: 'TP.HCM',
    manager: 'Đoàn Thị Trang (Phụ trách hội chợ)',
    phone: '0909 112 889',
    capacityMax: 3000,
    currentStock: 2100,
    priorityScore: 4,
    allowDirectFulfillment: false,
    supportsExpress2H: false,
    notes: 'Hàng xuất tạm đi triển lãm hội sách mùa thu 2026, sẽ đối soát hoàn kho sau khi kết thúc sự kiện.',
  },
];

// ============================================================================
// 2. DANH SÁCH PHIẾU XUẤT KHO MẪU (OUTBOUND DISPATCH SLIPS - PXK)
// ============================================================================
export const INITIAL_OUTBOUND_SLIPS: OutboundDispatchSlip[] = [
  {
    id: 'pxk-1',
    slipCode: 'PXK-2026-10-091',
    type: 'sales_order',
    typeName: 'Xuất Bán Hàng (Đơn Đặt Hàng)',
    warehouseId: 'wh-hcm-main',
    warehouseName: 'Kho Tổng Miền Nam (Thủ Đức - TP.HCM)',
    targetDestination: 'Trần Minh Quân - Chung cư Sunrise City, Q.7, TP.HCM',
    linkedOrderId: 'ORD-BO-88412',
    carrier: 'BookOwl Giao Nhanh 2H',
    shippingCode: 'BO-EXPRESS-9921',
    dateCreated: '07/10/2026 - 11:22',
    dateDispatched: '07/10/2026 - 11:35',
    status: 'dispatched',
    dispatcherName: 'Trần Văn Kho',
    notes: 'Đã đóng gói hộp carton BookOwl chống sốc, bọc màng co bảo vệ bìa cứng sách Nhà Giả Kim.',
    items: [
      {
        bookId: 'inv-1',
        sku: 'BH-101',
        title: 'Nhà Giả Kim (Bản Đặc Biệt Bìa Cứng)',
        coverImage: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300',
        shelfLocation: 'Kệ A1-03',
        quantity: 1,
        price: 135000,
      },
      {
        bookId: 'inv-2',
        sku: 'BH-102',
        title: 'Cây Cam Ngọt Của Tôi',
        coverImage: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300',
        shelfLocation: 'Kệ A2-01',
        quantity: 1,
        price: 108000,
      },
    ],
    totalQuantity: 2,
    totalValue: 243000,
  },
  {
    id: 'pxk-2',
    slipCode: 'PXK-2026-10-092',
    type: 'sales_order',
    typeName: 'Xuất Bán Hàng (Đơn Đặt Hàng)',
    warehouseId: 'wh-hn-hub',
    warehouseName: 'Kho Chi Nhánh Miền Bắc (Cầu Giấy - Hà Nội)',
    targetDestination: 'Nguyễn Thị Ánh Tuyết - Hai Bà Trưng, Hoàn Kiếm, Hà Nội',
    linkedOrderId: 'ORD-BO-99105',
    carrier: 'Giao Hàng Nhanh (GHN)',
    shippingCode: 'GHN-BO-33108',
    dateCreated: '07/10/2026 - 09:56',
    dateDispatched: '07/10/2026 - 10:15',
    status: 'dispatched',
    dispatcherName: 'Vũ Đức Nam',
    notes: 'Xuất trực tiếp từ Kho Hà Nội Hub: Giảm 22.000đ cước vận chuyển liên miền, bưu tá lấy lúc 10h15.',
    items: [
      {
        bookId: 'inv-4',
        sku: 'BH-104',
        title: 'Tư Duy Nhanh Và Chậm',
        coverImage: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300',
        shelfLocation: 'Kệ B1-05 (Kho Hà Nội)',
        quantity: 1,
        price: 180000,
      },
    ],
    totalQuantity: 1,
    totalValue: 180000,
  },
  {
    id: 'pxk-3',
    slipCode: 'PXK-2026-10-093',
    type: 'warehouse_transfer',
    typeName: 'Xuất Điều Chuyển Liên Kho (Internal Transfer)',
    warehouseId: 'wh-hcm-main',
    warehouseName: 'Kho Tổng Miền Nam (Thủ Đức - TP.HCM)',
    targetDestination: 'Kho Cửa Hàng Trưng Bày (Quận 1 - TP.HCM)',
    carrier: 'Xe Tải Trung Chuyển Nội Bộ #51D-8921',
    dateCreated: '06/10/2026 - 14:00',
    dateDispatched: '06/10/2026 - 15:30',
    status: 'dispatched',
    dispatcherName: 'Nguyễn Văn Trọng',
    notes: 'Điều chuyển bổ sung sách best-seller từ Kho Tổng về quầy kệ trưng bày Cửa hàng Quận 1.',
    items: [
      {
        bookId: 'inv-1',
        sku: 'BH-101',
        title: 'Nhà Giả Kim (Bản Đặc Biệt Bìa Cứng)',
        coverImage: 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300',
        shelfLocation: 'Pallet Lô 01',
        quantity: 20,
        price: 135000,
      },
      {
        bookId: 'inv-3',
        sku: 'BH-103',
        title: 'Đắc Nhân Tâm (Khổ Lớn)',
        coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
        shelfLocation: 'Pallet Lô 02',
        quantity: 30,
        price: 89000,
      },
    ],
    totalQuantity: 50,
    totalValue: 5370000,
  },
  {
    id: 'pxk-4',
    slipCode: 'PXK-2026-10-094',
    type: 'sales_order',
    typeName: 'Xuất Bán Hàng (Hỏa Tốc 2H)',
    warehouseId: 'wh-store-q1',
    warehouseName: 'Kho Cửa Hàng Trưng Bày (Quận 1 - TP.HCM)',
    targetDestination: 'Hoàng Yến - Đường Sách Nguyễn Văn Bình, Q.1, TP.HCM',
    linkedOrderId: 'ORD-BP-55291',
    carrier: 'AhaMove Siêu Tốc 2H',
    shippingCode: 'AHA-Q1-9981',
    dateCreated: '07/10/2026 - 10:45',
    status: 'packing',
    dispatcherName: 'Lê Thanh Mai',
    notes: 'Khách ở Đường Sách Quận 1 sát bên: Xuất ngay từ Kho Cửa hàng Q1 giao trong 30 phút.',
    items: [
      {
        bookId: 'inv-5',
        sku: 'BH-105',
        title: 'Đại Dương Đen - Những Câu Chuyện Về Trầm Cảm',
        coverImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
        shelfLocation: 'Kệ Bán Chạy Tầng 1',
        quantity: 1,
        price: 125000,
      },
    ],
    totalQuantity: 1,
    totalValue: 125000,
  },
];

// ============================================================================
// 3. DANH SÁCH PHIẾU ĐIỀU CHUYỂN KHO NỘI BỘ (WAREHOUSE TRANSFERS)
// ============================================================================
export const INITIAL_WAREHOUSE_TRANSFERS: WarehouseTransferSlip[] = [
  {
    id: 'dck-1',
    transferCode: 'DCK-2026-10-015',
    sourceWarehouseId: 'wh-hcm-main',
    sourceWarehouseName: 'Kho Tổng Miền Nam (Thủ Đức - TP.HCM)',
    targetWarehouseId: 'wh-store-q1',
    targetWarehouseName: 'Kho Cửa Hàng Trưng Bày (Quận 1 - TP.HCM)',
    dateCreated: '06/10/2026 - 14:00',
    dateCompleted: '06/10/2026 - 16:30',
    status: 'received',
    reason: 'refill_retail_store',
    reasonText: 'Tiếp tế sách bán chạy cho cửa hàng trưng bày Quận 1',
    transporter: 'Xe bán tải nội bộ 51D-8921 (Tài xế Nguyễn Văn Trọng)',
    items: [
      {
        bookId: 'inv-1',
        sku: 'BH-101',
        title: 'Nhà Giả Kim (Bản Đặc Biệt Bìa Cứng)',
        quantity: 20,
        sourceShelf: 'Pallet Lô 01',
        targetShelf: 'Kệ A1 Trưng Bày',
      },
      {
        bookId: 'inv-3',
        sku: 'BH-103',
        title: 'Đắc Nhân Tâm (Khổ Lớn)',
        quantity: 30,
        sourceShelf: 'Pallet Lô 02',
        targetShelf: 'Kệ Sách Kỹ Năng',
      },
    ],
    totalQuantity: 50,
    notes: 'Đã nhận đủ 50 cuốn, sách nguyên vẹn màng co, đã nhập vào kệ bán lẻ.',
  },
  {
    id: 'dck-2',
    transferCode: 'DCK-2026-10-016',
    sourceWarehouseId: 'wh-hcm-main',
    sourceWarehouseName: 'Kho Tổng Miền Nam (Thủ Đức - TP.HCM)',
    targetWarehouseId: 'wh-event-consignment',
    targetWarehouseName: 'Kho Gian Hàng Hội Sách (Hội Chợ & Ký Gửi)',
    dateCreated: '05/10/2026 - 08:30',
    status: 'in_transit',
    reason: 'fair_exhibition',
    reasonText: 'Xuất hàng tạm phục vụ Hội Sách Mùa Thu 2026 tại Công Viên Lê Văn Tám',
    transporter: 'Xe tải trung chuyển 51C-4458',
    items: [
      {
        bookId: 'inv-2',
        sku: 'BH-102',
        title: 'Cây Cam Ngọt Của Tôi',
        quantity: 100,
        sourceShelf: 'Kệ A2-01',
        targetShelf: 'Gian Hàng A-18',
      },
    ],
    totalQuantity: 100,
    notes: 'Xuất tạm ký gửi gian hàng. Sau khi bế mạc hội sách sẽ kiểm kê hoàn kho số còn lại.',
  },
];

// ============================================================================
// 4. THUẬT TOÁN TÍNH TOÁN XUẤT KHO THÔNG MINH (SMART MULTI-WAREHOUSE ROUTING)
// ============================================================================
export interface RoutingResult {
  recommendedWarehouse: WarehouseLocation;
  matchScore: number;
  matchReason: string;
  isInStockFull: boolean;
  missingItems: { title: string; requested: number; available: number }[];
  warehouseStockBreakdown: {
    warehouse: WarehouseLocation;
    availableCount: number;
    isFullMatch: boolean;
    missingCount: number;
    matchScore: number;
    reasonText: string;
  }[];
  savingsNote?: string;
  isExpressMatched?: boolean;
}

/**
 * Thuật toán tính toán kho xuất tối ưu cho từng đơn hàng sách:
 * 1. Phân tích địa chỉ nhận hàng (Miền Nam, Miền Bắc, Miền Trung, Hỏa tốc nội thành).
 * 2. Đối soát tồn kho thực tế từng mặt hàng trên cả 5 kho.
 * 3. Chấm điểm ma trận (Khoảng cách + Tồn kho đầy đủ 100% trong 1 kiện + Quy tắc ưu tiên kho).
 */
export function calculateOptimalWarehouseRouting(
  order: ShopOrder,
  inventoryList: InventoryBookItem[],
  warehouses: WarehouseLocation[] = BOOKSTORE_WAREHOUSES
): RoutingResult {
  const addressLower = (order.customer.address || '').toLowerCase();
  const notesLower = (order.notes || '').toLowerCase();
  const carrierLower = (order.shippingCarrier || '').toLowerCase();

  // Kiểm tra đơn hỏa tốc (2H / Now / Grab / Lấy liền)
  const isExpressRequested =
    carrierLower.includes('2h') ||
    carrierLower.includes('hỏa tốc') ||
    carrierLower.includes('siêu tốc') ||
    notesLower.includes('giao gấp') ||
    notesLower.includes('hỏa tốc');

  // Nhận diện vùng miền địa lý của khách hàng
  const isNorthernCustomer =
    addressLower.includes('hà nội') ||
    addressLower.includes('bắc ninh') ||
    addressLower.includes('hải phòng') ||
    addressLower.includes('quảng ninh') ||
    addressLower.includes('hưng yên') ||
    addressLower.includes('vĩnh phúc') ||
    addressLower.includes('nam định') ||
    addressLower.includes('thái nguyên');

  const isHcmCentral =
    addressLower.includes('quận 1') ||
    addressLower.includes('quận 3') ||
    addressLower.includes('quận 4') ||
    addressLower.includes('quận 5') ||
    addressLower.includes('quận 10') ||
    addressLower.includes('bình thạnh') ||
    addressLower.includes('phú nhuận');

  const isSouthernCustomer =
    !isNorthernCustomer &&
    (addressLower.includes('hồ chí minh') ||
      addressLower.includes('tp.hcm') ||
      addressLower.includes('bình dương') ||
      addressLower.includes('đồng nai') ||
      addressLower.includes('thủ đức') ||
      addressLower.includes('cần thơ') ||
      addressLower.includes('long an') ||
      addressLower.includes('bà rịa') ||
      addressLower.includes('vũng tàu'));

  // Kiểm tra tồn kho của từng kho cho các cuốn sách trong đơn
  const breakdown = warehouses
    .filter((wh) => wh.allowDirectFulfillment)
    .map((wh) => {
      let matchScore = 0;
      let missingCount = 0;
      const missingDetails: { title: string; requested: number; available: number }[] = [];
      let totalAvailableForOrder = 0;

      for (const orderItem of order.items) {
        // Tìm cuốn sách trong danh sách tồn kho
        const bookInStock = inventoryList.find(
          (b) =>
            b.id === orderItem.id ||
            b.title.toLowerCase().trim() === orderItem.title.toLowerCase().trim()
        );

        let whAvailable = 0;
        if (bookInStock) {
          if (bookInStock.warehouseStock && bookInStock.warehouseStock.length > 0) {
            const whDist = bookInStock.warehouseStock.find((w) => w.warehouseId === wh.id);
            whAvailable = whDist ? whDist.availableStock : 0;
          } else {
            // Phân bổ ước lượng mặc định nếu chưa gán mảng:
            // Kho tổng = 60%, Kho HN = 25%, Kho Q1 = 15%
            const total = bookInStock.stock || 20;
            if (wh.id === 'wh-hcm-main') whAvailable = Math.floor(total * 0.6);
            else if (wh.id === 'wh-hn-hub') whAvailable = Math.floor(total * 0.25);
            else if (wh.id === 'wh-store-q1') whAvailable = Math.floor(total * 0.15);
            else whAvailable = 2;
          }
        } else {
          whAvailable = 10; // Fallback an toàn
        }

        if (whAvailable >= orderItem.quantity) {
          totalAvailableForOrder += orderItem.quantity;
        } else {
          missingCount += orderItem.quantity - whAvailable;
          missingDetails.push({
            title: orderItem.title,
            requested: orderItem.quantity,
            available: whAvailable,
          });
        }
      }

      const isFullMatch = missingCount === 0;

      // 1. Điểm Tồn Kho Đầy Đủ (40 điểm)
      if (isFullMatch) {
        matchScore += 40;
      } else {
        matchScore -= missingCount * 15;
      }

      // 2. Điểm Vị Trí Địa Lý & Khoảng Cách (40 điểm)
      let reasonText = '';
      if (isExpressRequested) {
        if (wh.supportsExpress2H && (isHcmCentral || isSouthernCustomer)) {
          matchScore += 50;
          reasonText = 'Hỗ trợ giao hỏa tốc 2H gần khách';
        } else if (wh.id === 'wh-hn-hub' && isNorthernCustomer) {
          matchScore += 45;
          reasonText = 'Hỗ trợ giao nhanh nội thành Hà Nội';
        }
      } else if (isNorthernCustomer) {
        if (wh.id === 'wh-hn-hub') {
          matchScore += 45;
          reasonText = 'Cùng khu vực Miền Bắc - Tiết kiệm 20k ship liên miền, giao nhanh 24h';
        } else {
          matchScore -= 10;
          reasonText = 'Kho ở Miền Nam - Phải vận chuyển liên miền mất 2-3 ngày';
        }
      } else if (isSouthernCustomer || isHcmCentral) {
        if (wh.id === 'wh-hcm-main') {
          matchScore += 35;
          reasonText = 'Kho Tổng Miền Nam - Đủ số lượng lớn, bảo tồn sách trưng bày cửa hàng';
        } else if (wh.id === 'wh-store-q1' && isHcmCentral) {
          matchScore += 38;
          reasonText = 'Kho Cửa Hàng Quận 1 - Sát địa chỉ khách, có thể giao ngay';
        } else if (wh.id === 'wh-hn-hub') {
          matchScore -= 15;
          reasonText = 'Kho Miền Bắc - Không tối ưu cho khách ở Miền Nam';
        }
      } else {
        // Khách tỉnh khác/toàn quốc
        if (wh.type === 'central') {
          matchScore += 25;
          reasonText = 'Kho Tổng Trung Tâm - Hub trung chuyển lớn nhất';
        }
      }

      // 3. Điểm Ưu Tiên Quy Tắc Kho (Priority Rule: Kho tổng > Kho cửa hàng đối với đơn thường)
      if (!isExpressRequested && wh.id === 'wh-hcm-main' && isFullMatch) {
        matchScore += 10;
      }

      return {
        warehouse: wh,
        availableCount: totalAvailableForOrder,
        isFullMatch,
        missingCount,
        matchScore,
        reasonText,
      };
    });

  // Sắp xếp theo điểm số từ cao xuống thấp
  breakdown.sort((a, b) => b.matchScore - a.matchScore);

  const bestOption = breakdown[0] || {
    warehouse: warehouses[0],
    isFullMatch: true,
    missingCount: 0,
    matchScore: 80,
    reasonText: 'Kho mặc định hệ thống',
  };

  // Tính toán ghi chú lợi ích (savings note)
  let savingsNote = '';
  if (isNorthernCustomer && bestOption.warehouse.id === 'wh-hn-hub') {
    savingsNote = '⚡ Tiết kiệm 22.000đ cước bưu điện liên miền và rút ngắn 1.5 ngày giao hàng.';
  } else if (isExpressRequested && bestOption.warehouse.supportsExpress2H) {
    savingsNote = '🚀 Đáp ứng cam kết giao hỏa tốc 2H qua shipper công nghệ nội thành.';
  } else if (bestOption.isFullMatch) {
    savingsNote = '📦 Xuất trọn gói 1 kiện đơn (Single Shipment) - Không phát sinh chi phí tách kiện.';
  }

  return {
    recommendedWarehouse: bestOption.warehouse,
    matchScore: bestOption.matchScore,
    matchReason: bestOption.reasonText || 'Kho đáp ứng tối ưu về tồn kho và khoảng cách giao hàng.',
    isInStockFull: bestOption.isFullMatch,
    missingItems: [],
    warehouseStockBreakdown: breakdown,
    savingsNote,
    isExpressMatched: isExpressRequested && bestOption.warehouse.supportsExpress2H,
  };
}

/**
 * Tạo phiếu xuất kho (PXK) tự động từ đơn hàng
 */
export function createOutboundSlipFromOrder(
  order: ShopOrder,
  warehouse: WarehouseLocation,
  dispatcherName: string = 'Thủ Kho Trực Ban',
  carrierOverride?: string
): OutboundDispatchSlip {
  const timestamp = new Date();
  const dateFormatted = `${timestamp.getDate().toString().padStart(2, '0')}/${(timestamp.getMonth() + 1).toString().padStart(2, '0')}/${timestamp.getFullYear()} - ${timestamp.getHours().toString().padStart(2, '0')}:${timestamp.getMinutes().toString().padStart(2, '0')}`;
  const slipCode = `PXK-${timestamp.getFullYear()}-${(timestamp.getMonth() + 1).toString().padStart(2, '0')}-${Math.floor(100 + Math.random() * 900)}`;
  
  const items = order.items.map((it, idx) => ({
    bookId: it.id || `item-${idx}`,
    sku: `SKU-${it.id?.substring(0, 6).toUpperCase() || 'BK01'}`,
    title: it.title,
    coverImage: it.image,
    shelfLocation: warehouse.id === 'wh-store-q1' ? 'Kệ Bán Lẻ Q1' : warehouse.id === 'wh-hn-hub' ? 'Kệ HN-Hub' : 'Kệ Kho Tổng A1',
    quantity: it.quantity,
    price: it.price,
  }));

  const totalQuantity = items.reduce((acc, it) => acc + it.quantity, 0);
  const totalValue = items.reduce((acc, it) => acc + it.price * it.quantity, 0);

  return {
    id: `pxk-gen-${Date.now()}`,
    slipCode,
    type: 'sales_order',
    typeName: 'Xuất Bán Hàng (Đơn Đặt Hàng)',
    warehouseId: warehouse.id,
    warehouseName: warehouse.name,
    targetDestination: `${order.customer.name} - ${order.customer.address}`,
    linkedOrderId: order.id,
    carrier: carrierOverride || order.shippingCarrier || (warehouse.supportsExpress2H ? 'BookOwl Giao Nhanh 2H' : 'Giao Hàng Nhanh (GHN)'),
    shippingCode: order.shippingCode || `SHIP-VN-${Math.floor(100000 + Math.random() * 900000)}`,
    dateCreated: dateFormatted,
    dateDispatched: dateFormatted,
    status: 'dispatched',
    items,
    totalQuantity,
    totalValue,
    dispatcherName,
    notes: `Xuất kho tự động cho đơn ${order.id}. ${warehouse.name}.`,
  };
}

