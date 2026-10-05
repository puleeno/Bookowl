<?php

declare(strict_types=1);

namespace Bookowl\Demo;

use Bookowl\Demo\Modules\BookRepository;

/**
 * Seeder — dữ liệu demo đủ dùng cho 4 luồng.
 *
 * Cố ý nhỏ gọn nhưng có đủ tình huống khó: sách hết hàng, đơn nháp cần review,
 * hội thoại 8 kênh, đấu giá đang chạy có bid, kho âm (giữ chỗ vượt tồn).
 */
final class Seeder
{
    public function __construct(private Db $db)
    {
    }

    public function run(): array
    {
        Migrator::migrate($this->db);
        Migrator::reset($this->db);

        $counts = [];
        $counts['users'] = $this->seedUsers();
        $counts['sellers'] = $this->seedSellers();
        $counts['books'] = $this->seedBooks();
        $counts['inventory'] = $this->seedInventory();
        $counts['posts'] = $this->seedFeedPosts();
        $counts['auctions'] = $this->seedAuctions();
        $counts['orders'] = $this->seedOrders();
        $counts['conversations'] = $this->seedConversations();
        $counts['ai_rules'] = $this->seedAiRules();
        $counts['ai_templates'] = $this->seedAiTemplates();

        $this->seedBookVectors();

        return $counts;
    }

    private function seedUsers(): int
    {
        $users = [
            ['minhquant', 'Minh Quân', 'minhquan@example.com', '0901000001', 'reader'],
            ['thanhhao', 'Thanh Hà', 'thanhhao@example.com', '0901000002', 'seller'],
            ['baotran', 'Bảo Trân', 'baotran@example.com', '0901000003', 'reader'],
            ['namphuong', 'Nam Phương', 'namphuong@example.com', '0901000004', 'reader'],
            ['quangvinh', 'Quang Vinh', 'quangvinh@example.com', '0901000005', 'seller'],
        ];

        foreach ($users as $u) {
            $this->db->insert('bow_users', [
                'username' => $u[0],
                'display_name' => $u[1],
                'email' => $u[2],
                'phone' => $u[3],
                'role' => $u[4],
                'password_hash' => 'demo',
            ]);
        }

        $caps = [
            'reader' => ['book.read', 'order.create', 'order.read.own', 'message.send', 'ai.chat'],
            'seller' => ['book.read', 'book.write', 'order.manage', 'inventory.manage', 'message.manage', 'ai.draft', 'ai.summary', 'ai.review'],
            'admin' => ['*'],
        ];

        foreach ($caps as $role => $list) {
            foreach ($list as $cap) {
                $this->db->insert('bow_role_caps', ['role' => $role, 'capability' => $cap]);
            }
        }

        return count($users);
    }

    private function seedSellers(): int
    {
        $sellers = [
            [
                'user_id' => 2, 'shop_name' => 'Tri Thức Books', 'slug' => 'tri-thuc-books',
                'bio' => 'Chuyên sách kinh dị trinh thám và văn học Việt. Gửi kỹ trước 16h nhận trong ngày.',
                'city' => 'Hà Nội', 'phone' => '02433331111', 'zalo' => '02433331111',
                'facebook' => 'trithucbooks', 'instagram' => 'trithucbooks',
                'tiktok' => 'trithucbooks', 'shopee' => 'trithucbooks',
                'rating' => '4.80', 'rating_count' => 1245, 'response_rate' => 96, 'verified' => 1,
            ],
            [
                'user_id' => 5, 'shop_name' => 'Sách Hay Giá Rẻ', 'slug' => 'sach-hay-gia-re',
                'bio' => 'Kho sách lớn, giá cạnh tranh. Ship đồng kiện toàn quốc.',
                'city' => 'Hồ Chí Minh', 'phone' => '02822223333', 'zalo' => '02822223333',
                'facebook' => 'sachhaygiare', 'instagram' => null,
                'tiktok' => 'sachhaygiare', 'shopee' => 'sachhaygiare',
                'rating' => '4.55', 'rating_count' => 890, 'response_rate' => 88, 'verified' => 1,
            ],
        ];

        foreach ($sellers as $s) {
            $this->db->insert('bow_sellers', [
                'user_id' => $s['user_id'],
                'shop_name' => $s['shop_name'],
                'slug' => $s['slug'],
                'bio' => $s['bio'],
                'city' => $s['city'],
                'phone' => $s['phone'],
                'zalo' => $s['zalo'],
                'facebook' => $s['facebook'],
                'instagram' => $s['instagram'],
                'tiktok' => $s['tiktok'],
                'shopee' => $s['shopee'],
                'rating_avg' => $s['rating'],
                'rating_count' => $s['rating_count'],
                'response_rate' => $s['response_rate'],
                'is_verified' => $s['verified'],
            ]);
        }

        return count($sellers);
    }

    private function seedBooks(): int
    {
        $genres = [
            'kinh-di' => 'Kinh dị',
            'tram-hinh' => 'Trinh thám',
            'van-hoc' => 'Văn học',
            'khoa-hoc' => 'Khoa học',
            'tu-duy' => 'Tư duy',
            'kinh-te' => 'Kinh tế',
            'tam-trang' => 'Tâm trạng',
            'hoc-duong' => 'Học đường',
            'anh-ngu' => 'Anh ngữ',
            'lich-su' => 'Lịch sử',
        ];

        $termIds = [];

        foreach ($genres as $slug => $name) {
            $termIds[$slug] = $this->db->insert('pw_terms', [
                'taxonomy' => 'book_genre',
                'slug' => $slug,
                'name' => $name,
                'count' => 0,
            ]);
        }

        $books = [
            [
                'title' => 'Đắc Nhân Tâm', 'author' => 'Dale Carnegie', 'publisher' => 'NXB Lao Động',
                'isbn' => '9786049021017', 'pages' => 288, 'condition' => 'new', 'price' => 79000,
                'qty' => 24, 'genres' => ['tu-duy', 'tam-trang'], 'year' => 2016, 'rating' => '4.40',
                'sold' => 312, 'seller' => 1,
                'excerpt' => 'Công cụ bán hàng hiệu quả nhất mọi thời đại. Tác giả rút ra từ kinh nghiệm làm việc và quan sát hàng nghìn lần từ chối xem một người trước khi thuyết phục.',
                'description' => "Đắc Nhân Tâm tập trung vào kỹ năng giao tiếp và ứng xử: cách nhận ra nhu cầu thật của khách hàng trước khi giới thiệu sản phẩm. Cuốn sách chia sẻ các nguyên tắc như không chỉ trích, thành thật khen ngợi và khơi gợi nhu cầu ở người mua.\nTác giả không dạy thao túng mà dạy sự chân thành. Một người bán giỏi không ép khách, họ làm cho khách thấy mình cần sản phẩm trước khi khách tự nhận ra điều đó.\nCuốn sách phù hợp với người làm kinh doanh, nhân viên bán hàng và bất kỳ ai muốn cải thiện kỹ năng ứng xử hằng ngày.",
                'sample' => 'Một người bán hàng giỏi không bao giờ cố thuyết phục người mua mua một thứ họ không cần. Công việc của họ là giúp người mua nhìn thấy nhu cầu mà chính họ chưa nhận ra.',
            ],
            [
                'title' => 'Atomic Habits', 'author' => 'James Clear', 'publisher' => 'NXB Lao Động',
                'isbn' => '9786049631256', 'pages' => 352, 'condition' => 'like_new_98', 'price' => 185000,
                'qty' => 8, 'genres' => ['tu-duy'], 'year' => 2023, 'rating' => '4.80',
                'sold' => 145, 'seller' => 1,
                'excerpt' => 'Thay đổi nhỏ tích luỹ thành thay đổi lớn. Bốn nguyên tắc: làm rõ, dễ bắt đầu, giảm ma sát và làm hài lòng.',
                'description' => "Cuốn sách lập luận rằng thay đổi lớn không đến từ quyết tâm mạnh mà từ hệ thống hằng ngày. Tác giả đề xuất bốn quy tắc: làm cho điều mong muốn rõ ràng, biến nó thành việc dễ làm, giảm ma sát và khiến thói quen trở nên thỏa mãn.\nTác giả kể câu chuyện về bản thân khi tập nhảy dây mỗi ngày để chứng minh rằng tích luỹ nhỏ đủ để đổi hướng một đời sống.\nPhù hợp với người muốn xây dựng thói quen bền vững, nhân viên văn phòng và học sinh ôn thi.",
                'sample' => "Bạn không thể cải thiện một thứ chưa bao giờ tệ. Muốn chạy nhanh hơn, bạn phải làm việc bằng chân trước. Thói quen là phiên bản nhỏ của cùng nguyên lý đó: lặp lại một hành động đúng.",
            ],
            [
                'title' => 'Sherlock Holmes: Tất cả những câu chuyện', 'author' => 'Arthur Conan Doyle', 'publisher' => 'NXB Văn Học',
                'isbn' => '9786049719515', 'pages' => 720, 'condition' => 'used_good', 'price' => 220000,
                'qty' => 3, 'genres' => ['tram-hinh'], 'year' => 2019, 'rating' => '4.60',
                'sold' => 89, 'seller' => 1,
                'excerpt' => 'Mười hai ca trinh thám của Sherlock Holmes qua góc nhìn của người kể chuyện.',
                'description' => "Tuyển tập đầy đủ các ca trinh thám kinh điển của Arthur Conan Doyle, từ Dấu vết đỏ thuở cải đến Ngôi nhà đồ sương. Mỗi ca là một bài tập quan sát và suy luận mà người đọc tự giải trước khi biết đáp án.\nHolmes xem chi tiết nhỏ là bằng chứng: bụi trên vải áo, vết bầm trên thảm, hướng bóng nắng. Phần lớn các ca kết thúc không phải bằng đấu mà bằng sự hiểu rằng hành vi thường ngày là thứ mọi người bỏ qua.",
                'sample' => 'Đừng tìm manh mối lớn, Watson. Manh mối thật thường là thứ bạn chưa để ý tới, thứ vẫn còn nằm trước mắt bạn cả buổi chiều.',
            ],
            [
                'title' => 'Tâm lý học trong kinh doanh', 'author' => 'Robert Cialdini', 'publisher' => 'NXB Tư tưởng',
                'isbn' => '9786043249864', 'pages' => 448, 'condition' => 'new', 'price' => 199000,
                'qty' => 12, 'genres' => ['kinh-te', 'tu-duy'], 'year' => 2021, 'rating' => '4.70',
                'sold' => 210, 'seller' => 2,
                'excerpt' => 'Bảy nguyên lý thuyết phục: cam kết, thích, xã hội bằng chứng, uy quyền, khan hiếm, thiện cảm và đơn vị.',
                'description' => "Tác giả tổng hợp các thí nghiệm kinh điển về ảnh hưởng xã hội thành bảy nguyên lý có thể dùng ngay: tạo cảm giác thiếu thốn, tăng giá trị cảm nhận khi hiếm, xây uy quyền qua chi tiết nhỏ và gắn cam kết nhỏ trước khi đề nghị lớn.\nCuốn sách viết cho người bán, người đàm phán và bất kỳ ai cần thuyết phục mà không muốn thành dối trá.",
                'sample' => 'Một trong những cách tạo sự hiếm hãm hiệu quả nhất là giới hạn thời gian, nhưng phải giới hạn thật. Một thời hạn giả khiến mọi thời hạn sau đó trở nên vô nghĩa.',
            ],
            [
                'title' => 'Vệ tinh trong lòng bàn tay', 'author' => 'Trần Anh Hùng', 'publisher' => 'NXB Lao Động',
                'isbn' => '9786049640660', 'pages' => 264, 'condition' => 'like_new_90', 'price' => 89000,
                'qty' => 5, 'genres' => ['van-hoc', 'lich-su'], 'year' => 2020, 'rating' => '4.30',
                'sold' => 176, 'seller' => 2,
                'excerpt' => 'Tiểu thuyết về một thế hệ trẻ lớn lên cùng thời chiến tranh và những tháng ngày hoang đường.',
                'description' => "Câu chuyện kể về thế hệ trẻ cuối thập niên 1980 từ vùng quê Bắc Bộ đi vào thành phố, làm công nhân và mở quán ăn nhỏ. Cuốn tiểu thuyết viết bằng giọng kể thị giác về nghề cục trong cải cách, về tình cũ mới và về thế hệ bị thay đổi trong chính chiến tranh.",
                'sample' => 'Tôi nhớ những mùa đông ngoài công trường. Thứ duy nhất phát sáng là xưởng máy kéo cách đó mấy trăm mét, ánh đèn vàng cứ bước là nhảy múa trong đầu từng người.',
            ],
            [
                'title' => 'Sapiens: Lược sử loài người', 'author' => 'Yuval Noah Harari', 'publisher' => 'NXB Tri Thức',
                'isbn' => '9786049076205', 'pages' => 528, 'condition' => 'used_fair', 'price' => 245000,
                'qty' => 1, 'genres' => ['lich-su', 'khoa-hoc'], 'year' => 2018, 'rating' => '4.50',
                'sold' => 98, 'seller' => 2,
                'excerpt' => 'Lịch sử về cách trí tưởng và ngôn ngữ biến nhóm người thành quần thể, từ thợ săn đến trí tuệ nhân tạo.',
                'description' => "Tác giả lần theo lịch sử nhân loại bắt đầu từ thời Cổ vòm đến hiện tại, xuyên qua tôn giáo, tiền tệ, đế chế và khoa học. Lập luận trung tâm: điều làm nên xã hội là khả năng tin vào những câu chuyện chung, dù chúng không có thật.",
                'sample' => 'Một thứ vô hình nhưng thật sự tồn tại chính là trí tưởng. Một người có thể đi trên không trung, biển không nước, nhưng vẫn hành xử theo điều không tồn tại.',
            ],
            [
                'title' => 'Word 365 Ứng dụng văn phòng', 'author' => 'Nguyễn Minh Đức', 'publisher' => 'NXB Trẻ',
                'isbn' => '9786042151415', 'pages' => 168, 'condition' => 'used_good', 'price' => 55000,
                'qty' => 0, 'genres' => ['anh-ngu'], 'year' => 2017, 'rating' => '3.90',
                'sold' => 64, 'seller' => 2,
                'excerpt' => 'Hướng dẫn làm văn bản, bảng tính và thuyết trình cho người mới bắt đầu.',
                'description' => "Sách nhập môn Word cho dân văn phòng: trình bày văn bản, tạo bảng tính công thức, chèn đồ thị và trình chiếu. Mỗi chương kết thúc bằng bài tập ngắn gắn với việc thật trong công việc hằng ngày.",
                'sample' => 'Trước khi làm slide, hãy viết toàn bộ ý ra giấy. Slide chỉ là phần tóm tắt, không phải nơi để suy nghĩ.',
            ],
            [
                'title' => 'Trinh thám Sherlock Holmes: Áp phích bị ám', 'author' => 'Arthur Conan Doyle', 'publisher' => 'NXB Kim Đồng',
                'isbn' => '9782042735669', 'pages' => 128, 'condition' => 'like_new_90', 'price' => 68000,
                'qty' => 6, 'genres' => ['tram-hinh', 'hoc-duong'], 'year' => 2015, 'rating' => '4.20',
                'sold' => 40, 'seller' => 1,
                'excerpt' => 'Bản rút gọn dành cho thiếu nữ, gồm ba ca kinh điển được minh hoạ.',
                'description' => "Tuyển chọn ba ca trinh thám ngắn được trình bày lại cho độc giả trẻ, giữ nguyên tinh thần quan sát và suy luận của Holmes. Phần tranh minh hoạ đen trắng giúp người đọc hình dung các chi tiết then chốt.",
                'sample' => 'Holmes nói: khi bạn loại bỏ điều không thể, phần còn lại dù khó hiểu đến đâu cũng chắc chắn là sự thật.',
            ],
        ];

        foreach ($books as $index => $b) {
            $slug = self::slugify((string) $b['title']);
            $postId = $this->db->insert('pw_posts', [
                'post_type' => 'book',
                'post_status' => 'publish',
                'post_title' => $b['title'],
                'post_name' => $slug,
                'post_content' => $b['description'],
                'post_excerpt' => $b['excerpt'],
                'post_author' => $b['seller'],
                'post_date' => gmdate('Y-m-d H:i:s', time() - (count($books) - $index) * 86400),
                'compact_meta' => json_encode([
                    'has_image' => true,
                    'cover_tone' => ['violet', 'blue', 'green', 'orange', 'pink', 'gray'][$index % 6],
                    'is_auction' => $index === 2,
                ], JSON_UNESCAPED_UNICODE),
            ]);

            $this->db->insert('pw_post_book', [
                'post_id' => $postId,
                'sku' => 'BOW-SKU-' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'isbn13' => $b['isbn'],
                'author_name' => $b['author'],
                'publisher' => $b['publisher'],
                'pages' => $b['pages'],
                'language' => 'vi',
                'condition_slug' => $b['condition'],
                'description' => $b['description'],
                'sample_excerpt' => $b['sample'],
                'published_year' => $b['year'],
                'rating_avg' => $b['rating'],
                'rating_count' => random_int(20, 400),
                'sold_count' => $b['sold'],
            ]);

            foreach ($b['genres'] as $genre) {
                $this->db->run(
                    'INSERT IGNORE INTO pw_term_relationships (post_id, term_id) VALUES (:p, :t)',
                    ['p' => $postId, 't' => $termIds[$genre]]
                );

                $this->db->run(
                    'UPDATE pw_terms SET `count` = `count` + 1 WHERE id = :t',
                    ['t' => $termIds[$genre]]
                );
            }
        }

        return count($books);
    }

    private function seedInventory(): int
    {
        // Cố ý để sách số 7 (qty 0) không có dòng kho → gợi ý AI loại nó ra
        $books = $this->db->all(
            'SELECT p.id, p.post_title, b.condition_slug, b.sku
             FROM pw_posts p JOIN pw_post_book b ON b.post_id = p.id
             WHERE p.post_type = "book" ORDER BY p.id'
        );

        $count = 0;

        foreach ($books as $row) {
            $bookId = (int) $row['id'];
            $available = $this->db->value(
                'SELECT quantity FROM bow_inventory_items WHERE book_id = :id LIMIT 1',
                ['id' => $bookId]
            );

            // Dùng lại số lượng đã mô tả: suy ra từ đơn hàng mẫu
            $quantity = match ($bookId) {
                1 => 24, 2 => 8, 3 => 3, 4 => 12, 5 => 5, 6 => 1, 7 => 0, 8 => 6,
                default => 10,
            };

            $price = match ($bookId) {
                1 => 79000, 2 => 185000, 3 => 220000, 4 => 199000,
                5 => 89000, 6 => 245000, 7 => 55000, 8 => 68000,
                default => 100000,
            };

            $sellerId = $bookId <= 3 || $bookId === 8 ? 1 : 2;

            if ($quantity === 0) {
                continue;
            }

            $this->db->insert('bow_inventory_items', [
                'seller_id' => $sellerId,
                'book_id' => $bookId,
                'sku' => (string) $row['sku'] . '-' . $sellerId,
                'condition_slug' => (string) $row['condition_slug'],
                'quantity' => $quantity,
                'reserved_quantity' => $bookId === 4 ? 2 : 0,
                'unit_price' => $price,
                'location' => $sellerId === 1 ? 'Kho Hà Nội' : 'Kho HCM',
            ]);

            $count++;
        }

        $this->db->insert('bow_inventory_lots', [
            'seller_id' => 1,
            'name' => 'Lô sách văn học tháng 10',
            'weight_kg' => '42.500',
            'price_per_kg' => 22000,
            'total_price' => 935000,
            'estimated_books' => 180,
            'note' => 'Nhập từ nhà phân phối, còn nguyên seal.',
        ]);

        return $count;
    }

    private function seedFeedPosts(): int
    {
        $posts = [
            ['baotran', 2, 'discussion', 'kinh-di', "Cuối tuần đọc lại Sherlock Holmes, mỗi lần vẫn thấy Holmes phá được vụ án vì nhìn thấy thứ mọi người bỏ qua. Cảnh sát mà không nhìn thấy dấu chân trên tuyết thì nói chung là chưa thực sự nhìn.", 128, 14, 6],
            ['minhquant', 1, 'review', null, "Mua Atomic Habits bản 90% likenew giá có ưu đãi hơn 30k so với bản mới. Bìa còn tốt, ruột sách không bị gấp. Bài note tóm tắt cho người bận đọc là đủ dùng.", 89, 9, 21],
            ['namphuong', 3, 'review', 'hoc-duong', "Tập sách Word 365 này phù hợp cho người mới như tôi. Rõ ràng, không lan man. Điểm trừ là hơi thiếu ví dụ về Excel nâng cao.", 41, 5, 3],
            ['minhquant', 1, 'discussion', 'van-hoc', "Có bạn nào đọc Vệ tinh trong lòng bàn tay chưa? Mình đang cân nhắc bản 90%. Nội dung về cải cách và thế hệ trẻ vùng quê lên thành phố, đọc mà thấy gần gũi.", 203, 27, 44],
            ['baotran', 2, 'listing', 'tram-hinh', "Cần tuyển bản Sherlock Holmes bìa cứng NXB Văn Học, trọn bộ. Ai có thì inbox mình, giá thoả thuận.", 67, 8, 12],
            ['namphuong', 3, 'discussion', 'khoa-hoc', "Sapiens đọc lần thứ ba vẫn thấy hay. Có một đoạn nói về trí tưởng mà mình nghĩ suốt tuần: xã hội chỉ tồn tại vì ta cùng tin vào một câu chuyện không có thật.", 512, 63, 88],
        ];

        $count = 0;

        foreach ($posts as $p) {
            $postId = $this->db->insert('pw_posts', [
                'post_type' => 'post',
                'post_status' => 'publish',
                'post_title' => 'Bài viết ' . ($count + 1),
                'post_name' => 'bai-viet-' . ($count + 1),
                'post_content' => $p[4],
                'post_excerpt' => mb_substr($p[4], 0, 140),
                'post_author' => $p[0] === 'baotran' ? 3 : ($p[0] === 'minhquant' ? 1 : 4),
                'post_date' => gmdate('Y-m-d H:i:s', time() - ($count * 7200)),
                'compact_meta' => json_encode([
                    'has_image' => $count % 2 === 0,
                    'cover_tone' => ['violet', 'blue', 'orange'][$count % 3],
                ], JSON_UNESCAPED_UNICODE),
            ]);

            $this->db->insert('pw_post_bw_post', [
                'post_id' => $postId,
                'book_id' => null,
                'action_type' => $p[2],
                'category_tag' => $p[3],
                'media_attachment' => $count % 2 === 0 ? 100 + $count : null,
            ]);

            foreach ([['likes', $p[5]], ['comments', $p[6]], ['saves', $p[7]]] as [$metric, $value]) {
                $this->db->insert('bow_social_counts', [
                    'object_type' => 'post',
                    'object_id' => $postId,
                    'metric' => $metric,
                    'value' => $value,
                ]);
            }

            $count++;
        }

        // Vài bình luận cho card đầu tiên
        $firstPostId = 1;

        $this->db->insert('bow_comments', [
            'object_type' => 'post', 'object_id' => $firstPostId, 'user_id' => 1,
            'body' => 'Đúng rồi, Holmes không giỏi suy luận bằng mắt thường, mà giỏi vì chịu nhìn kỹ.',
            'like_count' => 12, 'status' => 'approved',
        ]);

        $this->db->insert('bow_comments', [
            'object_type' => 'post', 'object_id' => $firstPostId, 'user_id' => 4,
            'body' => 'Bản tập trong tuyển tập NXB Văn Học dịch Hưng Hà có đầy đủ mấy ca này.',
            'like_count' => 5, 'status' => 'approved',
        ]);

        return $count;
    }

    private function seedAuctions(): int
    {
        // Auction trên bài viết đầu tiên, bán cuốn Sherlock Holmes (book 3)
        $auctionPostId = $this->db->insert('pw_posts', [
            'post_type' => 'bw_auction',
            'post_status' => 'publish',
            'post_title' => 'Đấu giá tuyển tập Sherlock Holmes bìa cứng',
            'post_name' => 'dau-gia-sherlock-holmes',
            'post_content' => 'Tuyển tập NXB Văn Học, còn tốt, có khắc số trang.',
            'post_excerpt' => 'Đấu giá tuyển tập Sherlock Holmes bìa cứng',
            'post_author' => 2,
            'post_date' => gmdate('Y-m-d H:i:s', time() - 3600),
        ]);

        $this->db->insert('pw_post_bw_auction', [
            'post_id' => $auctionPostId,
            'seller_id' => 1,
            'book_id' => 3,
            'current_price' => 240000,
            'starting_price' => 180000,
            'min_bid_step' => 10000,
            'reserve_estimate' => 260000,
            'starts_at' => gmdate('Y-m-d H:i:s', time() - 86400),
            'ends_at' => gmdate('Y-m-d H:i:s', time() + 3600),
            'status' => 'live',
            'bids_count' => 3,
            'bidders_count' => 3,
        ]);

        $bids = [
            [1, 200000, time() - 5400],
            [4, 230000, time() - 2700],
            [1, 240000, time() - 600],
        ];

        foreach ($bids as $index => [$userId, $amount, $ts]) {
            $this->db->insert('bw_bids', [
                'auction_id' => $auctionPostId,
                'user_id' => $userId,
                'amount' => $amount,
                'max_amount' => null,
                'placed_at' => gmdate('Y-m-d H:i:s', $ts),
                'is_auto' => 0,
                'is_winning' => $index === count($bids) - 1 ? 1 : 0,
            ]);
        }

        // Một phiên đấu giá đã kết thúc để có dữ liệu "đã có người thắng"
        $endedPostId = $this->db->insert('pw_posts', [
            'post_type' => 'bw_auction',
            'post_status' => 'publish',
            'post_title' => 'Đã đóng đấu giá Sapiens bản cũ',
            'post_name' => 'da-dong-dau-gia-sapiens',
            'post_content' => 'Bản 2018, gáy hơi bạc màu.',
            'post_excerpt' => 'Đã đóng đấu giá Sapiens bản cũ',
            'post_author' => 5,
            'post_date' => gmdate('Y-m-d H:i:s', time() - 172800),
        ]);

        $this->db->insert('pw_post_bw_auction', [
            'post_id' => $endedPostId,
            'seller_id' => 2,
            'book_id' => 6,
            'current_price' => 250000,
            'starting_price' => 200000,
            'min_bid_step' => 10000,
            'reserve_estimate' => 240000,
            'starts_at' => gmdate('Y-m-d H:i:s', time() - 259200),
            'ends_at' => gmdate('Y-m-d H:i:s', time() - 172800),
            'status' => 'ended',
            'winner_user_id' => 4,
            'bids_count' => 5,
            'bidders_count' => 3,
        ]);

        return 2;
    }

    private function seedOrders(): int
    {
        $orders = [
            [
                'code' => 'BW-20260110-001', 'seller' => 1, 'buyer' => 1, 'status' => 'pending',
                'channel' => 'bookowl', 'name' => 'Minh Quân', 'phone' => '0901000001',
                'address' => 'Số 12 Ngõ 178 Thái Hà, Đống Đa, Hà Nội', 'payment' => 'cod',
                'items' => [['book_id' => 2, 'qty' => 1, 'price' => 185000]], 'days' => 1,
            ],
            [
                'code' => 'BW-20260109-002', 'seller' => 1, 'buyer' => 3, 'status' => 'confirmed',
                'channel' => 'zalo', 'name' => 'Bảo Trân', 'phone' => '0901000003',
                'address' => 'Số 45 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 'payment' => 'momo',
                'items' => [['book_id' => 3, 'qty' => 1, 'price' => 220000]], 'days' => 2,
            ],
            [
                'code' => 'BW-20260109-003', 'seller' => 2, 'buyer' => 4, 'status' => 'shipping',
                'channel' => 'shopee', 'name' => 'Nam Phương', 'phone' => '0901000004',
                'address' => 'Số 8 Trần Phú, Hà Đông, Hà Nội', 'payment' => 'cod',
                'items' => [['book_id' => 4, 'qty' => 2, 'price' => 199000]], 'days' => 3,
            ],
            [
                'code' => 'BW-20260108-004', 'seller' => 2, 'buyer' => 1, 'status' => 'delivered',
                'channel' => 'bookowl', 'name' => 'Minh Quân', 'phone' => '0901000001',
                'address' => 'Số 12 Ngõ 178 Thái Hà, Đống Đa, Hà Nội', 'payment' => 'cod',
                'items' => [['book_id' => 5, 'qty' => 1, 'price' => 89000]], 'days' => 5,
            ],
            [
                'code' => 'BW-20260108-005', 'seller' => 1, 'buyer' => 3, 'status' => 'cancelled',
                'channel' => 'facebook', 'name' => 'Bảo Trân', 'phone' => '0901000003',
                'address' => 'Số 45 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 'payment' => 'cod',
                'items' => [['book_id' => 8, 'qty' => 1, 'price' => 68000]], 'days' => 6,
            ],
        ];

        $count = 0;

        foreach ($orders as $o) {
            $subtotal = 0;

            foreach ($o['items'] as $item) {
                $subtotal += $item['price'] * $item['qty'];
            }

            $shipping = \Bookowl\Demo\Render\Money::shippingFee($subtotal);
            $createdAt = gmdate('Y-m-d H:i:s', time() - ($o['days'] * 86400));

            $postId = $this->db->insert('pw_posts', [
                'post_type' => 'bw_order',
                'post_status' => 'publish',
                'post_title' => 'Đơn hàng ' . $o['code'],
                'post_name' => 'don-hang-' . $o['code'],
                'post_content' => '',
                'post_excerpt' => '',
                'post_author' => $o['buyer'],
                'post_date' => $createdAt,
            ]);

            $this->db->insert('pw_post_bw_order', [
                'post_id' => $postId,
                'seller_id' => $o['seller'],
                'order_code' => $o['code'],
                'buyer_user_id' => $o['buyer'],
                'status' => $o['status'],
                'channel' => $o['channel'],
                'recipient_name' => $o['name'],
                'recipient_phone' => $o['phone'],
                'recipient_address' => $o['address'],
                'payment_method' => $o['payment'],
                'subtotal' => $subtotal,
                'shipping_fee' => $shipping,
                'discount' => 0,
                'total_amount' => $subtotal + $shipping,
                'is_paid' => in_array($o['status'], ['delivered', 'shipping'], true) ? 1 : 0,
                'notes' => '',
                'created_at' => $createdAt,
            ]);

            foreach ($o['items'] as $item) {
                $title = (string) $this->db->value(
                    'SELECT post_title FROM pw_posts WHERE id = :id AND post_type = "book"',
                    ['id' => $item['book_id']]
                );

                $this->db->insert('bow_order_items', [
                    'order_id' => $postId,
                    'book_id' => $item['book_id'],
                    'title_snapshot' => $title,
                    'unit_price' => $item['price'],
                    'quantity' => $item['qty'],
                    'line_total' => $item['price'] * $item['qty'],
                ]);
            }

            $this->db->insert('bow_order_events', [
                'order_id' => $postId,
                'actor_type' => 'buyer',
                'actor_id' => $o['buyer'],
                'type' => 'order_created',
                'payload' => json_encode(['channel' => $o['channel']], JSON_UNESCAPED_UNICODE),
                'created_at' => $createdAt,
            ]);

            $count++;
        }

        return $count;
    }

    private function seedConversations(): int
    {
        $conversations = [
            ['zalo', 'Bảo Trân', '0901000003', '0908000003', null, 2, 4, 3,
                "Chào shop, cuốn Sherlock bìa cứng còn không ạ?"],
            ['facebook', 'Nam Phương', '0901000004', '0908000004', '@namphuong.sach', 1, 1, 3,
                "Shop ơi, Tâm lý học trong kinh doanh còn hàng không?"],
            ['instagram', 'Trang', '0901000006', '0908000006', '@trang.doc.sach', 1, 2, 6,
                "Cho mình hỏi sách nào hợp để đọc cho mình 15 tuổi với"],
            ['tiktok', 'Hà Vy', '0901000007', '0908000007', '@havy.bookstagram', 1, 1, 2,
                "Video của shop hay quá, Vệ tinh trong lòng bàn tay còn ko"],
            ['shopee', 'Nam Phương', '0901000004', '0908000004', null, 2, 3, 5,
                "Mình đặt 2 cuốn Tâm lý học trong kinh doanh qua Shopee rồi nhé"],
            ['web', 'Quang Vinh', '0901000005', '0908000005', null, 1, null, 1,
                "Mình cần mua 2 cuốn Atomic Habits, gửi về Hà Nội"],
            ['bookowl', 'Minh Quân', '0901000001', '0901000001', null, 1, 1, 8,
                "Chào shop, mình vừa đặt đơn trên Bookowl ạ."],
            ['bookpress', 'Thu Hà', '0901000008', '0908000008', null, 1, null, 7,
                "Cuốn Sapiens của shop là bản năm mấy vậy ạ?"],
        ];

        $count = 0;

        foreach ($conversations as $i => [$channel, $name, $phone, $socialPhone, $handle, $seller, $linkedOrder, $days, $first]) {
            $conversationId = $this->db->insert('bow_conversations', [
                'channel' => $channel,
                'channel_account_id' => $channel . '@tri-thuc-books',
                'external_thread_id' => $channel . '-thread-' . ($i + 1),
                'customer_name' => $name,
                'customer_phone' => $phone,
                'customer_address' => $channel === 'web' ? 'Số 3 Trần Hưng Đạo, Hà Nội' : null,
                'social_handle' => $handle,
                'seller_id' => $seller,
                'linked_order_id' => $linkedOrder,
                'unread_count' => $i < 3 ? 1 : 0,
                'tags' => json_encode($i < 2 ? ['Bookowl', 'Cần giao'] : ['Bookowl'], JSON_UNESCAPED_UNICODE),
                'is_online' => $i % 3 === 0 ? 1 : 0,
                'last_message_at' => gmdate('Y-m-d H:i:s', time() - ($days * 3600)),
            ]);

            $thread = match ($channel) {
                'zalo' => [
                    ['customer', $first],
                    ['seller', 'Dạ còn bạn ạ, bản bìa cứng nội dung còn tốt.'],
                    ['customer', 'Giá bao nhiêu ạ?'],
                    ['seller', 'Dạ 220k, có giảm thêm nếu bạn lấy 2 cuốn ạ.'],
                ],
                'facebook' => [
                    ['customer', $first],
                    ['seller', 'Dạ còn hàng bạn nhé, shop gửi COD toàn quốc ạ.'],
                ],
                'instagram' => [
                    ['customer', $first],
                    ['seller', 'Dạ với bạn 15 tuổi thì em gợi ý mấy cuốn vừa sức và truyền cảm hứng ạ.'],
                    ['customer', 'Gửi em vài cuốn đi ạ'],
                ],
                'tiktok' => [
                    ['customer', $first],
                ],
                'shopee' => [
                    ['customer', $first],
                    ['seller', 'Dạ shop đã gửi mã vận đơn qua Shopee rồi bạn ạ.'],
                ],
                'web' => [
                    ['customer', $first],
                    ['seller', 'Dạ shop đã ghi nhận. Bạn cho mình địa chỉ và số điện thoại nhé.'],
                    ['customer', 'Số 3 Trần Hưng Đạo, Hà Nội. SĐT 0908000005.'],
                ],
                'bookowl' => [
                    ['customer', $first],
                ],
                default => [
                    ['customer', $first],
                    ['seller', 'Dạ bản 2018 ạ, shop còn 1 cuốn.'],
                ],
            };

            $step = 0;

            foreach ($thread as [$sender, $body]) {
                $this->db->insert('bow_messages', [
                    'conversation_id' => $conversationId,
                    'sender_type' => $sender,
                    'sender_id' => $sender === 'seller' ? ($seller === 1 ? 2 : 5) : null,
                    'body' => $body,
                    'message_type' => 'text',
                    'is_read' => $sender === 'seller' ? 1 : 0,
                    'created_at' => gmdate('Y-m-d H:i:s', time() - ($days * 3600) + ($step * 180)),
                ]);

                $step++;
            }

            // Gắn hội thoại vào đơn hàng nếu có
            if ($linkedOrder !== null) {
                $this->db->run(
                    'UPDATE pw_post_bw_order SET conversation_id = :c WHERE post_id = :p',
                    ['c' => $conversationId, 'p' => $linkedOrder]
                );
            }

            $count++;
        }

        // Card đơn hàng trong hội thoại Bookowl
        $this->db->insert('bow_messages', [
            'conversation_id' => 7,
            'sender_type' => 'system',
            'body' => 'Đơn hàng mới từ Bookowl',
            'message_type' => 'order_card',
            'linked_order_id' => 1,
            'order_action_type' => 'draft_created',
            'created_at' => gmdate('Y-m-d H:i:s', time() - 86400),
        ]);

        // Một hội thoại chờ soạn đơn để demo luồng AI ngay khi mở app
        $draftConversationId = $this->db->insert('bow_conversations', [
            'channel' => 'zalo',
            'channel_account_id' => 'zalo@tri-thuc-books',
            'external_thread_id' => 'zalo-thread-draft',
            'customer_name' => 'Lê Hoàng',
            'customer_phone' => '0908000009',
            'customer_address' => null,
            'social_handle' => null,
            'seller_id' => 1,
            'unread_count' => 2,
            'tags' => json_encode(['Bookowl'], JSON_UNESCAPED_UNICODE),
            'is_online' => 1,
            'last_message_at' => gmdate('Y-m-d H:i:s', time() - 240),
        ]);

        foreach ([
            ['customer', 'Shop ơi cho mình hỏi cuốn Sherlock Holmes bìa cứng còn hàng không'],
            ['seller', 'Dạ còn bạn ạ, bìa cứng NXB Văn Học còn tốt.'],
            ['customer', 'Ok cho mình đặt 1 cuốn. Tên là Lê Hoàng, sdt 0908000009, địa chỉ số 22 ngõ 42 Trần Duy Hưng Hà Nội'],
        ] as [$sender, $body]) {
            $this->db->insert('bow_messages', [
                'conversation_id' => $draftConversationId,
                'sender_type' => $sender,
                'body' => $body,
                'message_type' => 'text',
                'is_read' => $sender === 'seller' ? 1 : 0,
                'created_at' => gmdate('Y-m-d H:i:s', time() - (300 - (++$step * 60))),
            ]);
        }

        $this->db->insert('bow_stream_events', [
            'channel' => 'seller.1',
            'event_type' => 'message.received',
            'payload' => json_encode([
                'conversation_id' => $draftConversationId,
                'preview' => 'Ok cho mình đặt 1 cuốn...',
                'unread_count' => 2,
            ], JSON_UNESCAPED_UNICODE),
        ]);

        return $count + 1;
    }

    private function seedAiRules(): int
    {
        // rule_key = intent.<intent>.<kind>.<tên>; phần sau chỉ để đọc dễ
        $rules = [
            ['place_order', 'keyword', 'mua', 1.4, null],
            ['place_order', 'keyword', 'đặt', 1.2, null],
            ['place_order', 'keyword', 'order', 1.0, null],
            ['place_order', 'regex', '(?:cho\s*mình|cho\s*em|cho\s+tôi)', 1.5, null],
            ['place_order', 'regex', 'số\s*lượng|sl\s*:', 0.8, null],
            ['place_order', 'regex', '(?:mua|đặt)\s+\d{1,3}\s*(?:cuốn|quyển|bộ)', 1.8, null],
            ['place_order', 'keyword', 'giao', 0.7, 'negation=khong'],

            ['ask_price', 'keyword', 'giá', 1.6, null],
            ['ask_price', 'regex', 'bao\s*nhiêu|thế\s*nào', 1.0, null],
            ['ask_price', 'keyword', 'rẻ', 0.8, null],

            ['ask_stock', 'keyword', 'còn', 1.2, null],
            ['ask_stock', 'keyword', 'hàng', 1.0, null],
            ['ask_stock', 'keyword', 'tồn', 1.2, null],
            ['ask_stock', 'keyword', 'kho', 1.0, null],
            ['ask_stock', 'regex', 'còn\s*(?:không)?\s*(?:hàng|ko)?', 1.4, null],

            ['ask_shipping', 'keyword', 'ship', 1.6, null],
            ['ask_shipping', 'keyword', 'vận chuyển', 1.6, null],
            ['ask_shipping', 'keyword', 'giao hàng', 1.2, null],
            ['ask_shipping', 'keyword', 'cod', 1.0, null],

            ['confirm', 'keyword', 'ok', 1.0, null],
            ['confirm', 'keyword', 'được', 0.9, null],
            ['confirm', 'keyword', 'chốt', 1.4, null],
            ['confirm', 'keyword', 'xác nhận', 1.5, null],
            ['confirm', 'keyword', 'ừ', 0.8, null],
            ['confirm', 'keyword', 'vâng', 0.8, null],

            ['cancel', 'keyword', 'huỷ', 1.8, null],
            ['cancel', 'keyword', 'hủy', 1.8, null],
            ['cancel', 'keyword', 'huỷ đơn', 2.0, null],
            ['cancel', 'regex', 'thôi\s+(?:vậy|đi|đừng)', 1.4, null],

            ['negotiate', 'keyword', 'giảm', 1.6, null],
            ['negotiate', 'keyword', 'rẻ hơn', 1.6, null],
            ['negotiate', 'keyword', 'giảm giá', 1.8, null],
            ['negotiate', 'keyword', 'bao nhiêu', 0.6, null],

            ['ask_recommendation', 'keyword', 'gợi ý', 1.8, null],
            ['ask_recommendation', 'keyword', 'recommend', 1.5, null],
            ['ask_recommendation', 'keyword', 'nên đọc', 1.8, null],
            ['ask_recommendation', 'keyword', 'gợi ý sách', 2.0, null],
            ['ask_recommendation', 'keyword', 'chọn sách', 1.4, null],
            ['ask_recommendation', 'keyword', 'hợp', 0.8, null],

            ['greet', 'keyword', 'chào', 1.5, null],
            ['greet', 'keyword', 'hello', 1.2, null],
            ['greet', 'keyword', 'hi', 0.9, null],

            ['thanks', 'keyword', 'cảm ơn', 1.8, null],
            ['thanks', 'keyword', 'cám ơn', 1.8, null],
            ['thanks', 'keyword', 'thanks', 1.2, null],
        ];

        $count = 0;

        foreach ($rules as [$intent, $kind, $pattern, $weight, $notes]) {
            // "cảm ơn" và "cám ơn" bỏ dấu ra cùng một slug → thêm hậu tố ngắn
            $slug = substr(self::keySlug($pattern), 0, 50);
            $slug .= '-' . substr(sha1($intent . $kind . $pattern), 0, 6);

            $this->db->insert('bow_ai_rules', [
                'rule_key' => sprintf('intent.%s.%s.%s', $intent, $kind, $slug),
                'mode' => null,
                'kind' => $kind,
                'pattern' => $pattern,
                'weight' => $weight,
                'enabled' => 1,
                'notes' => $notes,
            ]);

            $count++;
        }

        return $count;
    }

    private function seedAiTemplates(): int
    {
        // Nội dung mẫu cũng nằm trong bow_ai_templates để seller sửa được
        // mà không cần sửa file (xem thêm `bow:ai:templates` trong README).
        $rows = [];

        foreach (glob(dirname(__DIR__) . '/resources/ai-templates/*/*.php') ?: [] as $file) {
            $lines = require $file;
            $relative = str_replace('\\', '/', $file);
            preg_match('#ai-templates/([^/]+)/([^/]+)\.php$#', $relative, $m);

            if (!isset($m[1], $m[2]) || !is_array($lines)) {
                continue;
            }

            $modeDir = $m[1];
            $intent = $m[2];

            foreach ($lines as $line) {
                $slots = [];

                if (preg_match_all('/\{(\w+)\}/u', (string) $line['text'], $sm) > 0) {
                    $slots = $sm[1];
                }

                $rows[] = [
                    'template_key' => sprintf('%s.%s.%s', $modeDir, $intent, $line['id']),
                    'mode' => $modeDir === 'order_draft' ? 'order_draft' : $modeDir,
                    'intent' => $intent,
                    'text' => $line['text'],
                    'slots' => json_encode($slots, JSON_UNESCAPED_UNICODE),
                    'weight' => 1.0,
                    'enabled' => 1,
                ];
            }
        }

        foreach ($rows as $row) {
            $this->db->insert('bow_ai_templates', $row);
        }

        return count($rows);
    }

    private function seedBookVectors(): void
    {
        $books = new BookRepository($this->db);
        (new \Bookowl\Demo\Ai\Recommender($this->db, $books))->reindex();
    }

    private static function slugify(string $text): string
    {
        return trim(strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', self::fold($text))), '-');
    }

    /** Khoá rule phải ổn định và giống nhau giữa MySQL/SQLite */
    private static function keySlug(string $text): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9]+/', '-', self::fold($text));
    }

    private static function fold(string $text): string
    {
        return \Bookowl\Demo\Ai\TextNormalizer::stripAccents($text);
    }
}