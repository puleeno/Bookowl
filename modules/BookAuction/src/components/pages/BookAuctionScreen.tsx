import React from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Layout, Menu, Breadcrumb, Card, Input, Button, Space, Avatar, Tag, InputNumber, Select, Row, Col, message, Form } from 'antd';
import { Hammer, ShoppingCart, Star, ClockCircle } from '@ant-design/icons';

const { Header, Content, Sider } = Layout;

const API = '/api/headless/book-auction';

const BookAuctionScreen: React.FC = () => {
  const [activeTab, setActiveTab] = React.useState<'auctions' | 'my-bids'>('auctions');
  const queryClient = useQueryClient();

  const { data: auctions = [], isLoading } = useQuery({
    queryKey: ['book-auctions'],
    queryFn: async () => {
      const res = await fetch(`${API}/book_auctions`);
      if (!res.ok) throw new Error('Failed to load auctions');
      return res.json();
    },
  });

  const placeBid = useMutation({
    mutationFn: async ({ auctionId, amount }: { auctionId: string; amount: number }) => {
      const res = await fetch(`${API}/book_auctions/${auctionId}/bid`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ amount }),
      });
      if (!res.ok) throw new Error('Failed to place bid');
      return res.json();
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['book-auctions'] });
      message.success('Đã đặt giá thầu');
    },
  });

  const formatPrice = (v: number) => v.toLocaleString('vi-VN') + ' ₫';
  const timeLeft = (endAt: number) => {
    const now = Math.floor(Date.now() / 1000);
    const diff = endAt - now;
    if (diff <= 0) return 'Đã kết thúc';
    const h = Math.floor(diff / 3600);
    const m = Math.floor((diff % 3600) / 60);
    return `${h}h${m}p`;
  };

  return (
    <Layout style={{ minHeight: '100vh' }}>
      <Sider width={220} className="site-layout-background">
        <div style={{ padding: 24, textAlign: 'center' }}>
          <h2>Đấu giá sách</h2>
        </div>
        <Menu mode="inline" defaultSelectedKeys={['1']} style={{ height: '100%', borderRight: 0 }}>
          <Menu.Item key="auctions" icon={<Hammer />} onClick={() => setActiveTab('auctions')}>
            Phiên đấu giá
          </Menu.Item>
          <Menu.Item key="my-bids" icon={<ShoppingCart />} onClick={() => setActiveTab('my-bids')}>
            Giá thầu của tôi
          </Menu.Item>
        </Menu>
      </Sider>
      <Content style={{ padding: '0 24px 24px', minHeight: 280 }}>
        <Breadcrumb style={{ margin: '16px 0' }}>
          <Breadcrumb.Item>Trang chủ</Breadcrumb.Item>
          <Breadcrumb.Item>Đấu giá sách</Breadcrumb.Item>
        </Breadcrumb>

        {activeTab === 'auctions' && (
          <Space direction="vertical" style={{ gap: 24 }}>
            <Card title="Tạo phiên đấu giá mới" extra={<Button type="primary">Tạo phiên</Button>}>
              <FormAuction onSubmit={(v) => {
                fetch(`${API}/book_auctions`, {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify(v),
                }).then(() => {
                  queryClient.invalidateQueries({ queryKey: ['book-auctions'] });
                  message.success('Đã tạo phiên đấu giá');
                });
              }} />
            </Card>

            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 }}>
              <h3>Danh sách phiên đấu giá</h3>
              <Select defaultValue="active" style={{ width: 120 }}>
                <Select.Option value="active">Đang diễn ra</Select.Option>
                <Select.Option value="upcoming">Sắp tới</Select.Option>
                <Select.Option value="ended">Đã kết thúc</Select.Option>
              </Select>
            </div>

            {isLoading ? (
              <div style={{ textAlign: 'center', padding: 40 }}>Đang tải...</div>
            ) : (
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(340px, 1fr))', gap: 16 }}>
                {auctions.map((a: any) => (
                  <Card key={a.external_id} style={{ minHeight: 340 }}>
                    <Card.Meta
                      avatar={<Avatar size={40} />}
                      title={a.book_title}
                      description={a.book_author}
                    />
                    {a.book_cover_image && (
                      <img src={a.book_cover_image} style={{ width: '100%', height: 160, objectFit: 'cover', borderRadius: 8 }} alt="book" />
                    )}
                    <div style={{ marginTop: 12, fontSize: 14, color: '#666' }}>
                      {a.book_condition === 'new' ? 'Mới' : a.book_condition === 'like_new' ? 'Gần mới' : 'Cũ'}
                    </div>
                    <div style={{ display: 'flex', justifyContent: 'space-between', marginTop: 12 }}>
                      <Tag color="orange">{formatPrice(a.current_price || a.starting_price)}</Tag>
                      <Tag color={a.status === 'active' ? 'blue' : 'grey'}>{a.status === 'active' ? 'Đang đấu' : 'Sắp tới'}</Tag>
                    </div>
                    <div style={{ fontSize: 13, color: '#999', marginTop: 8 }}>
                      {timeLeft(a.end_at)} · {a.bid_count} lượt thầu
                    </div>
                    <div style={{ marginTop: 16, display: 'flex', gap: 8 }}>
                      <InputNumber placeholder="Nhập giá thầu" style={{ flex: 1 }} />
                      <Button type="primary" onClick={() => placeBid.mutate({ auctionId: a.external_id, amount: 0 })}>
                        Đặt giá
                      </Button>
                    </div>
                  </Card>
                ))}
              </div>
            )}
          </Space>
        )}

        {activeTab === 'my-bids' && (
          <Card title="Lịch sử giá thầu của bạn">
            <div style={{ textAlign: 'center', padding: 40, color: '#999' }}>
              Chưa có giá thầu nào
            </div>
          </Card>
        )}
      </Content>
    </Layout>
  );
};

const FormAuction: React.FC<{ onSubmit: (values: any) => void }> = ({ onSubmit }) => {
  const [form] = Form.useForm();
  return (
    <Form form={form} layout="vertical" onFinish={onSubmit} style={{ maxWidth: 600 }}>
      <Form.Item label="Người bán" name="seller_id" rules={[{ required: true }]}>
        <Input placeholder="seller_1" />
      </Form.Item>
      <Form.Item label="Tên người bán" name="seller_name">
        <Input placeholder="Tên hiển thị" />
      </Form.Item>
      <Form.Item label="Tiêu đề sách" name="book_title" rules={[{ required: true }]}>
        <Input placeholder="Tiêu đề sách đấu giá" />
      </Form.Item>
      <Form.Item label="Tác giả" name="book_author">
        <Input placeholder="Tác giả" />
      </Form.Item>
      <Form.Item label="ISBN" name="book_isbn">
        <Input placeholder="Mã ISBN" />
      </Form.Item>
      <Form.Item label="Tình trạng sách" name="book_condition" initialValue="good">
        <Select>
          <Select.Option value="new">Mới</Select.Option>
          <Select.Option value="like_new">Gần mới</Select.Option>
          <Select.Option value="good">Tốt</Select.Option>
          <Select.Option value="fair">Khá</Select.Option>
        </Select>
      </Form.Item>
      <Form.Item label="Mô tả" name="description">
        <Input.TextArea rows={3} placeholder="Mô tả về cuốn sách..." />
      </Form.Item>
      <Form.Item label="Giá khởi điểm" name="starting_price" rules={[{ required: true }]}>
        <InputNumber min={0} />
      </Form.Item>
      <Form.Item label="Giá vận proteg" name="reserve_price">
        <InputNumber min={0} />
      </Form.Item>
      <Form.Item label="Bước thầu tối thiểu" name="bid_step" initialValue={10000}>
        <InputNumber min={0} />
      </Form.Item>
      <Form.Item label="Thời gian kết thúc" name="end_at" rules={[{ required: true }]}>
        <Input placeholder="Unix timestamp (ví dụ: 1735689600)" />
      </Form.Item>
      <Form.Item>
        <Button type="primary" htmlType="submit">Tạo phiên đấu giá</Button>
      </Form.Item>
    </Form>
  );
};

export default BookAuctionScreen;
