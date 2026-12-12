import React, { useCallback, useEffect, useMemo, useState } from 'react';

type ImportCategory = {
  external_id: string;
  name: string;
  parent_id: string;
  is_active: boolean;
  sort_order: number;
};

type ImportSettings = {
  mode: string;
  category_refs: string[];
  enabled_category_refs: string[];
  categories: ImportCategory[];
};

interface FlatRow {
  category: ImportCategory;
  depth: number;
}

function resolveSiteId(siteState: any): string {
  const fromState = siteState?.siteId ?? siteState?.site?.siteId ?? '';
  if (fromState) return String(fromState);
  const w = window as any;
  return w.__BOOKPRESS_SITE__?.siteId ?? '';
}

function flatten(categories: ImportCategory[]): FlatRow[] {
  const byParent = new Map<string, ImportCategory[]>();
  for (const category of categories) {
    const key = category.parent_id || '';
    const list = byParent.get(key) ?? [];
    list.push(category);
    byParent.set(key, list);
  }
  const rows: FlatRow[] = [];
  const seen = new Set<string>();
  const walk = (parentId: string, depth: number) => {
    for (const category of byParent.get(parentId) ?? []) {
      if (seen.has(category.external_id)) continue;
      seen.add(category.external_id);
      rows.push({ category, depth });
      walk(category.external_id, depth + 1);
    }
  };
  walk('', 0);
  // Orphans whose parent is not in the set still show up, at the end.
  for (const category of categories) {
    if (!seen.has(category.external_id)) {
      rows.push({ category, depth: 0 });
    }
  }
  return rows;
}

const styles: Record<string, React.CSSProperties> = {
  card: { background: '#fff', border: '1px solid #e2e8f0', borderRadius: 12, padding: 16, boxShadow: '0 1px 2px rgba(0,0,0,0.04)' },
  cardTitle: { fontSize: 15, fontWeight: 700, margin: '0 0 4px' },
  cardHint: { fontSize: 13, color: '#64748b', margin: '0 0 14px', lineHeight: 1.5 },
  button: { border: '1px solid #e2e8f0', background: '#fff', color: '#0f172a', borderRadius: 8, padding: '8px 14px', fontSize: 13, cursor: 'pointer', fontWeight: 600 },
  buttonPrimary: { border: '1px solid #2563eb', background: '#2563eb', color: '#fff' },
  badgeOn: { fontSize: 11, fontWeight: 700, color: '#15803d', background: '#dcfce7', borderRadius: 999, padding: '2px 8px' },
  badgeOff: { fontSize: 11, fontWeight: 700, color: '#64748b', background: '#f1f5f9', borderRadius: 999, padding: '2px 8px' },
  error: { color: '#b91c1c', fontSize: 13, marginTop: 10 },
  ok: { color: '#15803d', fontSize: 13, marginTop: 10 },
  tree: { display: 'flex', flexDirection: 'column', gap: 6, maxHeight: 320, overflowY: 'auto', border: '1px solid #e2e8f0', borderRadius: 8, padding: 12, marginTop: 12 },
  row: { display: 'flex', gap: 8, alignItems: 'center', flexWrap: 'wrap' },
};

export function BookPressImportSettings({ siteState }: { siteState: any }) {
  const siteId = resolveSiteId(siteState);
  const [settings, setSettings] = useState<ImportSettings | null>(null);
  const [mode, setMode] = useState('all');
  const [selected, setSelected] = useState<string[]>([]);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [saved, setSaved] = useState(false);

  const apply = useCallback((data: ImportSettings) => {
    setSettings(data);
    setMode(data.mode || 'all');
    setSelected(Array.isArray(data.category_refs) ? data.category_refs : []);
  }, []);

  const load = useCallback(async () => {
    if (!siteId) {
      setError('Không xác định được siteId.');
      return;
    }
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/import-settings`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      apply((payload?.data ?? payload ?? {}) as ImportSettings);
    } catch (e: any) {
      setError(e?.message ?? 'Không tải được cài đặt import.');
    } finally {
      setLoading(false);
    }
  }, [siteId, apply]);

  useEffect(() => {
    load();
  }, [load]);

  const rows = useMemo(() => flatten(settings?.categories ?? []), [settings]);

  const toggleRef = (ref: string, checked: boolean) => {
    setSelected((prev) => (checked ? [...prev, ref] : prev.filter((item) => item !== ref)));
  };

  const selectEnabled = () => {
    if (!settings) return;
    const known = new Set(settings.categories.map((category) => category.external_id));
    setSelected(settings.enabled_category_refs.filter((ref) => known.has(ref)));
  };

  const save = async () => {
    if (!siteId) return;
    setSaving(true);
    setError(null);
    setSaved(false);
    try {
      const res = await fetch(`/bookpress/api/${encodeURIComponent(siteId)}/catalog/import-settings`, {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ mode, category_refs: selected }),
      });
      let payload: any = null;
      try { payload = await res.json(); } catch { payload = null; }
      if (!res.ok || payload?.success === false) {
        throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      }
      apply((payload?.data ?? payload ?? {}) as ImportSettings);
      setSaved(true);
      setTimeout(() => setSaved(false), 2000);
    } catch (e: any) {
      setError(e?.message ?? 'Không lưu được cài đặt import.');
    } finally {
      setSaving(false);
    }
  };

  const modes: Array<{ value: string; label: string; hint: string }> = [
    { value: 'all', label: 'Tất cả sản phẩm', hint: 'Import mọi sản phẩm từ Nhanh.vn như trước.' },
    { value: 'enabled_categories', label: 'Chỉ danh mục đang bật trong BookPress', hint: 'Chỉ import sản phẩm thuộc danh mục is_active (gồm danh mục con). Bật/tắt is_active ở màn hình Danh mục & Thương hiệu.' },
    { value: 'selected', label: 'Chỉ các danh mục đã chọn', hint: 'Chỉ import sản phẩm thuộc các danh mục được tích bên dưới.' },
  ];

  return (
    <div style={styles.card}>
      <p style={styles.cardTitle}>Import sản phẩm từ Nhanh.vn theo danh mục</p>
      <p style={styles.cardHint}>
        Chọn phạm vi danh mục cho lần import Nhanh.vn tiếp theo của sub-site này.
        Sản phẩm ngoài phạm vi vẫn được import nhưng bị soft-delete (is_deleted) để giữ thông tin đơn hàng chính xác — chúng sẽ không hiện trên frontend và search. Kết quả import đếm số này là “soft_deleted”.
        {loading ? ' Đang tải…' : ''}
      </p>

      <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
        {modes.map((option) => (
          <label key={option.value} style={{ display: 'flex', gap: 8, alignItems: 'flex-start', fontSize: 13, cursor: 'pointer' }}>
            <input type="radio" name="bookpress-import-mode" checked={mode === option.value} onChange={() => setMode(option.value)} style={{ marginTop: 3 }} />
            <span>
              <strong>{option.label}</strong>
              <span style={{ display: 'block', color: '#64748b' }}>{option.hint}</span>
            </span>
          </label>
        ))}
      </div>

      {mode === 'selected' ? (
        <>
          <div style={{ ...styles.row, marginTop: 12 }}>
            <button type="button" style={styles.button} onClick={selectEnabled}>Chọn các danh mục đang bật</button>
            <button type="button" style={styles.button} onClick={() => setSelected([])}>Bỏ chọn tất cả</button>
            <span style={{ fontSize: 13, color: '#64748b' }}>{selected.length} danh mục đã chọn</span>
          </div>
          <div style={styles.tree}>
            {rows.length === 0 && !loading ? <span style={{ color: '#94a3b8', fontSize: 13 }}>Chưa có danh mục nào. Hãy import danh mục từ Nhanh.vn hoặc tạo danh mục trước.</span> : null}
            {rows.map(({ category, depth }) => (
              <label key={category.external_id} style={{ display: 'flex', gap: 8, alignItems: 'center', fontSize: 13, paddingLeft: depth * 18, cursor: 'pointer' }}>
                <input
                  type="checkbox"
                  checked={selected.includes(category.external_id)}
                  onChange={(event) => toggleRef(category.external_id, event.target.checked)}
                />
                <span style={{ flex: 1 }}>{category.name || category.external_id}</span>
                {category.is_active
                  ? <span style={styles.badgeOn}>Đang bật</span>
                  : <span style={styles.badgeOff}>Đang tắt</span>}
              </label>
            ))}
          </div>
        </>
      ) : null}

      {mode === 'enabled_categories' && settings ? (
        <p style={{ fontSize: 13, color: '#64748b', marginTop: 12 }}>
          Đang bật {settings.enabled_category_refs.length} danh mục (gồm danh mục con của danh mục đang bật).
        </p>
      ) : null}

      <div style={{ ...styles.row, marginTop: 16 }}>
        <button type="button" style={{ ...styles.button, ...styles.buttonPrimary }} disabled={saving || loading} onClick={() => void save()}>
          {saving ? 'Đang lưu…' : saved ? 'Đã lưu!' : 'Lưu cài đặt import'}
        </button>
        <button type="button" style={styles.button} disabled={saving || loading} onClick={() => void load()}>Tải lại</button>
      </div>
      {error ? <p style={styles.error}>{error}</p> : null}
      {saved ? <p style={styles.ok}>Đã lưu phạm vi import cho sub-site này.</p> : null}
    </div>
  );
}
