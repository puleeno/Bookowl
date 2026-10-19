import React, { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Table, Button, Input, Modal, Form, Select, message } from 'antd';
import { PlusOutlined, EditOutlined, DeleteOutlined, SearchOutlined } from '@ant-design/icons';

interface Supplier {
  id: number;
  business_id: string;
  name: string;
  code: string;
  mobile: string;
  email: string;
  address: string;
  tax_code: string;
  type_id: number;
  personal_id: string;
  status: number;
  bank: string;
  note: string;
  created_at: number;
  updated_at: number;
  payload: string;
}

const SuppliersScreen: React.FC = () => {
  const queryClient = useQueryClient();
  const [search, setSearch] = useState('');
  const [modalOpen, setModalOpen] = useState(false);
  const [editingSupplier, setEditingSupplier] = useState<Supplier | null>(null);
  const [form] = Form.useForm();

  const { data: suppliers = [], isLoading } = useQuery({
    queryKey: ['suppliers', search],
    queryFn: async () => {
      const params = new URLSearchParams({ search });
      const res = await fetch(`/api/admin/suppliers?${params}`);
      if (!res.ok) throw new Error('Failed to fetch suppliers');
      return res.json() as Promise<Supplier[]>;
    },
  });

  const createMutation = useMutation({
    mutationFn: (data: Partial<Supplier>) => fetch('/api/admin/suppliers', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    }).then(r => r.json()),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['suppliers'] });
      message.success('Tạo nhà cung cấp thành công');
      setModalOpen(false);
    },
    onError: () => message.error('Tạo thất bại'),
  });

  const updateMutation = useMutation({
    mutationFn: (data: Partial<Supplier> & { id: number }) => fetch(`/api/admin/suppliers/${data.id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    }).then(r => r.json()),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['suppliers'] });
      message.success('Cập nhật thành công');
      setModalOpen(false);
    },
    onError: () => message.error('Cập nhật thất bại'),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => fetch(`/api/admin/suppliers/${id}`, { method: 'DELETE' }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['suppliers'] });
      message.success('Xóa thành công');
    },
    onError: () => message.error('Xóa thất bại'),
  });

  const columns = [
    { title: 'Mã', dataIndex: 'code', key: 'code' },
    { title: 'Tên nhà cung cấp', dataIndex: 'name', key: 'name' },
    { title: 'Điện thoại', dataIndex: 'mobile', key: 'mobile' },
    { title: 'Email', dataIndex: 'email', key: 'email' },
    { title: 'Mã số thuế', dataIndex: 'tax_code', key: 'tax_code' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => v === 1 ? 'Hoạt động' : 'Khóa' },
{
        title: 'Thao tác',
        key: 'actions',
        render: (_: any, record: Supplier) => (
          <>
            <Button {...{ type: 'link' }} icon={<EditOutlined />} onClick={() => handleEdit(record)}>Sửa</Button>
            <Button {...{ type: 'link', danger: true }} icon={<DeleteOutlined />} onClick={() => handleDelete(record.id)}>Xóa</Button>
          </>
        ),
      },
  ];

  const handleEdit = (supplier: Supplier) => {
    setEditingSupplier(supplier);
    form.setFieldsValue(supplier);
    setModalOpen(true);
  };

  const handleDelete = (id: number) => {
    if (window.confirm('Xóa nhà cung cấp này?')) deleteMutation.mutate(id);
  };

  const onFinish = (values: Partial<Supplier>) => {
    if (editingSupplier) {
      updateMutation.mutate({ ...values, id: editingSupplier.id });
    } else {
      createMutation.mutate(values);
    }
  };

  return (
    <div style={{ padding: 24 }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 16 }}>
        <h2>Nhà cung cấp</h2>
        <Button type="primary" icon={<PlusOutlined />} onClick={() => { form.resetFields(); setEditingSupplier(null); setModalOpen(true); }}>
          Thêm nhà cung cấp
        </Button>
      </div>

      <div style={{ marginBottom: 16 }}>
        <Input.Search
          placeholder="Tìm kiếm theo mã, tên, điện thoại..."
          value={search}
          onChange={e => setSearch(e.target.value)}
          style={{ width: 300 }}
          enterButton
        />
      </div>

      <Table
        dataSource={suppliers}
        columns={columns}
        loading={isLoading}
        rowKey="id"
        pagination={{ pageSize: 20 }}
      />

      <Modal
        title={editingSupplier ? 'Sửa nhà cung cấp' : 'Thêm nhà cung cấp'}
        open={modalOpen}
        onCancel={() => { setModalOpen(false); form.resetFields(); setEditingSupplier(null); }}
        footer={[
          <Button key="back" onClick={() => setModalOpen(false)}>Hủy</Button>,
          <Button key="submit" type="primary" htmlType="submit" loading={createMutation.isPending || updateMutation.isPending}>
            Lưu
          </Button>,
        ]}
      >
        <Form form={form} layout="vertical" onFinish={onFinish}>
          <Form.Item name="name" label="Tên" rules={[{ required: true, message: 'Bắt buộc' }]}>
            <Input />
          </Form.Item>
          <Form.Item name="code" label="Mã" rules={[{ required: true, message: 'Bắt buộc' }]}>
            <Input />
          </Form.Item>
          <Form.Item name="mobile" label="Điện thoại">
            <Input />
          </Form.Item>
          <Form.Item name="email" label="Email">
            <Input />
          </Form.Item>
          <Form.Item name="address" label="Địa chỉ">
            <Input.TextArea rows={2} />
          </Form.Item>
          <Form.Item name="tax_code" label="Mã số thuế">
            <Input />
          </Form.Item>
          <Form.Item name="status" label="Trạng thái">
            <Select options={[{ label: 'Hoạt động', value: 1 }, { label: 'Khóa', value: 0 }]} defaultValue={1} />
          </Form.Item>
          <Form.Item name="note" label="Ghi chú">
            <Input.TextArea rows={2} />
          </Form.Item>
        </Form>
      </Modal>
    </div>
  );
};

export default SuppliersScreen;