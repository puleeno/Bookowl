import { lazy } from 'react';
import { registerScreen } from './registry';

// Core screens
registerScreen(
  'overview',
  lazy(() => import('../components/pages/OverviewPage').then((m) => ({ default: m.OverviewPage }))),
);
registerScreen(
  'orders',
  lazy(() => import('../components/pages/OrdersPage').then((m) => ({ default: m.OrdersPage }))),
);
registerScreen(
  'inventory',
  lazy(() => import('../components/pages/InventoryPage').then((m) => ({ default: m.InventoryPage }))),
);
registerScreen(
  'messages',
  lazy(() => import('../components/pages/MessagesPage').then((m) => ({ default: m.MessagesPage }))),
);
registerScreen(
  'analytics',
  lazy(() => import('../components/pages/AnalyticsPage').then((m) => ({ default: m.AnalyticsPage }))),
);

// Suppliers / Organization module screens
registerScreen(
  'suppliers',
  lazy(() => import('../components/pages/SuppliersScreen').then((m) => ({ default: m.default }))),
);
registerScreen(
  'depots',
  lazy(() => import('../components/pages/DepotsScreen').then((m) => ({ default: m.default }))),
);
registerScreen(
  'departments',
  lazy(() => import('../components/pages/DepartmentsScreen').then((m) => ({ default: m.default }))),
);
registerScreen(
  'users',
  lazy(() => import('../components/pages/UsersScreen').then((m) => ({ default: m.default }))),
);

// Ecommerce module screens
registerScreen(
  'products',
  lazy(() => import('../components/pages/ProductsScreen').then((m) => ({ default: m.default }))),
);
registerScreen(
  'customers',
  lazy(() => import('../components/pages/CustomersScreen').then((m) => ({ default: m.default }))),
);
registerScreen(
  'bills',
  lazy(() => import('../components/pages/BillsScreen').then((m) => ({ default: m.default }))),
);
registerScreen(
  'inventory-movements',
  lazy(() => import('../components/pages/InventoryScreen').then((m) => ({ default: m.default }))),
);

// Marketing Campaign screens
registerScreen(
  'promotions',
  lazy(() => import('../components/pages/PromotionsScreen').then((m) => ({ default: m.default }))),
);

// Accounting screens
registerScreen(
  'accounting',
  lazy(() => import('../components/pages/AccountingScreen').then((m) => ({ default: m.default }))),
);

// Zalo Business screens
registerScreen(
  'zalo',
  lazy(() => import('../components/pages/ZaloScreen').then((m) => ({ default: m.default }))),
);

// Ecom screens
registerScreen(
  'ecom',
  lazy(() => import('../components/pages/EcomScreen').then((m) => ({ default: m.default }))),
);

// Invoices
registerScreen(
  'invoices',
  lazy(() => import('../components/pages/InvoicesScreen').then((m) => ({ default: m.default }))),
);

// Book Catalog
registerScreen(
  'books',
  lazy(() => import('../components/pages/BookCatalogScreen').then((m) => ({ default: m.default }))),
);

export { registerScreen, getScreenComponent, hasScreen } from './registry';
export { GenericScreen } from './GenericScreen';