import React, { useState, useMemo } from 'react';
import { TrendingUp, DollarSign, ShoppingBag, Zap, AlertTriangle, ArrowRight, BarChart2, Calendar, RefreshCw, Sliders, Globe, Sparkles, Percent, FileSpreadsheet, Award, BookOpen, Cpu, Activity } from 'lucide-react';
import { type ShopOrder, type InventoryBookItem } from '../../types';
import { INITIAL_SHOP_ORDERS } from '../../data/ordersData';
import { INITIAL_INVENTORY_ITEMS } from '../../data/inventoryData';

interface BusinessPerformanceAnalyticsProps {
  orders: ShopOrder[];
  inventoryList: InventoryBookItem[];
  onNavigateToTab?: (tab: any) => void;
  onToast: (msg: string) => void;
}

// Time periods available
type TimeRange = 'today' | '7days' | '30days' | 'this_quarter';

export const BusinessPerformanceAnalytics: React.FC<BusinessPerformanceAnalyticsProps> = ({
  inventoryList,
  onNavigateToTab,
  onToast,
}) => {
  // Main Sub-Tab: 'business' (Kinh doanh) | 'funnel' (Phễu chuyển đổi) | 'web_vitals' (Tối ưu website & tốc độ)
  const [activeSubTab, setActiveSubTab] = useState<'business' | 'funnel' | 'web_vitals'>('business');
  const [timeRange, setTimeRange] = useState<TimeRange>('30days');

  // Website Optimization Toggles (Interactive Levers)
  const [optWebpImages, setOptWebpImages] = useState(true);
  const [optInstantCheckout, setOptInstantCheckout] = useState(true);
  const [optFreeShipProgress, setOptFreeShipProgress] = useState(true);
  const [optCartRecovery, setOptCartRecovery] = useState(true);
  const [optAiCrossSell, setOptAiCrossSell] = useState(false);
  const [optCdnCache, setOptCdnCache] = useState(true);

  // Speed Audit Test State
  const [isAuditing, setIsAuditing] = useState(false);
  const [auditTimestamp, setAuditTimestamp] = useState('Vừa xong (07/10/2026 11:42)');
  const [lighthouseScore, setLighthouseScore] = useState(98);

  // Dynamic Multiplier based on TimeRange
  const rangeMultiplier = useMemo(() => {
    switch (timeRange) {
      case 'today':
        return 0.08;
      case '7days':
        return 0.28;
      case '30days':
        return 1;
      case 'this_quarter':
        return 2.75;
      default:
        return 1;
    }
  }, [timeRange]);

  // Calculated Core Business Metrics
  const metrics = useMemo(() => {
    const baseRevenue = 84520000 * rangeMultiplier;
    const baseOrders = Math.round(428 * rangeMultiplier);
    const completedOrders = Math.round(baseOrders * 0.94);
    const aov = baseOrders > 0 ? Math.round(baseRevenue / baseOrders) : 197500;
    const grossProfit = Math.round(baseRevenue * 0.38);
    const visitors = Math.round(24850 * rangeMultiplier);
    const conversionRate = (baseOrders / (visitors || 1)) * 100;

    return {
      revenue: baseRevenue,
      grossProfit,
      ordersCount: baseOrders,
      completedOrders,
      aov,
      visitors,
      conversionRate: Number(conversionRate.toFixed(2)),
    };
  }, [rangeMultiplier]);

  // Daily Chart Trend Mock Data
  const trendData = useMemo(() => {
    return [
      { day: 'T2 (01/10)', gmv: 2450000, orders: 14, visitors: 820 },
      { day: 'T3 (02/10)', gmv: 3120000, orders: 18, visitors: 940 },
      { day: 'T4 (03/10)', gmv: 2890000, orders: 16, visitors: 890 },
      { day: 'T5 (04/10)', gmv: 3650000, orders: 21, visitors: 1050 },
      { day: 'T6 (05/10)', gmv: 4200000, orders: 25, visitors: 1220 },
      { day: 'T7 (06/10)', gmv: 5400000, orders: 32, visitors: 1540 },
      { day: 'CN (07/10)', gmv: 4950000, orders: 29, visitors: 1410 },
    ];
  }, []);

  // Top Channels Data
  const channelsData = useMemo(() => {
    return [
      {
        channel: 'BookOwl Sàn Native',
        share: 42,
        revenue: Math.round(metrics.revenue * 0.42),
        cr: '6.2%',
        aov: '185.000đ',
        growth: '+14.2%',
        color: 'bg-blue-600',
      },
      {
        channel: 'BookPress Web Riêng (Custom Domain)',
        share: 30,
        revenue: Math.round(metrics.revenue * 0.3),
        cr: '8.4%',
        aov: '242.000đ',
        growth: '+28.6%',
        color: 'bg-emerald-600',
      },
      {
        channel: 'Chốt Đơn Tin Nhắn SNS (FB/Zalo/IG)',
        share: 18,
        revenue: Math.round(metrics.revenue * 0.18),
        cr: '11.5%',
        aov: '176.000đ',
        growth: '+9.4%',
        color: 'bg-indigo-600',
      },
      {
        channel: 'Kênh Liên Kết Sàn Ngoài (Shopee/TikTok)',
        share: 10,
        revenue: Math.round(metrics.revenue * 0.1),
        cr: '4.1%',
        aov: '165.000đ',
        growth: '+5.1%',
        color: 'bg-amber-600',
      },
    ];
  }, [metrics.revenue]);

  // Conversion Funnel 5 Stages
  const funnelStages = useMemo(() => {
    const v = metrics.visitors;
    const cart = Math.round(v * 0.185);
    const checkout = Math.round(cart * 0.54);
    const placed = Math.round(checkout * 0.68);
    const paid = Math.round(placed * 0.94);

    return [
      {
        step: 1,
        name: '1. Khách Xem Sách / Ghé Gian Hàng',
        count: v,
        unit: 'lượt xem',
        stepCr: '100%',
        dropoff: '0%',
        color: 'bg-slate-700',
      },
      {
        step: 2,
        name: '2. Thêm Vào Giỏ / Nhấn Mua Ngay',
        count: cart,
        unit: 'lần thêm',
        stepCr: '18.5%',
        dropoff: '81.5% chưa quyết định',
        color: 'bg-blue-600',
      },
      {
        step: 3,
        name: '3. Khởi Tạo Thanh Toán & Nhập Địa Chỉ',
        count: checkout,
        unit: 'phiên checkout',
        stepCr: '54.0%',
        dropoff: '46.0% rớt do phí vận chuyển',
        color: 'bg-indigo-600',
      },
      {
        step: 4,
        name: '4. Xác Nhận Chốt Đơn Hàng (COD / Banking)',
        count: placed,
        unit: 'đơn đã đặt',
        stepCr: '68.0%',
        dropoff: '32.0% phân vân thanh toán',
        color: 'bg-amber-600',
      },
      {
        step: 5,
        name: '5. Giao Hàng Thành Công & Quyết Toán',
        count: paid,
        unit: 'đơn giao xong',
        stepCr: '94.0%',
        dropoff: '6.0% hoàn/hủy',
        color: 'bg-emerald-600',
      },
    ];
  }, [metrics.visitors]);

  // Trigger Live Web Audit
  const handleRunAudit = () => {
    setIsAuditing(true);
    setTimeout(() => {
      setIsAuditing(false);
      setLighthouseScore(Math.floor(97 + Math.random() * 3));
      setAuditTimestamp(
        new Date().toLocaleString('vi-VN', {
          hour: '2-digit',
          minute: '2-digit',
          day: '2-digit',
          month: '2-digit',
          year: 'numeric',
        })
      );
      onToast('Đã kiểm tra xong tốc độ website BookPress & Storefront! Hiệu năng đạt 98/100.');
    }, 1200);
  };

  return (
    <div className="space-y-4 max-w-7xl mx-auto animate-in fade-in duration-200">
      {/* =========================================================================
          TOP HEADER & SUB-TABS NAVIGATION
         ========================================================================= */}
      <div className="bg-white p-3 sm:p-4 rounded-2xl border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
          <div className="flex items-center gap-2">
            <div className="p-2 rounded-xl bg-blue-50 text-blue-600">
              <BarChart2 className="w-5 h-5" />
            </div>
            <div>
              <h2 className="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-1.5">
                <span>Trung Tâm Phân Tích Hiệu Suất & Tối Ưu Chuyển Đổi</span>
                <span className="text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full">
                  Realtime BI
                </span>
              </h2>
              <p className="text-xs text-slate-500">
                Theo dõi tăng trưởng doanh số, phân tích rớt phễu mua sách và tối ưu tốc độ tải trang.
              </p>
            </div>
          </div>
        </div>

        {/* Time range selector */}
        <div className="flex items-center gap-1.5 self-start md:self-auto bg-slate-100 p-1 rounded-xl border border-slate-200/80">
          <Calendar className="w-3.5 h-3.5 text-slate-400 ml-1.5" />
          {[
            { id: 'today', label: 'Hôm Nay' },
            { id: '7days', label: '7 Ngày' },
            { id: '30days', label: '30 Ngày' },
            { id: 'this_quarter', label: 'Quý Này' },
          ].map((item) => (
            <button
              key={item.id}
              onClick={() => {
                setTimeRange(item.id as TimeRange);
                onToast(`Đã lọc dữ liệu theo: ${item.label}`);
              }}
              className={`px-2.5 py-1 text-xs font-bold rounded-lg transition-all cursor-pointer ${
                timeRange === item.id
                  ? 'bg-white text-slate-900 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              {item.label}
            </button>
          ))}
        </div>
      </div>

      {/* 3 SPECIALIZED SUB-TABS */}
      <div className="bg-white p-1.5 rounded-2xl border border-slate-200 shadow-2xs flex items-center gap-1 overflow-x-auto no-scrollbar">
        <button
          onClick={() => setActiveSubTab('business')}
          className={`flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap ${
            activeSubTab === 'business'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-slate-600 hover:bg-slate-100'
          }`}
        >
          <TrendingUp className="w-4 h-4" />
          <span>1. Hiệu Suất Kinh Doanh & Doanh Thu</span>
        </button>

        <button
          onClick={() => setActiveSubTab('funnel')}
          className={`flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap ${
            activeSubTab === 'funnel'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-slate-600 hover:bg-slate-100'
          }`}
        >
          <Percent className="w-4 h-4 text-amber-400" />
          <span>2. Phễu Chuyển Đổi & Điểm Rớt Khách</span>
          <span className="text-[9.5px] px-1.5 py-0.2 rounded-full font-black bg-amber-400 text-slate-900">
            {metrics.conversionRate}% CR
          </span>
        </button>

        <button
          onClick={() => setActiveSubTab('web_vitals')}
          className={`flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap ${
            activeSubTab === 'web_vitals'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'text-slate-600 hover:bg-slate-100'
          }`}
        >
          <Zap className="w-4 h-4 text-emerald-400" />
          <span>3. Tối Ưu Tốc Độ & Core Web Vitals</span>
          <span className="text-[9.5px] px-1.5 py-0.2 rounded-full font-black bg-emerald-500 text-white">
            {lighthouseScore}/100
          </span>
        </button>
      </div>

      {/* =========================================================================
          SUB-TAB 1: HIỆU SUẤT KINH DOANH (BUSINESS METRICS & MULTI-CHANNEL REVENUE)
         ========================================================================= */}
      {activeSubTab === 'business' && (
        <div className="space-y-4 animate-in fade-in duration-200">
          {/* Top 4 KPI Cards */}
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
            {/* Card 1: Doanh thu */}
            <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-1 relative overflow-hidden">
              <div className="flex items-center justify-between text-slate-500">
                <span className="text-xs font-bold">Tổng Doanh Thu (GMV)</span>
                <div className="p-2 rounded-xl bg-blue-50 text-blue-600">
                  <DollarSign className="w-4 h-4" />
                </div>
              </div>
              <p className="text-xl sm:text-2xl font-black text-slate-900 tabular-nums">
                {(metrics.revenue / 1000000).toFixed(1)} Triệu đ
              </p>
              <div className="flex items-center gap-1.5 text-xs text-emerald-600 font-bold">
                <TrendingUp className="w-3.5 h-3.5" />
                <span>+18.4%</span>
                <span className="text-[10px] text-slate-400 font-normal">so với kỳ trước</span>
              </div>
              <div className="absolute top-0 right-0 w-24 h-24 bg-blue-500/5 rounded-full blur-2xl pointer-events-none" />
            </div>

            {/* Card 2: Lợi nhuận gộp */}
            <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-1 relative overflow-hidden">
              <div className="flex items-center justify-between text-slate-500">
                <span className="text-xs font-bold">Lợi Nhuận Ước Tính</span>
                <div className="p-2 rounded-xl bg-emerald-50 text-emerald-600">
                  <Award className="w-4 h-4" />
                </div>
              </div>
              <p className="text-xl sm:text-2xl font-black text-emerald-700 tabular-nums">
                {(metrics.grossProfit / 1000000).toFixed(1)} Triệu đ
              </p>
              <p className="text-[10px] text-slate-500 font-medium">
                Biên lợi nhuận gộp: <strong className="text-slate-800">38.0%</strong>
              </p>
            </div>

            {/* Card 3: Số đơn hàng */}
            <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-1 relative overflow-hidden">
              <div className="flex items-center justify-between text-slate-500">
                <span className="text-xs font-bold">Đơn Hàng Thành Công</span>
                <div className="p-2 rounded-xl bg-indigo-50 text-indigo-600">
                  <ShoppingBag className="w-4 h-4" />
                </div>
              </div>
              <p className="text-xl sm:text-2xl font-black text-slate-900 tabular-nums">
                {metrics.completedOrders.toLocaleString('vi-VN')} đơn
              </p>
              <div className="flex items-center gap-1 text-xs text-emerald-600 font-bold">
                <TrendingUp className="w-3.5 h-3.5" />
                <span>+12.5%</span>
                <span className="text-[10px] text-slate-400 font-normal">tỷ lệ giao đạt 94%</span>
              </div>
            </div>

            {/* Card 4: Giá trị trung bình đơn AOV */}
            <div className="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-1 relative overflow-hidden">
              <div className="flex items-center justify-between text-slate-500">
                <span className="text-xs font-bold">Giá Trị Trung Bình (AOV)</span>
                <div className="p-2 rounded-xl bg-amber-50 text-amber-600">
                  <Percent className="w-4 h-4" />
                </div>
              </div>
              <p className="text-xl sm:text-2xl font-black text-slate-900 tabular-nums">
                {metrics.aov.toLocaleString('vi-VN')} đ
              </p>
              <p className="text-[10px] text-slate-500 font-medium">
                TB <strong className="text-slate-800">2.4 cuốn/đơn</strong> nhờ bán kèm combo
              </p>
            </div>
          </div>

          {/* Revenue Trend Chart & Multi-channel Grid */}
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-3.5">
            {/* Chart 2 Cols: Biểu đồ doanh thu 7 ngày qua */}
            <div className="lg:col-span-2 p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
              <div className="flex items-center justify-between">
                <div>
                  <h3 className="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                    <Activity className="w-4 h-4 text-blue-600" />
                    Biểu Đồ Xu Hướng Doanh Thu Tuần Này
                  </h3>
                  <p className="text-[11px] text-slate-400">Doanh thu đạt đỉnh vào các ngày cuối tuần (Thứ 7 & Chủ Nhật)</p>
                </div>
                <button
                  onClick={() => onToast('Đã xuất dữ liệu biểu đồ ra file Excel!')}
                  className="px-2.5 py-1 text-[11px] font-bold text-slate-600 hover:text-slate-900 border rounded-lg hover:bg-slate-50 cursor-pointer flex items-center gap-1"
                >
                  <FileSpreadsheet className="w-3.5 h-3.5 text-emerald-600" /> Xuất Excel
                </button>
              </div>

              {/* Bar Chart Visualization */}
              <div className="pt-4 pb-2">
                <div className="h-48 flex items-end gap-2 sm:gap-4 px-2 border-b border-slate-200">
                  {trendData.map((d, idx) => {
                    const maxVal = 6000000;
                    const heightPercent = Math.min(100, Math.round((d.gmv / maxVal) * 100));
                    return (
                      <div key={idx} className="flex-1 flex flex-col items-center gap-1 group relative">
                        {/* Tooltip */}
                        <div className="absolute -top-12 bg-slate-900 text-white text-[10px] py-1 px-2 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap pointer-events-none z-10 shadow-lg">
                          <p className="font-black text-amber-300">{(d.gmv / 1000000).toFixed(2)}M đ</p>
                          <p className="text-slate-300">{d.orders} đơn · {d.visitors} khách</p>
                        </div>

                        {/* Bar */}
                        <div
                          style={{ height: `${heightPercent}%` }}
                          className={`w-full rounded-t-lg transition-all duration-300 group-hover:brightness-110 ${
                            idx === 5 ? 'bg-gradient-to-t from-blue-600 to-indigo-500 shadow-md' : 'bg-blue-500/80 hover:bg-blue-600'
                          }`}
                        />
                        <span className="text-[10px] text-slate-500 font-medium truncate max-w-full">
                          {d.day.split(' ')[0]}
                        </span>
                      </div>
                    );
                  })}
                </div>
              </div>

              <div className="flex items-center justify-between text-xs text-slate-500 pt-1">
                <span>Tổng tuần: <strong className="text-slate-900">26.8 Triệu đ</strong> (155 đơn chốt)</span>
                <span className="text-emerald-600 font-bold">▲ Tăng 22.4% so với tuần trước</span>
              </div>
            </div>

            {/* Channels Breakdown Card */}
            <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
              <div className="flex items-center justify-between">
                <h3 className="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                  <Globe className="w-4 h-4 text-emerald-600" />
                  Doanh Thu Theo Kênh Bán
                </h3>
                <span className="text-[10px] text-slate-400">Đa kênh Omnichannel</span>
              </div>

              <div className="space-y-3">
                {channelsData.map((ch, idx) => (
                  <div key={idx} className="space-y-1">
                    <div className="flex items-center justify-between text-xs">
                      <span className="font-bold text-slate-800 line-clamp-1">{ch.channel}</span>
                      <span className="font-black text-slate-900 tabular-nums">
                        {(ch.revenue / 1000000).toFixed(1)}M ({ch.share}%)
                      </span>
                    </div>

                    <div className="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                      <div
                        style={{ width: `${ch.share}%` }}
                        className={`h-full rounded-full ${ch.color}`}
                      />
                    </div>

                    <div className="flex items-center justify-between text-[10px] text-slate-400">
                      <span>CR: <strong className="text-slate-700">{ch.cr}</strong> · AOV: {ch.aov}</span>
                      <span className="text-emerald-600 font-bold">{ch.growth}</span>
                    </div>
                  </div>
                ))}
              </div>

              <div className="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200/80 text-[11px] text-emerald-800 space-y-0.5">
                <p className="font-bold">💡 Nhận định kênh BookPress Sub-site:</p>
                <p>Website riêng có AOV đạt 242.000đ (cao nhất hệ thống) và không tốn % phí sàn TMĐT.</p>
              </div>
            </div>
          </div>

          {/* Best Sellers & Inventory Turnover Table */}
          <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                  <BookOpen className="w-4 h-4 text-blue-600" />
                  Top Đầu Sách Bán Chạy & Tốc Độ Quay Vòng Kho (Turnover)
                </h3>
                <p className="text-[11px] text-slate-400">Theo dõi đầu sách sinh lời cao nhất và nguy cơ đứt gãy tồn kho</p>
              </div>

              <button
                onClick={() => onNavigateToTab?.('inventory')}
                className="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-xs rounded-xl flex items-center gap-1 cursor-pointer"
              >
                <span>Xem Kho Sách</span>
                <ArrowRight className="w-3.5 h-3.5" />
              </button>
            </div>

            <div className="border border-slate-200 rounded-2xl overflow-hidden">
              <div className="overflow-x-auto">
                <table className="w-full text-left text-xs border-collapse">
                  <thead className="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px]">
                    <tr>
                      <th className="p-3">#</th>
                      <th className="p-3">Tựa Sách & Tác Giả</th>
                      <th className="p-3 text-center">Đã Bán</th>
                      <th className="p-3 text-right">Doanh Số</th>
                      <th className="p-3 text-right">Lợi Nhuận Gộp</th>
                      <th className="p-3 text-center">Tồn Kho Hiện Tại</th>
                      <th className="p-3 text-center">Hành Động Đề Xuất</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {inventoryList.slice(0, 5).map((item, idx) => {
                      const soldCount = Math.round((50 - idx * 8) * rangeMultiplier) || 12;
                      const revenue = soldCount * item.price;
                      const profit = soldCount * (item.price - item.costPrice);
                      const isLowStock = item.stock <= 15;

                      return (
                        <tr key={item.id} className="hover:bg-slate-50/70 transition-colors">
                          <td className="p-3 font-bold text-slate-400">{idx + 1}</td>
                          <td className="p-3">
                            <div className="flex items-center space-x-2.5">
                              <img
                                src={item.coverImage}
                                alt={item.title}
                                className="w-8 h-11 object-cover rounded-md border border-slate-200 flex-shrink-0"
                              />
                              <div>
                                <h4 className="font-bold text-slate-900 line-clamp-1">{item.title}</h4>
                                <p className="text-[10px] text-slate-400">SKU: {item.sku} · {item.author}</p>
                              </div>
                            </div>
                          </td>
                          <td className="p-3 text-center font-black text-slate-800 tabular-nums">
                            {soldCount} cuốn
                          </td>
                          <td className="p-3 text-right font-black text-slate-900 tabular-nums">
                            {revenue.toLocaleString('vi-VN')}đ
                          </td>
                          <td className="p-3 text-right font-bold text-emerald-700 tabular-nums">
                            +{profit.toLocaleString('vi-VN')}đ
                          </td>
                          <td className="p-3 text-center">
                            <span
                              className={`px-2 py-0.5 rounded-full font-bold text-[10px] ${
                                isLowStock
                                  ? 'bg-amber-100 text-amber-800 border border-amber-300'
                                  : 'bg-emerald-50 text-emerald-700'
                              }`}
                            >
                              {item.stock} cuốn {isLowStock ? '⚠️ Sắp hết' : ''}
                            </span>
                          </td>
                          <td className="p-3 text-center">
                            {isLowStock ? (
                              <button
                                onClick={() => {
                                  onNavigateToTab?.('inventory');
                                  onToast(`Đã chuyển đến kho hàng để tạo phiếu nhập cho "${item.title}"`);
                                }}
                                className="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white font-bold text-[10px] rounded-lg cursor-pointer"
                              >
                                Nhập Thêm Hàng
                              </button>
                            ) : (
                              <span className="text-[10px] font-medium text-slate-400">Đang bán tốt</span>
                            )}
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          SUB-TAB 2: PHỄU CHUYỂN ĐỔI ĐƠN & PHÂN TÍCH ĐIỂM RỚT KHÁCH (CONVERSION FUNNEL)
         ========================================================================= */}
      {activeSubTab === 'funnel' && (
        <div className="space-y-4 animate-in fade-in duration-200">
          {/* Funnel Overview Banner */}
          <div className="p-4 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-3 shadow-md border border-white/10">
            <div className="flex items-center space-x-3">
              <div className="p-3 bg-white/10 rounded-xl backdrop-blur-xs flex-shrink-0">
                <Percent className="w-7 h-7 text-amber-400" />
              </div>
              <div>
                <h3 className="text-base font-black tracking-tight flex items-center gap-2">
                  <span>Phễu Chuyển Đổi Mua Sách 5 Tầng (Conversion Funnel)</span>
                  <span className="bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-bold px-2 py-0.5 rounded-full">
                    CR Tổng: {metrics.conversionRate}%
                  </span>
                </h3>
                <p className="text-xs text-slate-300 mt-0.5">
                  Phân tích từng điểm dừng chân của độc giả từ lúc ghé xem sách đến khi thanh toán thành công.
                </p>
              </div>
            </div>

            <div className="flex items-center gap-2">
              <button
                onClick={() => {
                  setOptFreeShipProgress(true);
                  setOptInstantCheckout(true);
                  setOptCartRecovery(true);
                  onToast('Đã kích hoạt toàn bộ 3 đòn bẩy tối ưu tỷ lệ chuyển đổi!');
                }}
                className="px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black text-xs rounded-xl shadow-md cursor-pointer flex items-center gap-1.5"
              >
                <Zap className="w-4 h-4" /> Kích Hoạt Đòn Bẩy Tối Ưu (+18% CR)
              </button>
            </div>
          </div>

          {/* 5-Stage Funnel Visualization Cards */}
          <div className="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
            <div className="space-y-3">
              {funnelStages.map((stage) => (
                <div key={stage.step} className="p-3.5 bg-slate-50/80 rounded-2xl border border-slate-200/90 space-y-2">
                  <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                    <div className="flex items-center space-x-2.5">
                      <div className={`w-7 h-7 rounded-xl ${stage.color} text-white flex items-center justify-center font-black text-xs shadow-xs`}>
                        {stage.step}
                      </div>
                      <div>
                        <h4 className="font-extrabold text-xs sm:text-sm text-slate-900">{stage.name}</h4>
                        <p className="text-[10px] text-slate-500">
                          {stage.count.toLocaleString('vi-VN')} {stage.unit}
                        </p>
                      </div>
                    </div>

                    <div className="flex items-center gap-3 text-xs self-end sm:self-auto">
                      <span className="font-black text-slate-900 bg-white px-2.5 py-1 rounded-xl border border-slate-200 shadow-2xs">
                        Tỷ lệ qua: {stage.stepCr}
                      </span>
                      {stage.step > 1 && (
                        <span className="text-[10px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-lg border border-rose-200">
                          Rơi rụng: {stage.dropoff}
                        </span>
                      )}
                    </div>
                  </div>

                  {/* Visual Bar Width */}
                  <div className="w-full bg-slate-200 h-2.5 rounded-full overflow-hidden">
                    <div
                      style={{
                        width: `${Math.max(8, 100 - (stage.step - 1) * 20)}%`,
                      }}
                      className={`h-full rounded-full transition-all duration-500 ${stage.color}`}
                    />
                  </div>
                </div>
              ))}
            </div>
          </div>

          {/* Drop-off Diagnosis & Actionable Levers */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            {/* Left: Phân tích 2 điểm rớt khách lớn nhất */}
            <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
              <h3 className="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                <AlertTriangle className="w-4 h-4 text-amber-500" />
                Chẩn Đoán 2 Điểm Rớt Khách Lớn Nhất
              </h3>

              <div className="space-y-2.5 text-xs">
                <div className="p-3 bg-rose-50 border border-rose-200 rounded-xl space-y-1">
                  <p className="font-bold text-rose-900">1. Rớt 46.0% ở bước Giỏ Hàng → Điền Địa Chỉ</p>
                  <p className="text-rose-700 text-[11px] leading-relaxed">
                    Khách bỏ dở khi thấy phí ship 25k - 35k mà chưa đạt ngưỡng miễn phí ship.
                  </p>
                  <div className="pt-1 flex items-center justify-between text-[11px]">
                    <span className="font-bold text-rose-800">Giải pháp:</span>
                    <span className="text-emerald-700 font-bold bg-white px-2 py-0.5 rounded border border-rose-200">
                      Bật thanh "Mua thêm 45k để Freeship"
                    </span>
                  </div>
                </div>

                <div className="p-3 bg-amber-50 border border-amber-200 rounded-xl space-y-1">
                  <p className="font-bold text-amber-900">2. Rớt 32.0% ở bước Chọn Phương Thức Thanh Toán</p>
                  <p className="text-amber-700 text-[11px] leading-relaxed">
                    Khách ngại nhập thông tin thẻ, thích quét mã QR chuyển khoản nhanh 1-chạm hoặc COD.
                  </p>
                  <div className="pt-1 flex items-center justify-between text-[11px]">
                    <span className="font-bold text-amber-800">Giải pháp:</span>
                    <span className="text-emerald-700 font-bold bg-white px-2 py-0.5 rounded border border-amber-200">
                      Bật thanh toán MoMo / VNPAY QR 1-chạm
                    </span>
                  </div>
                </div>
              </div>
            </div>

            {/* Right: Các đòn bẩy tối ưu có thể Bật/Tắt trực tiếp */}
            <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
              <h3 className="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                <Sliders className="w-4 h-4 text-blue-600" />
                Công Cụ Tối Ưu Chuyển Đổi (Interactive Conversion Levers)
              </h3>

              <div className="space-y-2 text-xs">
                {/* Lever 1: Mua ngay 1 chạm */}
                <div className="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                  <div>
                    <p className="font-bold text-slate-900">Nút "Mua Ngay 1-Chạm" (Instant Checkout)</p>
                    <p className="text-[10px] text-slate-500">Bỏ qua giỏ hàng khi mua 1 cuốn sách lẻ, tăng CR +14%</p>
                  </div>
                  <button
                    onClick={() => {
                      setOptInstantCheckout(!optInstantCheckout);
                      onToast(optInstantCheckout ? 'Đã tắt Mua Ngay 1-Chạm' : 'Đã bật Mua Ngay 1-Chạm (+14% CR)!');
                    }}
                    className={`w-11 h-6 rounded-full transition-colors relative cursor-pointer ${
                      optInstantCheckout ? 'bg-blue-600' : 'bg-slate-300'
                    }`}
                  >
                    <span
                      className={`block w-4 h-4 rounded-full bg-white transition-transform absolute top-1 ${
                        optInstantCheckout ? 'right-1' : 'left-1'
                      }`}
                    />
                  </button>
                </div>

                {/* Lever 2: Thanh tiến độ Freeship */}
                <div className="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                  <div>
                    <p className="font-bold text-slate-900">Thanh Tiến Độ Freeship Động (Smart Shipping Bar)</p>
                    <p className="text-[10px] text-slate-500">Thúc đẩy độc giả mua thêm 1 cuốn để được miễn phí ship</p>
                  </div>
                  <button
                    onClick={() => {
                      setOptFreeShipProgress(!optFreeShipProgress);
                      onToast(optFreeShipProgress ? 'Đã tắt thanh Freeship' : 'Đã bật thanh tiến độ Freeship (+22% AOV)!');
                    }}
                    className={`w-11 h-6 rounded-full transition-colors relative cursor-pointer ${
                      optFreeShipProgress ? 'bg-blue-600' : 'bg-slate-300'
                    }`}
                  >
                    <span
                      className={`block w-4 h-4 rounded-full bg-white transition-transform absolute top-1 ${
                        optFreeShipProgress ? 'right-1' : 'left-1'
                      }`}
                    />
                  </button>
                </div>

                {/* Lever 3: Nhắc giỏ hàng bỏ quên */}
                <div className="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                  <div>
                    <p className="font-bold text-slate-900">Nhắc Nhở Giỏ Hàng Bỏ Quên (Cart Recovery)</p>
                    <p className="text-[10px] text-slate-500">Tự động gửi thông báo qua Zalo/SNS sau 15 phút kèm mã 10k</p>
                  </div>
                  <button
                    onClick={() => {
                      setOptCartRecovery(!optCartRecovery);
                      onToast(optCartRecovery ? 'Đã tắt cứu giỏ hàng' : 'Đã kích hoạt tự động nhắc giỏ hàng bỏ quên!');
                    }}
                    className={`w-11 h-6 rounded-full transition-colors relative cursor-pointer ${
                      optCartRecovery ? 'bg-blue-600' : 'bg-slate-300'
                    }`}
                  >
                    <span
                      className={`block w-4 h-4 rounded-full bg-white transition-transform absolute top-1 ${
                        optCartRecovery ? 'right-1' : 'left-1'
                      }`}
                    />
                  </button>
                </div>

                {/* Lever 4: AI Cross-sell */}
                <div className="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                  <div>
                    <p className="font-bold text-slate-900">Gợi Ý Sách Đi Kèm (Cross-sell & Up-sell)</p>
                    <p className="text-[10px] text-slate-500">Hiển thị combo 2-3 cuốn cùng tác giả giảm thêm 5%</p>
                  </div>
                  <button
                    onClick={() => {
                      setOptAiCrossSell(!optAiCrossSell);
                      onToast(optAiCrossSell ? 'Đã tắt gợi ý sách' : 'Đã kích hoạt AI Gợi ý sách đi kèm!');
                    }}
                    className={`w-11 h-6 rounded-full transition-colors relative cursor-pointer ${
                      optAiCrossSell ? 'bg-blue-600' : 'bg-slate-300'
                    }`}
                  >
                    <span
                      className={`block w-4 h-4 rounded-full bg-white transition-transform absolute top-1 ${
                        optAiCrossSell ? 'right-1' : 'left-1'
                      }`}
                    />
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          SUB-TAB 3: TỐI ƯU HIỆU SUẤT WEBSITE & CORE WEB VITALS (SPEED & SEO)
         ========================================================================= */}
      {activeSubTab === 'web_vitals' && (
        <div className="space-y-4 animate-in fade-in duration-200">
          {/* Top Speed Score Card */}
          <div className="p-5 bg-gradient-to-r from-emerald-900 via-teal-950 to-slate-900 text-white rounded-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-lg border border-emerald-500/20">
            <div className="flex items-center space-x-4">
              <div className="relative w-16 h-16 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 flex items-center justify-center flex-shrink-0">
                <span className="text-2xl font-black text-emerald-300 tabular-nums">
                  {lighthouseScore}
                </span>
                <span className="absolute -bottom-1 text-[9px] font-bold bg-emerald-500 text-slate-950 px-1.5 py-0.2 rounded-full">
                  GOOD
                </span>
              </div>

              <div>
                <h3 className="text-base font-black tracking-tight flex items-center gap-2">
                  <span>Tốc Độ Website BookPress & Storefront Đạt Chuẩn Google</span>
                  <span className="bg-emerald-400 text-slate-950 font-black text-[10px] px-2 py-0.5 rounded-full">
                    98/100
                  </span>
                </h3>
                <p className="text-xs text-emerald-100 mt-0.5">
                  Thời gian tải trang dưới 0.8 giây giúp tăng tỷ lệ chốt đơn thêm 12% và cải thiện thứ hạng SEO Google.
                </p>
                <p className="text-[10px] text-emerald-300/80 mt-1 font-mono">
                  Lần kiểm tra gần nhất: {auditTimestamp}
                </p>
              </div>
            </div>

            <button
              onClick={handleRunAudit}
              disabled={isAuditing}
              className="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-400 active:scale-95 text-slate-950 font-black text-xs rounded-xl shadow-md transition-all cursor-pointer flex items-center gap-1.5 flex-shrink-0 disabled:opacity-50"
            >
              <RefreshCw className={`w-4 h-4 ${isAuditing ? 'animate-spin' : ''}`} />
              <span>{isAuditing ? 'Đang Kiểm Tra Tốc Độ...' : 'Quét Lại Hiệu Năng (Run Audit)'}</span>
            </button>
          </div>

          {/* Core Web Vitals 4 Metric Cards */}
          <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
            {/* Metric 1: LCP */}
            <div className="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-1">
              <div className="flex items-center justify-between text-slate-500 text-xs font-bold">
                <span>LCP (Tải ảnh bìa)</span>
                <span className="w-2 h-2 rounded-full bg-emerald-500" />
              </div>
              <p className="text-xl font-black text-emerald-700 tabular-nums">0.78 giây</p>
              <p className="text-[10px] text-slate-500">
                Chuẩn Google: &lt; 2.5s <strong className="text-emerald-700">(Rất Nhanh)</strong>
              </p>
            </div>

            {/* Metric 2: INP / FID */}
            <div className="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-1">
              <div className="flex items-center justify-between text-slate-500 text-xs font-bold">
                <span>INP (Độ trễ chạm)</span>
                <span className="w-2 h-2 rounded-full bg-emerald-500" />
              </div>
              <p className="text-xl font-black text-emerald-700 tabular-nums">18 mili-giây</p>
              <p className="text-[10px] text-slate-500">
                Chuẩn Google: &lt; 200ms <strong className="text-emerald-700">(Mượt Mà)</strong>
              </p>
            </div>

            {/* Metric 3: CLS */}
            <div className="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-1">
              <div className="flex items-center justify-between text-slate-500 text-xs font-bold">
                <span>CLS (Độ giật trang)</span>
                <span className="w-2 h-2 rounded-full bg-emerald-500" />
              </div>
              <p className="text-xl font-black text-emerald-700 tabular-nums">0.008</p>
              <p className="text-[10px] text-slate-500">
                Chuẩn Google: &lt; 0.1 <strong className="text-emerald-700">(Ổn Định)</strong>
              </p>
            </div>

            {/* Metric 4: TTFB */}
            <div className="p-3.5 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-1">
              <div className="flex items-center justify-between text-slate-500 text-xs font-bold">
                <span>TTFB (Tốc độ Server)</span>
                <span className="w-2 h-2 rounded-full bg-emerald-500" />
              </div>
              <p className="text-xl font-black text-emerald-700 tabular-nums">110 mili-giây</p>
              <p className="text-[10px] text-slate-500">
                Edge CDN Cache <strong className="text-emerald-700">(Phản hồi ngay)</strong>
              </p>
            </div>
          </div>

          {/* Website Optimization Controls */}
          <div className="p-4 bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-3">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="font-extrabold text-sm text-slate-900 flex items-center gap-1.5">
                  <Cpu className="w-4 h-4 text-emerald-600" />
                  Cấu Hình Tối Ưu Hóa Tự Động Cho Trang Web Cửa Hàng
                </h3>
                <p className="text-[11px] text-slate-400">
                  Bật các công nghệ nén và lưu đệm dữ liệu giúp khách hàng duyệt sách không bị trễ hình ảnh
                </p>
              </div>
              <span className="text-[10px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                ✅ Đang Tối Ưu Tốt Nhất
              </span>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
              {/* Option 1: WebP */}
              <div className="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between">
                <div>
                  <p className="font-bold text-slate-900">Tự Động Chuyển Định Dạng Ảnh WebP/AVIF</p>
                  <p className="text-[10px] text-slate-500">Giảm 70% dung lượng ảnh bìa sách mà vẫn giữ độ nét cao</p>
                </div>
                <button
                  onClick={() => {
                    setOptWebpImages(!optWebpImages);
                    onToast(optWebpImages ? 'Đã tắt nén WebP' : 'Đã bật nén ảnh WebP/AVIF tự động!');
                  }}
                  className={`w-10 h-5 rounded-full transition-colors relative cursor-pointer ${
                    optWebpImages ? 'bg-emerald-600' : 'bg-slate-300'
                  }`}
                >
                  <span
                    className={`block w-3.5 h-3.5 rounded-full bg-white transition-transform absolute top-0.5 ${
                      optWebpImages ? 'right-0.5' : 'left-0.5'
                    }`}
                  />
                </button>
              </div>

              {/* Option 2: CDN Edge Caching */}
              <div className="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between">
                <div>
                  <p className="font-bold text-slate-900">Bộ Nhớ Đệm Toàn Cầu (Cloudflare Edge CDN)</p>
                  <p className="text-[10px] text-slate-500">Lưu bản sao tại các máy chủ gần độc giả nhất (Hà Nội, TP.HCM, Đà Nẵng)</p>
                </div>
                <button
                  onClick={() => {
                    setOptCdnCache(!optCdnCache);
                    onToast(optCdnCache ? 'Đã tắt CDN Cache' : 'Đã bật Edge CDN Cache!');
                  }}
                  className={`w-10 h-5 rounded-full transition-colors relative cursor-pointer ${
                    optCdnCache ? 'bg-emerald-600' : 'bg-slate-300'
                  }`}
                >
                  <span
                    className={`block w-3.5 h-3.5 rounded-full bg-white transition-transform absolute top-0.5 ${
                      optCdnCache ? 'right-0.5' : 'left-0.5'
                    }`}
                  />
                </button>
              </div>

              {/* Option 3: Instant Mobile View */}
              <div className="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between">
                <div>
                  <p className="font-bold text-slate-900">Tối Ưu Trải Nghiệm Màn Hình Điện Thoại (Mobile First)</p>
                  <p className="text-[10px] text-slate-500">Cắt giảm JavaScript dư thừa trên mạng di động 4G/5G</p>
                </div>
                <span className="text-emerald-700 font-extrabold text-[11px]">Bật Mặc Định</span>
              </div>

              {/* Option 4: SEO Schema & Meta */}
              <div className="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between">
                <div>
                  <p className="font-bold text-slate-900">Cấu Trúc Dữ Liệu Sách Chuẩn SEO Google (Schema.org)</p>
                  <p className="text-[10px] text-slate-500">Tự động gắn mã ISBN, giá tiền, đánh giá sao lên kết quả tìm kiếm</p>
                </div>
                <span className="text-emerald-700 font-extrabold text-[11px]">Đã Kích Hoạt</span>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* =========================================================================
          BOTTOM ACTIONABLE RECOMMENDATIONS BANNER
         ========================================================================= */}
      <div className="p-4 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-2xs">
        <div className="flex items-center space-x-3">
          <div className="p-2.5 bg-blue-600 text-white rounded-xl shadow-xs flex-shrink-0">
            <Sparkles className="w-5 h-5" />
          </div>
          <div>
            <h4 className="font-black text-xs sm:text-sm text-slate-900">
              Khuyến Nghị Tăng Trưởng Doanh Số Từ Hệ Thống BookOwl
            </h4>
            <p className="text-[11px] text-slate-600">
              Kênh BookPress riêng đang có tỷ lệ chuyển đổi cao nhất (8.4%). Gắn link website vào Bio TikTok & Facebook để tối ưu chi phí!
            </p>
          </div>
        </div>

        <div className="flex items-center gap-2 flex-shrink-0 self-end sm:self-auto">
          <button
            onClick={() => onNavigateToTab?.('bookpress')}
            className="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer flex items-center gap-1"
          >
            <span>Tối Ưu BookPress</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </div>
  );
};

/**
 * Seller Center → Phân Tích & Tối Ưu.
 * Wraps BusinessPerformanceAnalytics with seed data (ported from bookowl-nest).
 */
export const AnalyticsPage: React.FC = () => {
  const [toastMsg, setToastMsg] = useState<string | null>(null);

  const showToast = (msg: string) => {
    setToastMsg(msg);
    window.setTimeout(() => setToastMsg(null), 3000);
  };

  return (
    <>
      <BusinessPerformanceAnalytics
        orders={INITIAL_SHOP_ORDERS}
        inventoryList={INITIAL_INVENTORY_ITEMS}
        onToast={showToast}
      />
      {toastMsg && (
        <div className="fixed top-4 left-1/2 -translate-x-1/2 bg-slate-900 text-white text-xs font-bold px-4 py-2 rounded-full shadow-2xl z-[70]">
          {toastMsg}
        </div>
      )}
    </>
  );
};
