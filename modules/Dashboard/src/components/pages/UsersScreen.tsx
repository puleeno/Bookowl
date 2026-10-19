import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag, Button, Modal, Form, Input, Select } from 'antd';
import { PlusOutlined, EditOutlined, DeleteOutlined } from '@ant-design/icons';

interface BusinessUser {
  id: number;
  business_id: string;
  username: string;
  full_name: string;
  email: string;
  mobile: string;
  role_name: string;
  depots: string;
  status: number;
  created_at: number;
  updated_at: number;
  payload: string;
}

const UsersScreen: React.FC = () => {
  const { data: users = [], isLoading } = useQuery({
    queryKey: ['business_users'],
    queryFn: async () => {
      const res = await fetch('/api/admin/business-users');
      if (!res.ok) throw new Error('Failed to fetch users');
      return res.json() as Promise<BusinessUser[]>;
    },
  });

  const columns = [
    { title: 'Tên đăng nhập', dataIndex: 'username', key: 'username' },
    { title: 'Họ tên', dataIndex: 'full_name', key: 'full_name' },
    { title: 'Email', dataIndex: 'email', key: 'email' },
    { title: 'Điện thoại', dataIndex: 'mobile', key: 'mobile' },
    { title: 'Vai trò', dataIndex: 'role_name', key: 'role_name' },
    { title: 'Kho phân quyền', dataIndex: 'depots', key: 'depots', render: (v: string) => v || 'Tất cả' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Nhân viên doanh nghiệp</h2>
      <Table
        dataSource={users}
        columns={columns}
        loading={isLoading}
        rowKey="id"
        pagination={{ pageSize: 20 }}
      />
    </div>
  );
};

export default UsersScreen;