import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag, Tabs } from 'antd';

interface Promotion {
  id: number;
  business_id: string;
  code: string;
  name: string;
  type: number;
  value: number;
  min_order: number;
  max_discount: number;
  start_at: number;
  end_at: number;
  status: number;
  usage_limit: number;
  used_count: number;
  note: string;
  created_at: number;
  updated_at: number;
  payload: string;
}

interface Coupon {
  id: number;
  business_id: string;
  promotion_id: number;
  code: string;
  status: number;
  usage_limit: number;
  used_count: number;
  customer_id: number;
  start_at: number;
  end_at: number;
  created_at: number;
  payload: string;
}

interface PriceList {
  id: number;
  business_id: string;
  code: string;
  name: string;
  status: number;
  start_at: number;
  end_at: number;
  note: string;
  created_at: number;
  updated_at: number;
  payload: string;
}

const PromotionsScreen: React.FC = () => {
  const { data: promotions = [], isLoading: loadingPromotions } = useQuery({
    queryKey: ['promotions'],
    queryFn: async () => {
      const res = await fetch('/api/admin/promotions');
      if (!res.ok) throw new Error('Failed to fetch promotions');
      return res.json() as Promise<Promotion[]>;
    },
  });

  const { data: coupons = [], isLoading: loadingCoupons } = useQuery({
    queryKey: ['coupons'],
    queryFn: async () => {
      const res = await fetch('/api/admin/coupons');
      if (!res.ok) throw new Error('Failed to fetch coupons');
      return res.json() as Promise<Coupon[]>;
    },
  });

  const { data: priceLists = [], isLoading: loadingPriceLists } = useQuery({
    queryKey: ['price_lists'],
    queryFn: async () => {
      const res = await fetch('/api/admin/price-lists');
      if (!res.ok) throw new Error('Failed to fetch price lists');
      return res.json() as Promise<PriceList[]>;
    },
  });

  const promoColumns = [
    { title: 'Mã', dataIndex: 'code', key: 'code' },
    { title: 'Tên', dataIndex: 'name', key: 'name' },
    { title: 'Loại', dataIndex: 'type', key: 'type', render: (v: number) => v === 1 ? 'Phần trăm' : 'Số tiền' },
    { title: 'Giá trị', dataIndex: 'value', key: 'value', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Đơn tối thiểu', dataIndex: 'min_order', key: 'min_order', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Giảm tối đa', dataIndex: 'max_discount', key: 'max_discount', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Từ', dataIndex: 'start_at', key: 'start_at', render: (v: number) => new Date(v * 1000).toLocaleDateString('vi-VN') },
    { title: 'Đến', dataIndex: 'end_at', key: 'end_at', render: (v: number) => v ? new Date(v * 1000).toLocaleDateString('vi-VN') : '—' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
  ];

  const couponColumns = [
    { title: 'Mã coupon', dataIndex: 'code', key: 'code' },
    { title: 'Chương trình', dataIndex: 'promotion_id', key: 'promotion_id' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
    { title: 'Hạn dùng', dataIndex: 'usage_limit', key: 'usage_limit' },
    { title: 'Đã dùng', dataIndex: 'used_count', key: 'used_count' },
    { title: 'Khách hàng ID', dataIndex: 'customer_id', key: 'customer_id' },
  ];

  const priceListColumns = [
    { title: 'Mã', dataIndex: 'code', key: 'code' },
    { title: 'Tên', dataIndex: 'name', key: 'name' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
    { title: 'Từ', dataIndex: 'start_at', key: 'start_at', render: (v: number) => new Date(v * 1000).toLocaleDateString('vi-VN') },
    { title: 'Đến', dataIndex: 'end_at', key: 'end_at', render: (v: number) => v ? new Date(v * 1000).toLocaleDateString('vi-VN') : '—' },
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Khuyến mãi / Mã giảm giá / Bảng giá</h2>
      <Tabs defaultActiveKey="promotions">
        <Tabs.TabPane tab="Chương trình KM" key="promotions">
          <Table
            dataSource={promotions}
            columns={promoColumns}
            loading={loadingPromotions}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
        <Tabs.TabPane tab="Mã giảm giá" key="coupons">
          <Table
            dataSource={coupons}
            columns={couponColumns}
            loading={loadingCoupons}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
        <Tabs.TabPane tab="Bảng giá" key="price_lists">
          <Table
            dataSource={priceLists}
            columns={priceListColumns}
            loading={loadingPriceLists}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
      </Tabs>
    </div>
  );
};

export default PromotionsScreen;