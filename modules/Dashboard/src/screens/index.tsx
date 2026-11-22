import { lazy } from 'react';
import { registerScreen } from './registry';

// Core Dashboard screens (still in Dashboard module)
registerScreen(
  'overview',
  lazy(() => import('../components/pages/OverviewPage').then((m) => ({ default: m.OverviewPage }))),
);
registerScreen(
  'orders',
  lazy(() => import('../components/pages/ShopOrdersPage').then((m) => ({ default: m.ShopOrdersPage }))),
);
registerScreen(
  'order-detail',
  lazy(() => import('../components/pages/OrderDetailScreen').then((m) => ({ default: m.OrderDetailScreen }))),
);
registerScreen(
  'analytics',
  lazy(() => import('../components/pages/AnalyticsPage').then((m) => ({ default: m.AnalyticsPage }))),
);
registerScreen(
  'inventory',
  lazy(() => import('../components/pages/InventoryPage').then((m) => ({ default: m.InventoryPage }))),
);
registerScreen(
  'book-rental',
  lazy(() => import('../../../BookRental/src/components/pages/BookRentalPage').then((m) => ({ default: m.BookRentalPage }))),
);
// Media Library (kiểu WordPress) — menu item "Media → Library" trỏ tới screen `upload`.
registerScreen(
  'upload',
  lazy(() => import('../components/pages/MediaLibraryPage').then((m) => ({ default: m.MediaLibraryPage }))),
);
registerScreen(
  'media-new',
  lazy(() => import('../components/pages/MediaLibraryPage').then((m) => ({ default: m.MediaLibraryPage }))),
);
// MarketingPage is loaded dynamically in SellerCenterPage
registerScreen(
  'cache',
  lazy(() => import('../components/pages/CachePage').then((m) => ({ default: m.CachePage }))),
);

export { registerScreen, getScreenComponent, hasScreen } from './registry';
export { GenericScreen } from './GenericScreen';
