import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Table, Tag, Tabs } from 'antd';

interface Book {
  id: number;
  business_id: string;
  title: string;
  author: string;
  isbn: string;
  publisher: string;
  category: string;
  price: number;
  stock: number;
  description: string;
  cover_image: string;
  status: number;
  created_at: number;
  updated_at: number;
}

interface Category {
  id: number;
  business_id: string;
  name: string;
  code: string;
  parent_id: number;
  level: number;
  sort_order: number;
  status: number;
  created_at: number;
  updated_at: number;
}

interface Author {
  id: number;
  business_id: string;
  name: string;
  code: string;
  biography: string;
  status: number;
  created_at: number;
  updated_at: number;
}

const BookCatalogScreen: React.FC = () => {
  const { data: books = [], isLoading: loadingBooks } = useQuery({
    queryKey: ['books'],
    queryFn: async () => {
      const res = await fetch('/api/admin/book-catalog/books');
      if (!res.ok) throw new Error('Failed to fetch books');
      return res.json() as Promise<Book[]>;
    },
  });

  const { data: categories = [], isLoading: loadingCategories } = useQuery({
    queryKey: ['categories'],
    queryFn: async () => {
      const res = await fetch('/api/admin/book-catalog/categories');
      if (!res.ok) throw new Error('Failed to fetch categories');
      return res.json() as Promise<Category[]>;
    },
  });

  const { data: authors = [], isLoading: loadingAuthors } = useQuery({
    queryKey: ['authors'],
    queryFn: async () => {
      const res = await fetch('/api/admin/book-catalog/authors');
      if (!res.ok) throw new Error('Failed to fetch authors');
      return res.json() as Promise<Author[]>;
    },
  });

  const bookColumns = [
    { title: 'Tiêu đề', dataIndex: 'title', key: 'title' },
    { title: 'Tác giả', dataIndex: 'author', key: 'author' },
    { title: 'ISBN', dataIndex: 'isbn', key: 'isbn' },
    { title: 'NXB', dataIndex: 'publisher', key: 'publisher' },
    { title: 'Danh mục', dataIndex: 'category', key: 'category' },
    { title: 'Giá', dataIndex: 'price', key: 'price', render: (v: number) => v.toLocaleString('vi-VN') + ' ₫' },
    { title: 'Tồn kho', dataIndex: 'stock', key: 'stock' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Ẩn'} </Tag>
    )},
  ];

  const categoryColumns = [
    { title: 'Tên', dataIndex: 'name', key: 'name' },
    { title: 'Mã', dataIndex: 'code', key: 'code' },
    { title: 'Cha', dataIndex: 'parent_id', key: 'parent_id' },
    { title: 'Cấp', dataIndex: 'level', key: 'level' },
    { title: 'Thứ tự', dataIndex: 'sort_order', key: 'sort_order' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Ẩn'} </Tag>
    )},
  ];

  const authorColumns = [
    { title: 'Tên', dataIndex: 'name', key: 'name' },
    { title: 'Mã', dataIndex: 'code', key: 'code' },
    { title: 'Tiểu sử', dataIndex: 'biography', key: 'biography', render: (v: string) => v?.slice(0, 50) + '...' },
    { title: 'Trạng thái', dataIndex: 'status', key: 'status', render: (v: number) => (
      <Tag color={v === 1 ? 'green' : 'red'}> {v === 1 ? 'Hoạt động' : 'Ẩn'} </Tag>
    )},
  ];

  return (
    <div style={{ padding: 24 }}>
      <h2>Danh mục sách</h2>
      <Tabs defaultActiveKey="books">
        <Tabs.TabPane tab="Sách" key="books">
          <Table
            dataSource={books}
            columns={bookColumns}
            loading={loadingBooks}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
        <Tabs.TabPane tab="Danh mục" key="categories">
          <Table
            dataSource={categories}
            columns={categoryColumns}
            loading={loadingCategories}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
        <Tabs.TabPane tab="Tác giả" key="authors">
          <Table
            dataSource={authors}
            columns={authorColumns}
            loading={loadingAuthors}
            rowKey="id"
            pagination={{ pageSize: 20 }}
          />
        </Tabs.TabPane>
      </Tabs>
    </div>
  );
};

export default BookCatalogScreen;