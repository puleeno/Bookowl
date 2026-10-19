import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag } from 'antd';
import { UserOutlined, SettingOutlined } from '@ant-design/icons';

interface Depot {
  id: number;
  business_id: string;
  name: string;
  code: string;
  type: number;
  address: string;
  mobile: string;
  email: string;
  manager_id: number;
  status: number;
  created_at: number;
  updated_at: number;
  payload: string;
}

const DepotsScreen: React.FC = () => {
  const { data: depots = [], isLoading } = useQuery({
    queryKey: ['depots'],
    queryFn: async () => {
      const res = await fetch('/api/admin/depots');
      if (!res.ok) throw new Error('Failed to fetch depots');
      return res.json() as Promise<Depot[]>;
    },
  });

  const columns = [
    { title: 'Mã', dataIndex: 'code', key: 'code' },
    { title: 'Tên kho', dataIndex: 'name', key: 'name' },
    { title: 'Địa chỉ', dataIndex: 'address', key: 'address' },
    { title: 'Điện thoại', dataIndex: 'mobile', key: 'mobile' },
    { title: 'Email', dataIndex: 'email', key: 'email' },
    { title: 'Quản lý', dataIndex: 'manager_id', key: 'manager_id', render: (v: number) => v || '—' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Kho hàng / Điểm bán</h2>
      <Table
        dataSource={depots}
        columns={columns}
        loading={isLoading}
        rowKey="id"
        pagination={{ pageSize: 20 }}
      />
    </div>
  );
};

export default DepotsScreen;