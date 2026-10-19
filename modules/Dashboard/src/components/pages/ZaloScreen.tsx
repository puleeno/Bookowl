import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag, Button, Modal, Form, Input, message } from 'antd';
import { PlusOutlined, SendOutlined } from '@ant-design/icons';

interface ZaloOA {
  id: number;
  business_id: string;
  oa_id: string;
  name: string;
  app_id: string;
  secret_key: string;
  access_token: string;
  refresh_token: string;
  expires_at: number;
  status: number;
  created_at: number;
  updated_at: number;
  payload: string;
}

const ZaloScreen: React.FC = () => {
  const { data: oas = [], isLoading } = useQuery({
    queryKey: ['zalo_oa'],
    queryFn: async () => {
      const res = await fetch('/api/admin/zalo/oa');
      if (!res.ok) throw new Error('Failed to fetch Zalo OA');
      return res.json() as Promise<ZaloOA[]>;
    },
  });

  const columns = [
    { title: 'OA ID', dataIndex: 'oa_id', key: 'oa_id' },
    { title: 'Tên', dataIndex: 'name', key: 'name' },
    { title: 'App ID', dataIndex: 'app_id', key: 'app_id' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
    { title: 'Hết hạn token', dataIndex: 'expires_at', key: 'expires_at', render: (v: number) => v ? new Date(v * 1000).toLocaleString('vi-VN') : '—' },
    { title: 'Ngày tạo', dataIndex: 'created_at', key: 'created_at', render: (v: number) => new Date(v * 1000).toLocaleString('vi-VN') },
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Zalo Official Account / ZBS</h2>
      <div style={{ marginBottom: 16 }}>
        <Button type="primary" icon={<SendOutlined />}>Gửi tin ZBS</Button>
      </div>
      <Table
        dataSource={oas}
        columns={columns}
        loading={isLoading}
        rowKey="id"
        pagination={{ pageSize: 20 }}
      />
    </div>
  );
};

export default ZaloScreen;