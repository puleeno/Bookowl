import React, { useEffect, useRef, useState } from 'react';
import Editor from '@toast-ui/editor';
import '@toast-ui/editor/dist/toastui-editor.css';
import { bpApiUrl } from './urls';

export function BookPressProductEdit({ siteState }: { siteState: any }) {
  const siteId = siteState?.siteId || '';
  const hash = window.location.hash;
  const idMatch = hash.match(/bookpress-product-edit\/?(\d+)/);
  const productId = idMatch ? idMatch[1] : '';
  const editorRef = useRef<HTMLDivElement>(null);
  const editorInstance = useRef<any>(null);
  const [product, setProduct] = useState<any>(null);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    if (!productId || !siteId) return;
    fetch(bpApiUrl(`/catalog/products/${productId}`), { credentials: 'same-origin' })
      .then((r) => r.json())
      .then((p) => setProduct(p?.data ?? p))
      .catch((e) => setError(e?.message || 'load failed'));
  }, [productId, siteId]);

  useEffect(() => {
    if (!editorRef.current || editorInstance.current) return;
    editorInstance.current = new Editor({
      el: editorRef.current,
      height: '500px',
      initialEditType: 'wysiwyg',
      previewStyle: 'vertical',
    });
  }, []);

  useEffect(() => {
    if (product && editorInstance.current) {
      editorInstance.current.setMarkdown(product.description || '');
    }
  }, [product]);

  const save = async () => {
    if (!product) return;
    setSaving(true);
    setError('');
    try {
      const md = editorInstance.current?.getMarkdown?.() || '';
      const res = await fetch(bpApiUrl(`/catalog/products/${productId}`), {
        method: 'PUT',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...product, description: md }),
      });
      const payload = await res.json().catch(() => null);
      if (!res.ok || payload?.success === false) throw new Error(payload?.error || payload?.message || `HTTP ${res.status}`);
      window.location.hash = '#/bookpress-catalog';
    } catch (e: any) {
      setError(e?.message || 'save failed');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div style={{ padding: 24, minHeight: '100vh' }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 16 }}>
        <h1 style={{ margin: 0 }}>Chỉnh sửa sản phẩm {product?.name || ''}</h1>
        <div>
          <button onClick={() => (window.location.hash = '#/bookpress-catalog')} style={{ marginRight: 8 }}>Quay lại</button>
          <button onClick={save} disabled={saving}>{saving ? 'Đang lưu...' : 'Lưu'}</button>
        </div>
      </div>
      {error && <div style={{ color: 'red', marginBottom: 12 }}>{error}</div>}
      <div ref={editorRef} />
    </div>
  );
}
