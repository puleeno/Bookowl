import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag } from 'antd';

interface InventoryMovement {
  id: number;
  business_id: string;
  code: string;
  type: number;
  supplier_id: number;
  depot_id: number;
  user_id: number;
  warehouse_id: number;
  total_amount: number;
  total_quantity: number;
  note: string;
  status: number;
  created_at: number;
  updated_at: number;
  payload: string;
}

const InventoryScreen: React.FC = () => {
  const { data: movements = [], isLoading } = useQuery({
    queryKey: ['inventory'],
    queryFn: async () => {
      const res = await fetch('/api/admin/inventory');
      if (!res.ok) throw new Error('Failed to fetch inventory');
      return res.json() as Promise<InventoryMovement[]>;
    },
  });

  const typeLabels: Record<number, string> = { 1: 'Nhập từ NCC', 2: 'Xuất cho NCC', 3: 'Nhập khác', 4: 'Xuất khác' };
  const statusLabels: Record<number, string> = { 0: 'Đã xóa', 1: 'Mới', 2: 'Đã duyệt', 3: 'Hoàn tất' };

  const columns = [
    { title: 'Mã phiếu', dataIndex: 'code', key: 'code' },
    { title: 'Loại', dataIndex: 'type', key: 'type', render: (v: number) => typeLabels[v] || v },
    { title: 'NCC ID', dataIndex: 'supplier_id', key: 'supplier_id' },
    { title: 'Kho ID', dataIndex: 'depot_id', key: 'depot_id' },
    { title: 'Số lượng', dataIndex: 'total_quantity', key: 'total_quantity' },
    { title: 'Thành tiền', dataIndex: 'total_amount', key: 'total_amount', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 3 ? 'green' : v === 2 ? 'blue' : v === 1 ? 'orange' : 'red'}> {statusLabels[v] || v} </Tag>
    )},
    { title: 'Ghi chú', dataIndex: 'note', key: 'note' },
    { title: 'Ngày tạo', dataIndex: 'created_at', key: 'created_at', render: (v: number) => new Date(v * 1000).toLocaleString('vi-VN') },
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Nhập / Xuất kho</h2>
      <Table
        dataSource={movements}
        columns={columns}
        loading={isLoading}
        rowKey="id"
        pagination={{ pageSize: 20 }}
      />
    </div>
  );
};

export default InventoryScreen;