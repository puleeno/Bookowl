export function formatNumber(num: number): string {
  if (num === null || num === undefined) return '0';
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toLocaleString('vi-VN');
}

export function formatCurrency(amount: number, currency = 'VND'): string {
  return new Intl.NumberFormat('vi-VN', {
    style: 'currency',
    currency,
    minimumFractionDigits: 0,
  }).format(amount);
}

export function formatDate(timestamp: number): string {
  if (!timestamp) return '-';
  const date = new Date(timestamp);
  return date.toLocaleDateString('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function formatDateOnly(timestamp: number): string {
  if (!timestamp) return '-';
  const date = new Date(timestamp);
  return date.toLocaleDateString('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  });
}

export function formatRelativeTime(timestamp: number): string {
  if (!timestamp) return '-';
  const now = Date.now();
  const diff = now - timestamp;
  const seconds = Math.floor(diff / 1000);
  const minutes = Math.floor(seconds / 60);
  const hours = Math.floor(minutes / 60);
  const days = Math.floor(hours / 24);

  if (seconds < 60) return 'Vừa xong';
  if (minutes < 60) return `${minutes} phút trước`;
  if (hours < 24) return `${hours} giờ trước`;
  if (days < 7) return `${days} ngày trước`;
  return formatDateOnly(timestamp);
}

export function formatPoints(points: number): string {
  return formatNumber(points) + ' điểm';
}

export function getStatusConfig(status: string) {
  const configs: Record<string, { label: string; color: string; bgColor: string; icon: string }> = {
    active: { label: 'Hoạt động', color: 'text-green-700', bgColor: 'bg-green-100', icon: '✓' },
    inactive: { label: 'Tạm dừng', color: 'text-gray-700', bgColor: 'bg-gray-100', icon: '✕' },
    pending: { label: 'Chờ duyệt', color: 'text-amber-700', bgColor: 'bg-amber-100', icon: '⏳' },
    confirmed: { label: 'Đã xác nhận', color: 'text-blue-700', bgColor: 'bg-blue-100', icon: '✓' },
    shipped: { label: 'Đang giao', color: 'text-purple-700', bgColor: 'bg-purple-100', icon: '🚚' },
    delivered: { label: 'Đã nhận', color: 'text-green-700', bgColor: 'bg-green-100', icon: '✓' },
    cancelled: { label: 'Đã hủy', color: 'text-red-700', bgColor: 'bg-red-100', icon: '✕' },
    rejected: { label: 'Từ chối', color: 'text-red-700', bgColor: 'bg-red-100', icon: '✕' },
  };
  return configs[status] || { label: status, color: 'text-gray-700', bgColor: 'bg-gray-100', icon: '?' };
}