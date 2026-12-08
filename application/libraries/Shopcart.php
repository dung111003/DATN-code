<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Giỏ hàng lưu trong session 'cart' dạng array(product_id => số lượng).
 * Mọi nơi (header, trang giỏ hàng, thanh toán, tạo đơn) đều lấy dữ liệu qua thư viện này,
 * sản phẩm đã bị xóa / ẩn sẽ tự động bị loại khỏi giỏ để tránh lỗi trường NULL.
 */
class Shopcart {

	protected $CI;
	protected $cache = NULL;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->library('session');
		$this->CI->load->model('Mcatalog');
		$this->CI->load->model('Mvoucher');
	}

	protected function raw()
	{
		$cart = $this->CI->session->userdata('cart');
		return is_array($cart) ? $cart : array();
	}

	protected function save(array $cart)
	{
		$this->cache = NULL;
		if (empty($cart)) $this->CI->session->unset_userdata('cart');
		else $this->CI->session->set_userdata('cart', $cart);
	}

	/** Danh sách sản phẩm trong giỏ, đã chuẩn hóa và loại bỏ sản phẩm không hợp lệ. */
	public function items()
	{
		if ($this->cache !== NULL) return $this->cache;
		$cart = $this->raw();
		$products = $this->CI->Mcatalog->products_by_ids(array_keys($cart));
		$items = array();
		$changed = FALSE;
		foreach ($cart as $id => $qty)
		{
			$qty = (int) $qty;
			if ( ! isset($products[$id]) || $qty <= 0)
			{
				unset($cart[$id]);
				$changed = TRUE;
				continue;
			}
			$p = $products[$id];
			$price = (int) $p['final_price'];
			$stock = max(0, (int) $p['stock']);
			$items[$id] = array(
				'id'             => (int) $p['id'],
				'name'           => (string) $p['name'],
				'alias'          => (string) $p['alias'],
				'avatar'         => (string) $p['avatar'],
				'image'          => product_img($p['avatar']),
				'price'          => $price,
				'price_original' => (int) $p['price'],
				'sale'           => (int) $p['sale'],
				'qty'            => $qty,
				'stock'          => $stock,
				'line_total'     => $price * $qty,
				'not_enough'     => $qty > $stock,
			);
		}
		if ($changed) $this->save($cart);
		$this->cache = $items;
		return $items;
	}

	public function is_empty()
	{
		return count($this->items()) === 0;
	}

	public function total_qty()
	{
		$n = 0;
		foreach ($this->items() as $i) $n += $i['qty'];
		return $n;
	}

	public function subtotal()
	{
		$s = 0;
		foreach ($this->items() as $i) $s += $i['line_total'];
		return $s;
	}

	public function has_stock_problem()
	{
		foreach ($this->items() as $i) if ($i['not_enough']) return TRUE;
		return FALSE;
	}

	/** @return array ('ok' => bool, 'message' => string) */
	public function add($id, $qty = 1)
	{
		$id = (int) $id;
		$qty = max(1, (int) $qty);
		$products = $this->CI->Mcatalog->products_by_ids(array($id));
		if ( ! isset($products[$id])) return array('ok' => FALSE, 'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
		$stock = (int) $products[$id]['stock'];
		$cart = $this->raw();
		$new = (isset($cart[$id]) ? (int) $cart[$id] : 0) + $qty;
		if ($stock <= 0) return array('ok' => FALSE, 'message' => 'Sản phẩm đã hết hàng.');
		if ($new > $stock)
		{
			$new = $stock;
			$cart[$id] = $new;
			$this->save($cart);
			return array('ok' => TRUE, 'message' => 'Chỉ còn '.$stock.' sản phẩm trong kho, đã cập nhật số lượng tối đa.');
		}
		$cart[$id] = $new;
		$this->save($cart);
		return array('ok' => TRUE, 'message' => 'Đã thêm "'.$products[$id]['name'].'" vào giỏ hàng.');
	}

	public function update($id, $qty)
	{
		$id = (int) $id;
		$cart = $this->raw();
		if ( ! isset($cart[$id])) return array('ok' => FALSE, 'message' => 'Sản phẩm không có trong giỏ hàng.');
		$qty = (int) $qty;
		if ($qty <= 0) return $this->remove($id);
		$products = $this->CI->Mcatalog->products_by_ids(array($id));
		$stock = isset($products[$id]) ? (int) $products[$id]['stock'] : 0;
		if ($qty > $stock)
		{
			$cart[$id] = max(1, $stock);
			$this->save($cart);
			return array('ok' => FALSE, 'message' => 'Chỉ còn '.$stock.' sản phẩm trong kho.');
		}
		$cart[$id] = $qty;
		$this->save($cart);
		return array('ok' => TRUE, 'message' => 'Cập nhật giỏ hàng thành công!');
	}

	public function remove($id)
	{
		$cart = $this->raw();
		unset($cart[(int) $id]);
		$this->save($cart);
		return array('ok' => TRUE, 'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.');
	}

	public function clear()
	{
		$this->save(array());
		$this->remove_coupon();
	}

	// ---------------- Voucher ----------------

	public function apply_coupon($code)
	{
		$res = $this->CI->Mvoucher->check($code, $this->subtotal());
		if ($res['ok']) $this->CI->session->set_userdata('coupon_code', $res['voucher']['code']);
		return $res;
	}

	public function remove_coupon()
	{
		$this->CI->session->unset_userdata(array('coupon_code', 'coupon_price', 'id_coupon_price'));
	}

	/** Voucher đang áp dụng (được kiểm tra lại theo tổng tiền hiện tại). */
	public function coupon()
	{
		$code = $this->CI->session->userdata('coupon_code');
		if ( ! $code) return NULL;
		$res = $this->CI->Mvoucher->check($code, $this->subtotal());
		return $res;
	}

	// ---------------- Tổng tiền ----------------

	public function shipping_fee($subtotal = NULL)
	{
		$subtotal = ($subtotal === NULL) ? $this->subtotal() : $subtotal;
		$cfg = $this->CI->db->get('db_config')->row_array();
		$fee = $cfg ? (int) $cfg['priceShip'] : 30000;
		$free = ($cfg && isset($cfg['free_ship_min'])) ? (int) $cfg['free_ship_min'] : 0;
		if ($subtotal <= 0) return 0;
		if ($free > 0 && $subtotal >= $free) return 0;
		return $fee;
	}

	public function free_ship_min()
	{
		$cfg = $this->CI->db->get('db_config')->row_array();
		return ($cfg && isset($cfg['free_ship_min'])) ? (int) $cfg['free_ship_min'] : 0;
	}

	public function summary()
	{
		$subtotal = $this->subtotal();
		$shipping = $this->shipping_fee($subtotal);
		$coupon = $this->coupon();
		$discount = ($coupon && $coupon['ok']) ? $coupon['discount'] : 0;
		return array(
			'items'     => $this->items(),
			'qty'       => $this->total_qty(),
			'subtotal'  => $subtotal,
			'shipping'  => $shipping,
			'discount'  => $discount,
			'coupon'    => $coupon,
			'total'     => max(0, $subtotal + $shipping - $discount),
			'free_ship' => $this->free_ship_min(),
		);
	}
}
