import { useState } from 'react';
import { CheckCircle2, Minus, Plus, X, LogIn } from 'lucide-react';
import { formatNumber } from '../utils/formatters';
import { loginUrl } from './publicState';
import { useToast } from '../components/Toast';

interface RedeemModalProps {
  gift: any;
  slug: string;
  apiBase: string;
  currencySymbol: string;
  currencyLabel: string;
  balance: number;
  onClose: () => void;
  onSuccess: () => void;
}

/**
 * Redeem confirmation dialog, styled after the reference app's
 * GiftRedeemModal: quantity stepper, shipping details, then a receipt panel.
 */
export function RedeemModal({
  gift,
  slug,
  apiBase,
  currencySymbol,
  currencyLabel,
  balance,
  onClose,
  onSuccess,
}: RedeemModalProps) {
  const { toast } = useToast();
  const [quantity, setQuantity] = useState(1);
  const [name, setName] = useState('');
  const [mobile, setMobile] = useState('');
  const [address, setAddress] = useState('');
  const [note, setNote] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [needsLogin, setNeedsLogin] = useState(false);
  const [receipt, setReceipt] = useState<any>(null);

  if (!gift) return null;

  const totalCost = (Number(gift.points_cost) || 0) * quantity;
  const maxPerCustomer = Number(gift.max_per_customer) || 1;
  const remaining = balance - totalCost;

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    setNeedsLogin(false);
    setSubmitting(true);

    try {
      const res = await fetch(`${apiBase}/customer/redeem`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          royalty_external_id: slug,
          gift_external_id: gift.external_id,
          quantity,
          shipping_info: { name, mobile, address, note },
        }),
      });

      const body = await res.json().catch(() => null);

      if (res.status === 401) {
        setNeedsLogin(true);
        setError('Vui lòng đăng nhập để đổi quà.');
        return;
      }

      if (!res.ok) {
        setError(body?.error || 'Không thể đổi quà lúc này. Vui lòng thử lại.');
        return;
      }

      setReceipt(body);
      toast({ type: 'success', message: `Đã đổi "${gift.title}" thành công!` });
    } catch {
      setError('Không thể kết nối máy chủ. Vui lòng thử lại.');
    } finally {
      setSubmitting(false);
    }
  }

  function handleDone() {
    onSuccess();
    onClose();
  }

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
      role="dialog"
      aria-modal="true"
      aria-labelledby="redeem-modal-title"
      onClick={e => {
        if (e.target === e.currentTarget && !submitting) onClose();
      }}
    >
      <div className="bg-white border border-line rounded-xl max-w-lg w-full overflow-hidden shadow-xl max-h-[90vh] overflow-y-auto">
        <div className="flex items-center justify-between px-6 py-4 border-b border-line sticky top-0 bg-white">
          <h3 id="redeem-modal-title" className="font-serif text-xl font-semibold text-ink">
            {receipt ? 'Đổi quà thành công' : 'Xác nhận đổi quà'}
          </h3>
          <button
            type="button"
            onClick={onClose}
            aria-label="Đóng cửa sổ"
            className="p-2 rounded-lg text-muted hover:bg-cream cursor-pointer"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {receipt ? (
          <div className="p-6 space-y-5">
            <div className="flex items-start gap-3 p-4 rounded-lg bg-forest-soft border border-forest/20">
              <CheckCircle2 className="w-5 h-5 text-forest shrink-0 mt-0.5" />
              <div className="text-sm text-ink">
                <p className="font-semibold">
                  Đã khấu trừ {formatNumber(receipt.points_spent || totalCost)} {currencyLabel} của bạn
                </p>
                <p className="text-muted mt-1">
                  Đơn đổi quà <strong>{gift.title}</strong> × {receipt.quantity || quantity} đang chờ xử lý.
                </p>
              </div>
            </div>

            <div className="border border-line rounded-lg p-4 space-y-2.5 text-sm">
              <div className="flex justify-between gap-4">
                <span className="text-muted">Mã đơn</span>
                <span className="font-mono font-semibold text-forest">{receipt.id}</span>
              </div>
              <div className="flex justify-between gap-4">
                <span className="text-muted">Quà tặng</span>
                <span className="font-medium text-right">
                  {gift.title} × {receipt.quantity || quantity}
                </span>
              </div>
              {receipt.shipping_name && (
                <div className="flex justify-between gap-4">
                  <span className="text-muted">Nhận quà</span>
                  <span className="text-right max-w-[260px]">
                    {receipt.shipping_name}
                    {receipt.shipping_mobile ? ` · ${receipt.shipping_mobile}` : ''}
                  </span>
                </div>
              )}
              {receipt.shipping_address && (
                <div className="flex justify-between gap-4">
                  <span className="text-muted">Địa chỉ</span>
                  <span className="text-right max-w-[260px]">{receipt.shipping_address}</span>
                </div>
              )}
              <div className="flex justify-between gap-4 pt-2 border-t border-line">
                <span className="text-muted">Số dư còn lại</span>
                <span className="font-mono font-semibold tabular-nums">
                  {formatNumber(Math.max(0, remaining))} {currencyLabel}
                </span>
              </div>
            </div>

            <button
              type="button"
              onClick={handleDone}
              className="w-full py-2.5 px-4 bg-forest hover:bg-forest-hover text-white text-sm font-medium rounded-lg transition-colors cursor-pointer"
            >
              Hoàn tất
            </button>
          </div>
        ) : (
          <form onSubmit={handleSubmit} className="p-6 space-y-4">
            {/* Gift summary */}
            <div className="flex gap-4 p-3 bg-cream rounded-lg border border-line">
              {gift.image ? (
                <img src={gift.image} alt="" className="w-16 h-16 rounded-md object-cover shrink-0" />
              ) : (
                <div className="w-16 h-16 rounded-md bg-forest-soft flex items-center justify-center shrink-0 text-2xl">
                  🎁
                </div>
              )}
              <div className="min-w-0">
                <p className="font-semibold text-ink line-clamp-1">{gift.title}</p>
                <p className="text-sm text-muted line-clamp-2">{gift.description}</p>
                <p className="text-sm font-bold text-forest mt-1 tabular-nums">
                  {currencySymbol} {formatNumber(gift.points_cost)} / phần
                </p>
              </div>
            </div>

            {maxPerCustomer > 1 && (
              <div className="flex items-center justify-between">
                <span className="text-sm font-medium text-gray-700">Số lượng</span>
                <div className="flex items-center gap-3">
                  <button
                    type="button"
                    onClick={() => setQuantity(q => Math.max(1, q - 1))}
                    className="w-8 h-8 rounded-lg border border-line flex items-center justify-center hover:bg-cream disabled:opacity-40"
                    disabled={quantity <= 1}
                    aria-label="Giảm"
                  >
                    <Minus className="w-4 h-4" />
                  </button>
                  <span className="w-8 text-center font-semibold tabular-nums">{quantity}</span>
                  <button
                    type="button"
                    onClick={() => setQuantity(q => Math.min(maxPerCustomer, q + 1))}
                    className="w-8 h-8 rounded-lg border border-line flex items-center justify-center hover:bg-cream disabled:opacity-40"
                    disabled={quantity >= maxPerCustomer}
                    aria-label="Tăng"
                  >
                    <Plus className="w-4 h-4" />
                  </button>
                </div>
              </div>
            )}

            <div className="space-y-3">
              <div>
                <label className="label" htmlFor="redeem-name">
                  Tên người nhận *
                </label>
                <input
                  id="redeem-name"
                  className="input"
                  value={name}
                  onChange={e => setName(e.target.value)}
                  required
                  placeholder="Nguyễn Văn A"
                />
              </div>
              <div>
                <label className="label" htmlFor="redeem-mobile">
                  Số điện thoại *
                </label>
                <input
                  id="redeem-mobile"
                  className="input"
                  value={mobile}
                  onChange={e => setMobile(e.target.value)}
                  required
                  inputMode="tel"
                  placeholder="0901 234 567"
                />
              </div>
              <div>
                <label className="label" htmlFor="redeem-address">
                  Địa chỉ nhận quà *
                </label>
                <input
                  id="redeem-address"
                  className="input"
                  value={address}
                  onChange={e => setAddress(e.target.value)}
                  required
                  placeholder="Số nhà, đường, quận/huyện, tỉnh/thành"
                />
              </div>
              <div>
                <label className="label" htmlFor="redeem-note">
                  Ghi chú
                </label>
                <textarea
                  id="redeem-note"
                  className="input"
                  rows={2}
                  value={note}
                  onChange={e => setNote(e.target.value)}
                  placeholder="Lời nhắn (không bắt buộc)"
                />
              </div>
            </div>

            {/* Totals */}
            <div className="border-t border-line pt-3 space-y-1.5 text-sm">
              <div className="flex justify-between">
                <span className="text-muted">Tổng cần trả</span>
                <span className="font-semibold text-forest tabular-nums">
                  {formatNumber(totalCost)} {currencyLabel}
                </span>
              </div>
              <div className="flex justify-between">
                <span className="text-muted">Số dư của bạn</span>
                <span className={`tabular-nums ${remaining < 0 ? 'text-red-600 font-semibold' : 'text-ink'}`}>
                  {formatNumber(balance)} {currencyLabel}
                  {remaining >= 0 && <> (còn lại {formatNumber(remaining)})</>}
                </span>
              </div>
            </div>

            {error && (
              <div className="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                {error}
                {needsLogin && (
                  <a href={loginUrl()} className="ml-2 font-semibold underline inline-flex items-center gap-1">
                    <LogIn className="w-3.5 h-3.5" /> Đăng nhập
                  </a>
                )}
              </div>
            )}

            <div className="flex gap-3">
              <button
                type="button"
                onClick={onClose}
                className="flex-1 btn-secondary justify-center"
                disabled={submitting}
              >
                Quay lại
              </button>
              <button
                type="submit"
                className="flex-1 btn-primary justify-center"
                disabled={submitting || remaining < 0}
              >
                {submitting ? 'Đang xử lý…' : `Đổi ${formatNumber(totalCost)} ${currencyLabel}`}
              </button>
            </div>
          </form>
        )}
      </div>
    </div>
  );
}
