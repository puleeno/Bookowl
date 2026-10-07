import React, { useState } from 'react';
import { X, ShoppingBag, Truck, CreditCard, ShieldCheck, CheckCircle, Tag } from 'lucide-react';
import { BookInfo, OrderItem } from '../types';

interface BuyBookModalProps {
  isOpen: boolean;
  book: BookInfo | null;
  onClose: () => void;
  onConfirmOrder: (order: OrderItem) => void;
}

export const BuyBookModal: React.FC<BuyBookModalProps> = ({
  isOpen,
  book,
  onClose,
  onConfirmOrder,
}) => {
  const [quantity, setQuantity] = useState(1);
  const [recipientName, setRecipientName] = useState('Phan Vn Ho�ng');
  const [phone, setPhone] = useState('0988 123 456');
  const [address, setAddress] = useState('S 123 ng S�ch, Phng Bn Ngh�, Qun 1, TP.HCM');
  const [paymentMethod, setPaymentMethod] = useState<'COD' | 'MoMo' | 'VNPay' | 'Th ATM'>('COD');
  const [voucherCode, setVoucherCode] = useState('');
  const [discountAmount, setDiscountAmount] = useState(0);
  const [voucherSuccess, setVoucherSuccess] = useState('');
  const [isSuccess, setIsSuccess] = useState(false);

  if (!isOpen || !book) return null;

  const formatPrice = (amount: number) => {
    return new Intl.NumberFormat('vi-VN').format(amount);
  };

  const handleApplyVoucher = () => {
    const code = voucherCode.trim().toUpperCase();
    if (code === 'BOOKTOWN' || code === 'FREESHIP') {
      setDiscountAmount(15000);
      setVoucherSuccess('� �p dng m� gim 15.000 Ph� vn chuyn!');
    } else if (code === 'GIAM20K') {
      setDiscountAmount(20000);
      setVoucherSuccess('� �p dng m� gim 20.000!');
    } else {
      alert('M� gim gi� kh�ng hp l. Th nhp: BOOKTOWN hoc GIAM20K');
    }
  };

  const shippingFee = 15000;
  const subtotal = book.price * quantity;
  const total = Math.max(0, subtotal + shippingFee - discountAmount);

  const handleSubmitOrder = (e: React.FormEvent) => {
    e.preventDefault();
    const newOrder: OrderItem = {
      id: 'ORD-' + Math.floor(100000 + Math.random() * 900000),
      bookTitle: book.title,
      bookImage: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
      price: book.price,
      quantity,
      sellerName: book.publisher || 'Nh� S�ch Tri Thc',
      status: 'ang x l�',
      date: new Date().toLocaleDateString('vi-VN'),
      recipientName,
      phone,
      address,
      paymentMethod,
    };

    setIsSuccess(true);
    setTimeout(() => {
      onConfirmOrder(newOrder);
      setIsSuccess(false);
      onClose();
    }, 1500);
  };

  return (
    <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3">
      <div className="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl flex flex-col max-h-[92vh] animate-in fade-in zoom-in-95">
        {/* Header */}
        <div className="px-5 py-3 border-b border-gray-100 flex items-center justify-between bg-rose-50/50">
          <h2 className="text-sm font-bold text-gray-900 flex items-center gap-2">
            <ShoppingBag className="w-4 h-4 text-rose-500" />
            X�c nhn t mua s�ch
          </h2>
          <button
            onClick={onClose}
            className="p-1 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-200 transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {isSuccess ? (
          <div className="p-8 text-center flex flex-col items-center justify-center space-y-3 my-auto">
            <CheckCircle className="w-16 h-16 text-emerald-500 animate-bounce" />
            <h3 className="text-lg font-bold text-gray-900">t H�ng Th�nh C�ng!</h3>
            <p className="text-xs text-gray-600 max-w-xs">
              n h�ng cun <strong>"{book.title}"</strong> � c chuyn n nh� s�ch.
            </p>
            <p className="text-[11px] text-blue-600 font-semibold">
              Kim tra trng th�i n h�ng ti mc "C� nh�n"
            </p>
          </div>
        ) : (
          <form onSubmit={handleSubmitOrder} className="p-4 overflow-y-auto space-y-4">
            {/* Book Info Summary Card */}
            <div className="flex space-x-3 p-3 bg-gray-50 rounded-xl border border-gray-100">
              <img
                src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=200"
                alt={book.title}
                className="w-14 h-18 object-cover rounded-lg shadow-xs flex-shrink-0"
              />
              <div className="flex-1 min-w-0">
                <h3 className="font-bold text-gray-900 text-xs truncate">{book.title}</h3>
                <p className="text-[11px] text-gray-500 mt-0.5">T�c gi: {book.authorName}</p>
                <div className="flex items-center justify-between mt-2">
                  <span className="text-sm font-bold text-rose-600">
                    {formatPrice(book.price)}
                  </span>

                  {/* Quantity Controls */}
                  <div className="flex items-center border border-gray-200 rounded-lg bg-white overflow-hidden">
                    <button
                      type="button"
                      onClick={() => setQuantity(Math.max(1, quantity - 1))}
                      className="px-2 py-0.5 text-xs text-gray-600 hover:bg-gray-100 font-bold"
                    >
                      -
                    </button>
                    <span className="px-2 text-xs font-semibold text-gray-800">
                      {quantity}
                    </span>
                    <button
                      type="button"
                      onClick={() => setQuantity(quantity + 1)}
                      className="px-2 py-0.5 text-xs text-gray-600 hover:bg-gray-100 font-bold"
                    >
                      +
                    </button>
                  </div>
                </div>
              </div>
            </div>

            {/* Shipping Info */}
            <div className="space-y-2">
              <label className="block text-xs font-bold text-gray-800 flex items-center gap-1">
                <Truck className="w-3.5 h-3.5 text-blue-600" />
                Th�ng tin ngi nhn & a ch giao
              </label>
              <div className="grid grid-cols-2 gap-2">
                <input
                  type="text"
                  required
                  placeholder="H t�n"
                  value={recipientName}
                  onChange={(e) => setRecipientName(e.target.value)}
                  className="text-xs px-2.5 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
                <input
                  type="tel"
                  required
                  placeholder="S in thoi"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  className="text-xs px-2.5 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
              </div>
              <input
                type="text"
                required
                placeholder="a ch nhn h�ng y "
                value={address}
                onChange={(e) => setAddress(e.target.value)}
                className="w-full text-xs px-2.5 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500"
              />
            </div>

            {/* Voucher Discount Code */}
            <div>
              <label className="block text-xs font-semibold text-gray-700 mb-1 flex items-center gap-1">
                <Tag className="w-3.5 h-3.5 text-amber-500" />
                M� gim gi� (Nhp BOOKTOWN)
              </label>
              <div className="flex space-x-2">
                <input
                  type="text"
                  placeholder="Nhp m� gim..."
                  value={voucherCode}
                  onChange={(e) => setVoucherCode(e.target.value)}
                  className="flex-1 text-xs px-2.5 py-1.5 border border-gray-200 rounded-lg uppercase font-mono focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
                <button
                  type="button"
                  onClick={handleApplyVoucher}
                  className="px-3 py-1.5 bg-gray-900 text-white font-semibold text-xs rounded-lg hover:bg-black transition-colors"
                >
                  �p dng
                </button>
              </div>
              {voucherSuccess && (
                <p className="text-[10px] text-emerald-600 font-medium mt-1">
                   {voucherSuccess}
                </p>
              )}
            </div>

            {/* Payment Method Selector */}
            <div>
              <label className="block text-xs font-bold text-gray-800 mb-1.5 flex items-center gap-1">
                <CreditCard className="w-3.5 h-3.5 text-purple-600" />
                Phng thc thanh to�n
              </label>
              <div className="grid grid-cols-2 gap-2 text-xs">
                {[
                  { id: 'COD', label: ' Tin mt (COD)' },
                  { id: 'MoMo', label: ' V� MoMo' },
                  { id: 'VNPay', label: ' VNPay QR' },
                  { id: 'Th ATM', label: ' Ng�n H�ng' },
                ].map((item) => (
                  <button
                    key={item.id}
                    type="button"
                    onClick={() => setPaymentMethod(item.id as any)}
                    className={`py-2 px-3 rounded-lg border text-left font-medium transition-all ${
                      paymentMethod === item.id
                        ? 'border-blue-600 bg-blue-50/50 text-blue-700 font-bold ring-1 ring-blue-500'
                        : 'border-gray-200 text-gray-700 hover:bg-gray-50'
                    }`}
                  >
                    {item.label}
                  </button>
                ))}
              </div>
            </div>

            {/* Order Total Breakdown */}
            <div className="bg-gray-50 p-3 rounded-xl border border-gray-100 text-xs space-y-1.5">
              <div className="flex justify-between text-gray-600">
                <span>Tm t�nh ({quantity} cun):</span>
                <span>{formatPrice(subtotal)}</span>
              </div>
              <div className="flex justify-between text-gray-600">
                <span>Ph� vn chuyn:</span>
                <span>{formatPrice(shippingFee)}</span>
              </div>
              {discountAmount > 0 && (
                <div className="flex justify-between text-emerald-600 font-medium">
                  <span>Gim gi� Voucher:</span>
                  <span>-{formatPrice(discountAmount)}</span>
                </div>
              )}
              <div className="pt-2 border-t border-gray-200 flex justify-between items-center">
                <span className="font-bold text-gray-900 text-sm">Tng thanh to�n:</span>
                <span className="font-extrabold text-rose-600 text-base">
                  {formatPrice(total)}
                </span>
              </div>
            </div>

            {/* Submit Button */}
            <button
              type="submit"
              className="w-full py-3 bg-rose-500 hover:bg-rose-600 active:scale-[0.99] text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-200 transition-all flex items-center justify-center gap-2"
            >
              <ShieldCheck className="w-4 h-4" />
              X�c Nhn t H�ng ({formatPrice(total)})
            </button>
          </form>
        )}
      </div>
    </div>
  );
};
