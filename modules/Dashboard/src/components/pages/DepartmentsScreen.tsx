import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag } from 'antd';

interface Department {
  id: number;
  business_id: string;
  name: string;
  code: string;
  parent_id: number;
  level: number;
  status: number;
  sort_order: number;
  created_at: number;
  updated_at: number;
  payload: string;
}

const DepartmentsScreen: React.FC = () => {
  const { data: departments = [], isLoading } = useQuery({
    queryKey: ['departments'],
    queryFn: async () => {
      const res = await fetch('/api/admin/departments');
      if (!res.ok) throw new Error('Failed to fetch departments');
      return res.json() as Promise<Department[]>;
    },
  });

  const columns = [
    { title: 'Mã', dataIndex: 'code', key: 'code' },
    { title: 'Tên phòng ban', dataIndex: 'name', key: 'name' },
    { title: 'Phòng cha', dataIndex: 'parent_id', key: 'parent_id', render: (v: number) => v || '—' },
    { title: 'Cấp', dataIndex: 'level', key: 'level' },
    { title: 'Thứ tự', dataIndex: 'sort_order', key: 'sort_order' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Phòng ban / Bộ phận</h2>
      <Table
        dataSource={departments}
        columns={columns}
        loading={isLoading}
        rowKey="id"
        pagination={{ pageSize: 20 }}
      />
    </div>
  );
};

export default DepartmentsScreen;