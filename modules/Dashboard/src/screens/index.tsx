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
// MarketingPage is loaded dynamically in SellerCenterPage
registerScreen(
  'cache',
  lazy(() => import('../components/pages/CachePage').then((m) => ({ default: m.CachePage }))),
);

export { registerScreen, getScreenComponent, hasScreen } from './registry';
export { GenericScreen } from './GenericScreen';
