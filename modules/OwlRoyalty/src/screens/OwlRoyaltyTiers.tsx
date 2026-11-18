import { useEffect, useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Sparkles, Loader2, AlertCircle, Save, Lock, TrendingUp } from 'lucide-react';
import { formatNumber } from '../utils/formatters';
import { apiRequest, defaultApiBase, resolveRoyaltyId } from '../utils/api';
import { useToast } from '../components/Toast';

interface Tier {
  key: string;
  label: string;
  color: string;
  icon: string;
  min_points: number;
}

interface ThresholdsResponse {
  thresholds: Record<string, number>;
  tiers: Tier[];
}

interface Props {
  apiBase?: string;
}

/**
 * Owner console screen "Hạng Thành Viên": view the 5 membership tiers and
 * edit their promotion thresholds. Saving writes config.tier_thresholds on
 * the royalty and recalculates every existing customer's stored tier.
 */
export function OwlRoyaltyTiers({ apiBase = defaultApiBase() }: Props) {
  const queryClient = useQueryClient();
  const { toast } = useToast();
  const [royaltyId, setRoyaltyId] = useState<string>('');
  const [draft, setDraft] = useState<Record<string, string>>({});

  useEffect(() => {
    setRoyaltyId(resolveRoyaltyId());
  }, []);

  const { data, isLoading, error, refetch } = useQuery<ThresholdsResponse>({
    queryKey: ['owlroyalty-tier-thresholds', royaltyId],
    queryFn: () => apiRequest(`${apiBase}/tier-thresholds?royalty_external_id=${encodeURIComponent(royaltyId)}`),
    enabled: !!royaltyId,
  });

  // Seed the editable draft whenever fresh server data arrives.
  useEffect(() => {
    if (!data?.thresholds) return;
    const next: Record<string, string> = {};
    for (const [key, value] of Object.entries(data.thresholds)) {
      next[key] = String(value);
    }
    setDraft(next);
  }, [data]);

  const saveMutation = useMutation({
    mutationFn: (thresholds: Record<string, number>) =>
      apiRequest(`${apiBase}/tier-thresholds`, {
        method: 'PUT',
        body: JSON.stringify({ royalty_external_id: royaltyId, thresholds }),
      }),
    onSuccess: (res: any) => {
      const changed = res?.recalculated_customers ?? 0;
      toast({
        type: 'success',
        message: changed > 0
          ? `Đã lưu ngưỡng điểm — tính lại hạng cho ${changed} khách hàng`
          : 'Đã lưu ngưỡng điểm thăng hạng',
      });
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-tier-thresholds', royaltyId] });
      queryClient.invalidateQueries({ queryKey: ['owlroyalty-customers'] });
    },
    onError: (err: any) => toast({ type: 'error', message: err.message || 'Không thể lưu' }),
  });

  const editableKeys = ['silver', 'gold', 'platinum', 'diamond'];

  const handleSave = () => {
    const thresholds: Record<string, number> = { bronze: 0 };
    for (const key of editableKeys) {
      const raw = (draft[key] ?? '').replace(/\./g, '').replace(/,/g, '');
      const value = Number(raw);
      if (!Number.isInteger(value) || value <= 0) {
        toast({ type: 'error', message: 'Ngưỡng điểm phải là số nguyên lớn hơn 0' });
        return;
      }
      thresholds[key] = value;
    }

    const ordered = ['silver', 'gold', 'platinum', 'diamond'];
    for (let i = 1; i < ordered.length; i++) {
      if (thresholds[ordered[i]] <= thresholds[ordered[i - 1]]) {
        toast({ type: 'error', message: 'Ngưỡng điểm phải tăng dần: Bạc < Vàng < Bạch Kim < Kim Cương' });
        return;
      }
    }

    saveMutation.mutate(thresholds);
  };

  if (!royaltyId) {
    return (
      <div className="p-6 text-center">
        <Sparkles className="w-16 h-16 text-gray-300 mx-auto mb-4" />
        <h3 className="text-lg font-medium text-gray-900 mb-1">Chọn Royalty</h3>
        <p className="text-gray-500">Vui lòng chọn một hệ thống Royalty từ dashboard để quản lý hạng thành viên</p>
      </div>
    );
  }

  return (
    <div className="owlroyalty-tiers p-6 space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Hạng Thành Viên</h1>
          <p className="text-gray-500 mt-1">
            5 hạng từ Đồng đến Kim Cương — khách hàng tự thăng hạng khi tích lũy đủ điểm
          </p>
        </div>
        <button
          onClick={handleSave}
          disabled={saveMutation.isPending || !data}
          className="btn-primary flex items-center gap-2 px-4 py-2 disabled:opacity-50"
        >
          {saveMutation.isPending
            ? <Loader2 className="w-4 h-4 animate-spin" />
            : <Save className="w-4 h-4" />}
          Lưu ngưỡng điểm
        </button>
      </div>

      {isLoading ? (
        <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
          <Loader2 className="w-8 h-8 animate-spin text-purple-500 mx-auto" />
          <p className="mt-2 text-gray-500">Đang tải...</p>
        </div>
      ) : error ? (
        <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center text-red-500">
          <AlertCircle className="w-8 h-8 mx-auto mb-2" />
          <p>Không thể tải ngưỡng điểm</p>
          <button onClick={() => refetch()} className="mt-2 btn-secondary">Thử lại</button>
        </div>
      ) : (
        <>
          <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div className="divide-y divide-gray-100">
              {data?.tiers.map((tier) => {
                const editable = editableKeys.includes(tier.key);
                const value = draft[tier.key] ?? String(tier.min_points);

                return (
                  <div key={tier.key} className="flex flex-col sm:flex-row sm:items-center gap-4 p-4">
                    <div className="flex items-center gap-3 sm:w-64 shrink-0">
                      <span className="text-3xl" aria-hidden>{tier.icon}</span>
                      <div>
                        <p className="font-semibold text-gray-900 flex items-center gap-2">
                          {tier.label}
                          <span
                            className="inline-block w-3 h-3 rounded-full border border-gray-200"
                            style={{ backgroundColor: tier.color }}
                            title={tier.color}
                          />
                        </p>
                        <p className="text-xs text-gray-500">
                          {tier.key === 'bronze'
                            ? 'Hạng mặc định — mọi khách mới'
                            : `Từ ${formatNumber(tier.min_points)} điểm tích lũy`}
                        </p>
                      </div>
                    </div>

                    <div className="flex-1 flex items-center gap-3">
                      {editable ? (
                        <>
                          <label className="text-sm text-gray-500 shrink-0">Ngưỡng thăng hạng</label>
                          <input
                            type="text"
                            inputMode="numeric"
                            value={value}
                            onChange={(e) => setDraft((prev) => ({ ...prev, [tier.key]: e.target.value }))}
                            className="flex-1 max-w-xs px-3 py-2 border border-gray-300 rounded-lg text-right tabular-nums focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                          />
                          <span className="text-sm text-gray-500 shrink-0">điểm</span>
                        </>
                      ) : (
                        <span className="inline-flex items-center gap-1.5 text-sm text-gray-400">
                          <Lock className="w-3.5 h-3.5" /> Luôn bắt đầu từ 0 điểm
                        </span>
                      )}
                    </div>

                    <div className="sm:w-48 shrink-0 text-right">
                      <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full">
                        <TrendingUp className="w-3.5 h-3.5" />
                        {editable ? `Thăng ở ${formatNumber(Number(value.replace(/\./g, '')) || 0)}` : 'Nhập cảnh'}
                      </span>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          <p className="text-xs text-gray-500">
            Ngưỡng mới áp dụng ngay cho khách hàng tích lũy điểm tiếp theo; toàn bộ khách hàng hiện có
            sẽ được tính lại hạng khi bạn bấm Lưu.
          </p>
        </>
      )}
    </div>
  );
}
