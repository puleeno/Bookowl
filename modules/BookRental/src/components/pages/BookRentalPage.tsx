import React, { useEffect, useMemo, useState } from 'react';
import { BookOpen, Calendar, DollarSign } from 'lucide-react';

interface Rental {
  id: number;
  code: string;
  customer_name: string;
  customer_phone: string;
  customer_address?: string;
  rental_date: number;
  due_date: number;
  returned_date?: number | null;
  total_days: number;
  sale_price_total: number;
  deposit_amount: number;
  rental_fee_total: number;
  refund_amount: number;
  status: string;
  note?: string;
  created_at: number;
  items?: any[];
}

interface PriceTier {
  id: number;
  min_days: number;
  max_days?: number | null;
  daily_fee: number;
  deposit_percent: number;
  is_active: number;
  sort_order: number;
}

const getRentalApiBase = (): string => {
  if (typeof window !== 'undefined') {
    const bp = (window as any).__BOOKPRESS_SITE__;
    if (bp && bp.siteId) {
      return `/bookpress/api/${encodeURIComponent(bp.siteId)}/rental`;
    }
    const attrs = document.body?.dataset;
    if (attrs?.bookpressSite) {
      return `/bookpress/api/${encodeURIComponent(attrs.bookpressSite)}/rental`;
    }
  }
  return '/api/rental';
};

const fetchRentals = async (): Promise<Rental[]> => {
  const base = getRentalApiBase();
  const res = await fetch(`${base}`);
  const json = await res.json();
  return json.data?.items || [];
};

const fetchTiers = async (): Promise<PriceTier[]> => {
  const base = getRentalApiBase();
  const res = await fetch(`${base}/tiers`);
  const json = await res.json();
  return json.data?.items || [];
};

export const BookRentalPage: React.FC = () => {
  const [rentals, setRentals] = useState<Rental[]>([]);
  const [tiers, setTiers] = useState<PriceTier[]>([]);
  const [tab, setTab] = useState<'rentals' | 'tiers'>('rentals');
  const [statusFilter, setStatusFilter] = useState('all');

  useEffect(() => {
    fetchRentals().then(setRentals).catch(() => setRentals([]));
    fetchTiers().then(setTiers).catch(() => setTiers([]));
  }, []);

  const filtered = useMemo(() => {
    if (statusFilter === 'all') return rentals;
    return rentals.filter((r) => r.status === statusFilter);
  }, [rentals, statusFilter]);

  const totalDeposit = filtered.reduce((acc, r) => acc + (r.deposit_amount || 0), 0);
  const totalFee = filtered.reduce((acc, r) => acc + (r.rental_fee_total || 0), 0);

  const formatDate = (ts: number) => {
    if (!ts) return '-';
    return new Date(ts * 1000).toLocaleDateString('vi-VN');
  };

  return (
    <div className="space-y-4 animate-in fade-in duration-200 max-w-7xl mx-auto">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-xl sm:text-2xl font-bold text-slate-900">Cho thuê sách</h1>
          <p className="text-sm text-slate-500 mt-1">Cọc tiền, giao sách, thu về và trừ phí thuê theo ngạch giá ngày</p>
        </div>
        <div className="flex items-center gap-2">
          <button onClick={() => setTab('rentals')} className={`px-3 py-1.5 rounded-lg text-sm ${tab === 'rentals' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700'}`}>Phiếu thuê</button>
          <button onClick={() => setTab('tiers')} className={`px-3 py-1.5 rounded-lg text-sm ${tab === 'tiers' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700'}`}>Ngạch giá theo ngày</button>
        </div>
      </div>
      {tab === 'rentals' && (
        <>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-3 mb-4">
            <div className="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-xs font-medium text-slate-500">Tổng phiếu thuê</p>
                  <p className="text-2xl font-bold text-slate-900">{filtered.length}</p>
                </div>
                <BookOpen className="w-6 h-6 text-blue-600" />
              </div>
            </div>
            <div className="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-xs font-medium text-slate-500">Tổng tiền cọc</p>
                  <p className="text-2xl font-bold text-emerald-700">{totalDeposit.toLocaleString('vi-VN')}đ</p>
                </div>
                <DollarSign className="w-6 h-6 text-emerald-600" />
              </div>
            </div>
            <div className="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-sm">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-xs font-medium text-slate-500">Tổng phí thuê</p>
                  <p className="text-2xl font-bold text-amber-700">{totalFee.toLocaleString('vi-VN')}đ</p>
                </div>
                <Calendar className="w-6 h-6 text-amber-600" />
              </div>
            </div>
          </div>
          <div className="flex items-center gap-2 mb-2">
            <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="px-3 py-2 border border-slate-200 rounded-lg text-sm">
              <option value="all">Tất cả trạng thái</option>
              <option value="renting">Đang thuê</option>
              <option value="returned">Đã trả</option>
              <option value="closed">Đã đóng</option>
            </select>
          </div>
          <div className="overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm">
            <table className="min-w-full text-sm">
              <thead>
                <tr className="border-b border-slate-200 bg-slate-50">
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Mã phiếu</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Khách hàng</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Ngày giao</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Hẹn trả</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Số ngày</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Tổng giá bán</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Tiền cọc</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Phí thuê</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Hoàn lại</th>
                  <th className="p-3 text-left text-xs font-medium text-slate-600">Trạng thái</th>
                </tr>
              </thead>
              <tbody>
                {filtered.map((r) => (
                  <tr key={r.id} className="border-b border-slate-200 hover:bg-slate-50">
                    <td className="p-3 font-medium text-slate-900">{r.code || `#${r.id}`}</td>
                    <td className="p-3">
                      <div className="font-medium text-slate-900">{r.customer_name}</div>
                      <div className="text-xs text-slate-500">{r.customer_phone}</div>
                    </td>
                    <td className="p-3 text-slate-600">{formatDate(r.rental_date)}</td>
                    <td className="p-3 text-slate-600">{formatDate(r.due_date)}</td>
                    <td className="p-3 text-slate-600">{r.total_days}</td>
                    <td className="p-3">{r.sale_price_total.toLocaleString('vi-VN')}đ</td>
                    <td className="p-3 text-emerald-700">{r.deposit_amount.toLocaleString('vi-VN')}đ</td>
                    <td className="p-3 text-amber-700">{r.rental_fee_total.toLocaleString('vi-VN')}đ</td>
                    <td className="p-3 text-blue-700">{r.refund_amount.toLocaleString('vi-VN')}đ</td>
                    <td className="p-3">
                      <span className={`px-2 py-0.5 rounded text-xs font-medium ${r.status === 'renting' ? 'bg-amber-100 text-amber-700' : r.status === 'returned' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}`}>
                        {r.status === 'renting' ? 'Đang thuê' : r.status === 'returned' ? 'Đã trả' : r.status}
                      </span>
                    </td>
                  </tr>
                ))}
                {filtered.length === 0 && (
                  <tr>
                    <td colSpan={10} className="p-6 text-center text-slate-500">Chưa có phiếu thuê sách</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </>
      )}
      {tab === 'tiers' && (
        <div className="overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-200 bg-slate-50">
                <th className="p-3 text-left text-xs font-medium text-slate-600">Từ ngày</th>
                <th className="p-3 text-left text-xs font-medium text-slate-600">Đến ngày</th>
                <th className="p-3 text-left text-xs font-medium text-slate-600">Phí thuê/ngày</th>
                <th className="p-3 text-left text-xs font-medium text-slate-600">% cọc theo giá bán</th>
                <th className="p-3 text-left text-xs font-medium text-slate-600">Trạng thái</th>
                <th className="p-3 text-left text-xs font-medium text-slate-600">Thứ tự</th>
              </tr>
            </thead>
            <tbody>
              {tiers.map((t) => (
                <tr key={t.id} className="border-b border-slate-200 hover:bg-slate-50">
                  <td className="p-3">{t.min_days} ngày</td>
                  <td className="p-3">{t.max_days ? `${t.max_days} ngày` : 'Không giới hạn'}</td>
                  <td className="p-3">{t.daily_fee.toLocaleString('vi-VN')}đ</td>
                  <td className="p-3">{t.deposit_percent}%</td>
                  <td className="p-3">
                    <span className={`px-2 py-0.5 rounded text-xs font-medium ${t.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700'}`}>
                      {t.is_active ? 'Kích hoạt' : 'Tắt'}
                    </span>
                  </td>
                  <td className="p-3">{t.sort_order}</td>
                </tr>
              ))}
              {tiers.length === 0 && (
                <tr>
                  <td colSpan={6} className="p-6 text-center text-slate-500">Chưa có ngạch giá theo ngày</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
};

export default BookRentalPage;
