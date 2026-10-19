import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag, Tabs } from 'antd';

interface Transaction {
  id: number;
  business_id: string;
  external_id: string;
  date: string;
  type: number;
  mode: number;
  amount: number;
  item_type: number;
  item_id: number;
  document_code: string;
  description: string;
  depot_id: number;
  contact_id: number;
  contact_name: string;
  contact_code: string;
  created_at: number;
  payload: string;
}

interface Debt {
  id: number;
  business_id: string;
  contact_id: number;
  contact_name: string;
  contact_code: string;
  contact_type: number;
  debt_amount: number;
  credit_amount: number;
  balance: number;
  created_at: number;
  updated_at: number;
  payload: string;
}

interface Account {
  id: number;
  business_id: string;
  external_id: string;
  name: string;
  code: string;
  type: number;
  parent_id: number;
  description: string;
  status: number;
  created_at: number;
  updated_at: number;
  payload: string;
}

const AccountingScreen: React.FC = () => {
  const { data: transactions = [], isLoading: loadingTransactions } = useQuery({
    queryKey: ['transactions'],
    queryFn: async () => {
      const res = await fetch('/api/admin/accounting/transactions');
      if (!res.ok) throw new Error('Failed to fetch transactions');
      return res.json() as Promise<Transaction[]>;
    },
  });

  const { data: debts = [], isLoading: loadingDebts } = useQuery({
    queryKey: ['debts'],
    queryFn: async () => {
      const res = await fetch('/api/admin/accounting/debts');
      if (!res.ok) throw new Error('Failed to fetch debts');
      return res.json() as Promise<Debt[]>;
    },
  });

  const { data: accounts = [], isLoading: loadingAccounts } = useQuery({
    queryKey: ['accounts'],
    queryFn: async () => {
      const res = await fetch('/api/admin/accounting/accounts');
      if (!res.ok) throw new Error('Failed to fetch accounts');
      return res.json() as Promise<Account[]>;
    },
  });

  const txColumns = [
    { title: 'Ngày', dataIndex: 'date', key: 'date' },
    { title: 'Loại', dataIndex: 'type', key: 'type' },
    { title: 'Kiểu', dataIndex: 'mode', key: 'mode' },
    { title: 'Số tiền', dataIndex: 'amount', key: 'amount', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Chứng từ', dataIndex: 'document_code', key: 'document_code' },
    { title: 'Mô tả', dataIndex: 'description', key: 'description' },
    { title: 'Đối tượng', dataIndex: 'contact_name', key: 'contact_name' },
    { title: 'Kho', dataIndex: 'depot_id', key: 'depot_id' },
    { title: 'Ngày tạo', dataIndex: 'created_at', key: 'created_at', render: (v: number) => new Date(v * 1000).toLocaleString('vi-VN') },
  ];

  const debtColumns = [
    { title: 'Đối tượng', dataIndex: 'contact_name', key: 'contact_name' },
    { title: 'Mã', dataIndex: 'contact_code', key: 'contact_code' },
    { title: 'Loại', dataIndex: 'contact_type', key: 'contact_type', render: (v: number) => {
      const types = { 1: 'Khách hàng', 2: 'NCC', 3: 'Trả góp', 4: 'Nhân viên', 20: 'Khác', 21: 'Sàn TMĐT' };
      return types[v as keyof typeof types] || v;
    }},
    { title: 'Nợ phải thu', dataIndex: 'debt_amount', key: 'debt_amount', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Nợ phải trả', dataIndex: 'credit_amount', key: 'credit_amount', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Dư nợ', dataIndex: 'balance', key: 'balance', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
  ];

  const accountColumns = [
    { title: 'Mã tài khoản', dataIndex: 'code', key: 'code' },
    { title: 'Tên tài khoản', dataIndex: 'name', key: 'name' },
    { title: 'Loại', dataIndex: 'type', key: 'type' },
    { title: 'Cha', dataIndex: 'parent_id', key: 'parent_id' },
    { title: 'Mô tả', dataIndex: 'description', key: 'description' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Khóa'} </Tag>
    )},
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Kế toán / Công nợ / Tài khoản</h2>
      <Tabs defaultActiveKey="transactions">
        <Tabs.TabPane tab="Bút toán" key="transactions">
          <Table
            dataSource={transactions}
            columns={txColumns}
            loading={loadingTransactions}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
        <Tabs.TabPane tab="Công nợ" key="debts">
          <Table
            dataSource={debts}
            columns={debtColumns}
            loading={loadingDebts}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
        <Tabs.TabPane tab="Tài khoản" key="accounts">
          <Table
            dataSource={accounts}
            columns={accountColumns}
            loading={loadingAccounts}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
      </Tabs>
    </div>
  );
};

export default AccountingScreen;