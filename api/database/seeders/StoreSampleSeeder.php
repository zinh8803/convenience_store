<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\ImageResource;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StockLocation;
use App\Models\Unit;
use App\Models\User;
use App\Services\Admin\OrderManagementService;
use App\Services\Admin\ProcurementAndInventoryService;
use App\Services\Admin\PromotionAndCrmService;
use App\Services\Customer\CartAndCheckoutService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StoreSampleSeeder extends Seeder
{
    public function run(
        ProcurementAndInventoryService $inventory,
        PromotionAndCrmService $crm,
        CartAndCheckoutService $checkout,
        OrderManagementService $orders,
    ): void {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Chỉ nạp mẫu trong môi trường local hoặc testing.');
        }

        if (User::where('email', 'admin@freshmart.test')->exists()) {
            $this->command?->info('Đã có tài khoản mẫu. Giữ nguyên dữ liệu.');

            return;
        }

        $adminPassword = Str::random(16);
        $buyerPassword = Str::random(16);
        DB::transaction(function () use ($adminPassword, $buyerPassword, $inventory, $crm, $checkout, $orders) {
            $admin = User::create(['name' => 'Quản trị FreshMart', 'email' => 'admin@freshmart.test',
                'password_hash' => $adminPassword, 'status' => 'active']);
            $role = Role::firstOrCreate(['code' => 'chain_admin', 'scope_type' => 'global'], ['name' => 'Quản trị chuỗi']);
            $admin->globalRoles()->attach($role);
            $buyer = User::create(['name' => 'Minh An', 'email' => 'khach@freshmart.test',
                'phone' => '0900000011', 'password_hash' => $buyerPassword, 'status' => 'active']);
            $customer = Customer::create(['user_id' => $buyer->id, 'customer_code' => 'KH-MAU-01',
                'full_name' => $buyer->name, 'phone' => $buyer->phone, 'email' => $buyer->email, 'status' => 'active']);
            $address = CustomerAddress::create(['customer_id' => $customer->id, 'recipient_name' => $buyer->name,
                'phone' => $buyer->phone, 'address_line' => '25 Nguyễn Huệ', 'administrative_area' => 'Quận 1, TP.HCM',
                'is_default' => true]);
            $crm->adjustCustomerLoyaltyPoints($customer->id, 100, $admin->id);

            $brand = Brand::firstOrCreate(['slug' => 'freshmart'], ['name' => 'FreshMart', 'status' => 'active']);
            $variants = [];
            foreach ([
                ['bento_teriyaki', 'Cơm gà Teriyaki', 'Bữa ăn', 'Hộp', 35000],
                ['bento_beef', 'Cơm bò sốt tiêu', 'Bữa ăn', 'Hộp', 42000],
                ['onigiri', 'Cơm nắm cá ngừ', 'Bữa ăn', 'Cái', 16000],
                ['banh_mi', 'Bánh mì thịt nướng', 'Bữa ăn', 'Ổ', 22000],
                ['water_bottle', 'Nước khoáng 500 ml', 'Đồ uống', 'Chai', 7000],
                ['orange_juice', 'Nước cam 330 ml', 'Đồ uống', 'Chai', 19000],
                ['iced_coffee', 'Cà phê sữa đá', 'Đồ uống', 'Ly', 18000],
                ['tea_pack6', 'Trà xanh lốc 6 chai', 'Đồ uống', 'Lốc', 55000],
                ['tuna_can', 'Cá ngừ ngâm dầu 150 g', 'Thực phẩm khô', 'Lon', 32000],
                ['ramen_bowl', 'Mì tô vị bò cay', 'Thực phẩm khô', 'Tô', 15000],
                ['milk_carton', 'Sữa tươi 180 ml', 'Sữa và tráng miệng', 'Hộp', 9500],
                ['flan_duo', 'Bánh flan bộ đôi', 'Sữa và tráng miệng', 'Hộp', 18000],
                ['wet_wipes', 'Khăn ướt 80 tờ', 'Gia dụng', 'Gói', 25000],
                ['batteries', 'Pin AA vỉ 4 viên', 'Gia dụng', 'Vỉ', 39000],
            ] as $i => [$art, $name, $group, $unitName, $price]) {
                $unit = Unit::firstOrCreate(['code' => 'FM-'.Str::upper(Str::slug($unitName))],
                    ['name' => $unitName, 'allows_fraction' => false]);
                $category = Category::firstOrCreate(['slug' => Str::slug($group)],
                    ['name' => $group, 'sort_order' => $i, 'status' => 'active']);
                $product = Product::create(['brand_id' => $brand->id, 'name' => $name, 'slug' => Str::slug($name),
                    'description' => $name.' · FreshMart · '.$group, 'status' => 'active']);
                $product->categories()->attach($category);
                $product->images()->create(['resource_id' => ImageResource::forPath('/sample/'.$art.'.svg')->id,
                    'alt_text' => $name, 'sort_order' => 0]);
                $variants[] = ProductVariant::create(['product_id' => $product->id, 'sku' => sprintf('FM-%03d', $i + 1),
                    'name' => $name, 'unit_id' => $unit->id, 'default_price' => $price,
                    'track_lot' => false, 'track_expiry' => false, 'status' => 'active']);
            }

            $branches = [];
            foreach ([
                ['FM01', 'Bến Nghé', '12 Nguyễn Huệ, Quận 1, TP.HCM', 10.774, 106.704],
                ['FM02', 'Thảo Điền', '18 Xuân Thủy, Thủ Đức, TP.HCM', 10.803, 106.733],
                ['FM03', 'Võ Thị Sáu', '36 Võ Văn Tần, Quận 3, TP.HCM', 10.778, 106.691],
            ] as $index => [$code, $area, $line, $lat, $lng]) {
                $branch = Branch::create(['code' => $code, 'name' => 'FreshMart '.$area, 'address' => $line,
                    'latitude' => $lat, 'longitude' => $lng, 'timezone' => 'Asia/Ho_Chi_Minh', 'status' => 'active']);
                $branches[] = $branch;
                $location = StockLocation::create(['branch_id' => $branch->id, 'code' => $code.'-SALE',
                    'name' => 'Quầy '.$area, 'type' => 'sales', 'is_sellable' => true, 'status' => 'active']);
                $items = [];
                foreach ($variants as $i => $variant) {
                    BranchProduct::create(['branch_id' => $branch->id, 'variant_id' => $variant->id, 'is_active' => true]);
                    $items[] = ['stock_location_id' => $location->id, 'variant_id' => $variant->id,
                        'quantity' => 20 + $index * 5 + $i, 'unit_cost' => (int) ($variant->default_price * 0.7)];
                }
                $inventory->createInventoryDocument(['code' => 'SAMPLE-'.$code, 'branch_id' => $branch->id,
                    'type' => 'receipt', 'status' => 'posted', 'items' => $items], $admin->id);
            }

            $promotion = $crm->createPromotion(['name' => 'Chào khách mới', 'type' => 'order_discount',
                'discount_type' => 'percent', 'discount_value' => 10, 'max_discount' => 30000,
                'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(), 'status' => 'active']);
            $crm->createCoupon(['promotion_id' => $promotion->id, 'code' => 'FRESH10', 'status' => 'active']);

            $category = PostCategory::create(['name' => 'Góc cửa hàng', 'slug' => 'goc-cua-hang', 'status' => 'active']);
            foreach ([
                ['editorial_lunch', 'Bữa trưa tiết kiệm cùng FRESH10', 'Nhập FRESH10 khi thanh toán để giảm 10% tiền hàng, tối đa 30.000 đồng.'],
                ['editorial_morning', 'Bữa sáng mang đi', 'Chọn bánh mì và cà phê, sau đó chọn nhận tại cửa hàng để không mất phí giao.'],
                ['editorial_fefo', 'Chọn cửa hàng gần bạn', 'Mở mục Cửa hàng để tìm theo địa chỉ và xem tồn kho tại từng chi nhánh.'],
            ] as [$art, $title, $body]) {
                $post = Post::create(['post_category_id' => $category->id, 'author_id' => $admin->id,
                    'title' => $title, 'slug' => Str::slug($title), 'excerpt' => $body, 'content' => $body,
                    'status' => 'published', 'published_at' => now()->subHour()]);
                $post->imageLink()->create(['resource_id' => ImageResource::forPath('/sample/'.$art.'.svg')->id]);
            }
            $banner = Banner::create(['title' => 'Giảm 10% với FRESH10, tối đa 30.000₫', 'placement' => 'hero',
                'target_url' => '/san-pham', 'sort_order' => 0, 'status' => 'active',
                'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);
            $banner->imageLink()->create(['resource_id' => ImageResource::forPath('/sample/editorial_lunch.svg')->id]);

            foreach (['pickup', 'delivery'] as $i => $mode) {
                $cart = $checkout->openOrGetCart($customer->id, $branches[$i]->id);
                $checkout->setLineQuantity($customer->id, $cart->id, $variants[$i]->id, 1);
                $checkout->setLineQuantity($customer->id, $cart->id, $variants[4]->id, 2);
                $order = $checkout->placeOrder($customer->id, $buyer->id, ['cart_id' => $cart->id,
                    'fulfillment_type' => $mode, 'address_id' => $address->id, 'payment_method' => 'cod']);
                if ($mode === 'pickup') {
                    foreach (['confirmed', 'completed'] as $status) {
                        $orders->transitionOrderStatus($order->id, $status, null, $admin->id);
                    }
                }
            }
        });

        $this->command?->info("admin@freshmart.test $adminPassword");
        $this->command?->info("khach@freshmart.test $buyerPassword");
    }
}
