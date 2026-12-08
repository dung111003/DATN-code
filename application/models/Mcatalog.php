<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Truy vấn sản phẩm có bộ lọc (dùng chung cho trang sản phẩm, danh mục, tìm kiếm và admin),
 * danh mục, nhà cung cấp và đánh giá sản phẩm.
 */
class Mcatalog extends CI_Model {

	const PRICE_EXPR = '(CASE WHEN p.price_sale > 0 THEN p.price_sale ELSE p.price END)';
	const STOCK_EXPR = '(p.number - p.number_buy)';

	public static function sort_options()
	{
		return array(
			'newest'     => 'Mới nhất',
			'bestseller' => 'Bán chạy nhất',
			'price_asc'  => 'Giá thấp → cao',
			'price_desc' => 'Giá cao → thấp',
			'discount'   => 'Giảm giá nhiều',
			'rating'     => 'Đánh giá cao',
			'name_asc'   => 'Tên A → Z',
			'name_desc'  => 'Tên Z → A',
		);
	}

	public static function price_ranges()
	{
		return array(
			'0-2000000'         => 'Dưới 2 triệu',
			'2000000-5000000'   => '2 - 5 triệu',
			'5000000-10000000'  => '5 - 10 triệu',
			'10000000-20000000' => '10 - 20 triệu',
			'20000000-30000000' => '20 - 30 triệu',
			'30000000-0'        => 'Trên 30 triệu',
		);
	}

	/** Chuẩn hóa tham số lọc từ $_GET */
	public function parse_filters(array $in)
	{
		$f = array();
		$f['q'] = isset($in['q']) ? trim($in['q']) : (isset($in['search']) ? trim($in['search']) : '');
		$f['cat'] = isset($in['cat']) ? trim($in['cat']) : '';
		$f['producer'] = array();
		if ( ! empty($in['producer']))
		{
			$f['producer'] = array_values(array_filter(array_map('intval', (array) $in['producer'])));
		}
		$f['price_min'] = isset($in['price_min']) && $in['price_min'] !== '' ? max(0, (int) preg_replace('/\D/', '', $in['price_min'])) : '';
		$f['price_max'] = isset($in['price_max']) && $in['price_max'] !== '' ? max(0, (int) preg_replace('/\D/', '', $in['price_max'])) : '';
		if ( ! empty($in['price']) && strpos($in['price'], '-') !== FALSE)
		{
			list($a, $b) = explode('-', $in['price'], 2);
			$f['price_min'] = (int) $a ?: '';
			$f['price_max'] = (int) $b ?: '';
			$f['price'] = $in['price'];
		}
		$f['sale'] = ! empty($in['sale']) ? 1 : 0;
		$f['instock'] = ! empty($in['instock']) ? 1 : 0;
		$f['rating'] = isset($in['rating']) ? max(0, min(5, (int) $in['rating'])) : 0;
		$f['sort'] = (isset($in['sort']) && array_key_exists($in['sort'], self::sort_options())) ? $in['sort'] : 'newest';
		return $f;
	}

	protected function apply(array $f, $admin = FALSE)
	{
		$this->db->from('db_product p');
		$this->db->where('p.trash', isset($f['trash']) ? (int) $f['trash'] : 1);
		if ( ! $admin)
		{
			$this->db->where('p.status', 1);
		}
		elseif (isset($f['status']) && $f['status'] !== '')
		{
			$this->db->where('p.status', (int) $f['status']);
		}

		if ( ! empty($f['q']))
		{
			$words = preg_split('/\s+/', $f['q']);
			$this->db->group_start();
			foreach ($words as $w)
			{
				if ($w !== '') $this->db->like('p.name', $w);
			}
			$this->db->group_end();
		}
		if ( ! empty($f['cat_ids']))
		{
			$this->db->where_in('p.catid', $f['cat_ids']);
		}
		if ( ! empty($f['producer']))
		{
			$this->db->where_in('p.producer', $f['producer']);
		}
		if ($f['price_min'] !== '' && $f['price_min'] > 0)
		{
			$this->db->where(self::PRICE_EXPR.' >=', (int) $f['price_min'], FALSE);
		}
		if ($f['price_max'] !== '' && $f['price_max'] > 0)
		{
			$this->db->where(self::PRICE_EXPR.' <=', (int) $f['price_max'], FALSE);
		}
		if ( ! empty($f['sale']))
		{
			$this->db->where('p.sale >', 0);
		}
		if ( ! empty($f['instock']))
		{
			$this->db->where(self::STOCK_EXPR.' >', 0, FALSE);
		}
		if ( ! empty($f['stock']))
		{
			if ($f['stock'] === 'out') $this->db->where(self::STOCK_EXPR.' <=', 0, FALSE);
			if ($f['stock'] === 'low') $this->db->where(self::STOCK_EXPR.' >', 0, FALSE)->where(self::STOCK_EXPR.' <=', 10, FALSE);
			if ($f['stock'] === 'in')  $this->db->where(self::STOCK_EXPR.' >', 10, FALSE);
		}
		if ( ! empty($f['rating']))
		{
			$this->db->where('(SELECT AVG(r.rating) FROM db_review r WHERE r.product_id = p.id AND r.status = 1) >=', (int) $f['rating'], FALSE);
		}
	}

	protected function apply_sort($sort)
	{
		switch ($sort)
		{
			case 'bestseller': $this->db->order_by('p.number_buy', 'desc'); break;
			case 'price_asc':  $this->db->order_by(self::PRICE_EXPR, 'asc', FALSE); break;
			case 'price_desc': $this->db->order_by(self::PRICE_EXPR, 'desc', FALSE); break;
			case 'discount':   $this->db->order_by('p.sale', 'desc'); break;
			case 'rating':     $this->db->order_by('avg_rating', 'desc')->order_by('review_count', 'desc'); break;
			case 'name_asc':   $this->db->order_by('p.name', 'asc'); break;
			case 'name_desc':  $this->db->order_by('p.name', 'desc'); break;
			case 'stock_asc':  $this->db->order_by(self::STOCK_EXPR, 'asc', FALSE); break;
			case 'oldest':     $this->db->order_by('p.id', 'asc'); break;
			default:           $this->db->order_by('p.created', 'desc'); break;
		}
		$this->db->order_by('p.id', 'desc');
	}

	public function products(array $f, $limit, $offset = 0, $admin = FALSE)
	{
		$this->db->select('p.*, '.self::PRICE_EXPR.' AS final_price, '.self::STOCK_EXPR.' AS stock,
			c.name AS category_name, c.link AS category_link, pr.name AS producer_name,
			(SELECT ROUND(AVG(r.rating),1) FROM db_review r WHERE r.product_id = p.id AND r.status = 1) AS avg_rating,
			(SELECT COUNT(*) FROM db_review r WHERE r.product_id = p.id AND r.status = 1) AS review_count', FALSE);
		$this->apply($f, $admin);
		$this->db->join('db_category c', 'c.id = p.catid', 'left');
		$this->db->join('db_producer pr', 'pr.id = p.producer', 'left');
		$this->apply_sort($f['sort']);
		$this->db->limit($limit, $offset);
		return $this->db->get()->result_array();
	}

	public function count(array $f, $admin = FALSE)
	{
		$this->apply($f, $admin);
		return $this->db->count_all_results();
	}

	/** Số lượng sản phẩm theo nhà cung cấp trong tập kết quả hiện tại (bỏ qua lọc nhà cung cấp) */
	public function producer_facets(array $f)
	{
		$f['producer'] = array();
		$this->db->select('pr.id, pr.name, COUNT(*) AS total');
		$this->apply($f);
		$this->db->join('db_producer pr', 'pr.id = p.producer');
		$this->db->group_by('pr.id')->order_by('total', 'desc');
		return $this->db->get()->result_array();
	}

	public function product_by_alias($alias)
	{
		return $this->db->select('p.*, '.self::PRICE_EXPR.' AS final_price, '.self::STOCK_EXPR.' AS stock, c.name AS category_name, c.link AS category_link, c.parentid AS category_parent, pr.name AS producer_name', FALSE)
			->from('db_product p')
			->join('db_category c', 'c.id = p.catid', 'left')
			->join('db_producer pr', 'pr.id = p.producer', 'left')
			->where('p.alias', $alias)->where('p.trash', 1)->limit(1)->get()->row_array();
	}

	/** Lấy nhiều sản phẩm theo id (đang bán) */
	public function products_by_ids(array $ids)
	{
		$ids = array_values(array_filter(array_map('intval', $ids)));
		if (empty($ids)) return array();
		$rows = $this->db->select('p.*, '.self::PRICE_EXPR.' AS final_price, '.self::STOCK_EXPR.' AS stock', FALSE)
			->from('db_product p')->where_in('p.id', $ids)->where('p.status', 1)->where('p.trash', 1)
			->get()->result_array();
		$out = array();
		foreach ($rows as $r) $out[$r['id']] = $r;
		return $out;
	}

	public function related($product, $limit = 8)
	{
		$f = $this->parse_filters(array());
		$f['cat_ids'] = array((int) $product['catid']);
		$this->db->where('p.id !=', (int) $product['id']);
		return $this->products($f, $limit);
	}

	// ----------------- DANH MỤC -----------------

	public function categories()
	{
		return $this->db->where('trash', 1)->where('status', 1)->order_by('orders asc, id asc')->get('db_category')->result_array();
	}

	/** Cây danh mục 2 cấp kèm số sản phẩm đang bán */
	public function category_tree()
	{
		$counts = array();
		foreach ($this->db->query('SELECT catid, COUNT(*) n FROM db_product WHERE trash = 1 AND status = 1 GROUP BY catid')->result_array() as $r)
		{
			$counts[$r['catid']] = (int) $r['n'];
		}
		$all = $this->categories();
		$tree = array();
		foreach ($all as $c)
		{
			if ((int) $c['parentid'] === 0)
			{
				$c['children'] = array();
				$c['total'] = isset($counts[$c['id']]) ? $counts[$c['id']] : 0;
				$tree[$c['id']] = $c;
			}
		}
		foreach ($all as $c)
		{
			if (isset($tree[$c['parentid']]))
			{
				$c['total'] = isset($counts[$c['id']]) ? $counts[$c['id']] : 0;
				$tree[$c['parentid']]['children'][] = $c;
				$tree[$c['parentid']]['total'] += $c['total'];
			}
		}
		return $tree;
	}

	public function category_by_link($link)
	{
		return $this->db->where('link', $link)->where('trash', 1)->where('status', 1)->limit(1)->get('db_category')->row_array();
	}

	public function category($id)
	{
		return $this->db->where('id', (int) $id)->get('db_category')->row_array();
	}

	/** id danh mục + toàn bộ danh mục con */
	public function category_ids_with_children($id)
	{
		$ids = array((int) $id);
		$queue = array((int) $id);
		while ($queue)
		{
			$pid = array_shift($queue);
			foreach ($this->db->select('id')->where('parentid', $pid)->where('trash', 1)->get('db_category')->result_array() as $r)
			{
				$ids[] = (int) $r['id'];
				$queue[] = (int) $r['id'];
			}
		}
		return $ids;
	}

	public function producers()
	{
		return $this->db->where('trash', 1)->where('status', 1)->order_by('name')->get('db_producer')->result_array();
	}

	public function price_bounds()
	{
		return $this->db->query('SELECT MIN('.self::PRICE_EXPR.') mn, MAX('.self::PRICE_EXPR.') mx FROM db_product p WHERE p.trash = 1 AND p.status = 1')->row_array();
	}

	// ----------------- ĐÁNH GIÁ -----------------

	public function reviews($product_id, $limit = 20)
	{
		return $this->db->where('product_id', (int) $product_id)->where('status', 1)
			->order_by('created_at', 'desc')->limit($limit)->get('db_review')->result_array();
	}

	public function review_summary($product_id)
	{
		$rows = $this->db->query('SELECT rating, COUNT(*) n FROM db_review WHERE product_id = ? AND status = 1 GROUP BY rating', array((int) $product_id))->result_array();
		$dist = array(5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0);
		$total = 0; $sum = 0;
		foreach ($rows as $r)
		{
			$dist[(int) $r['rating']] = (int) $r['n'];
			$total += (int) $r['n'];
			$sum += (int) $r['rating'] * (int) $r['n'];
		}
		return array('total' => $total, 'avg' => $total ? round($sum / $total, 1) : 0, 'dist' => $dist);
	}

	public function add_review($data)
	{
		$this->db->insert('db_review', $data);
	}

	/** Khách đã mua và nhận sản phẩm này chưa (để gắn nhãn "Đã mua hàng") */
	public function customer_bought($customer_id, $product_id)
	{
		return $this->db->from('db_orderdetail d')->join('db_order o', 'o.id = d.orderid')
			->where('o.customerid', (int) $customer_id)->where('d.productid', (int) $product_id)->where('o.status', 2)
			->count_all_results() > 0;
	}
}
