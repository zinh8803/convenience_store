<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Http\Middleware\StaffAccess;
use App\Models\Branch;
use App\Models\BranchUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class BranchStaffSeeder extends Seeder
{
    private const LABELS = [
        'deliveries.assign' => 'Phân công giao hàng', 'cod_settlements.store' => 'Đối soát COD',
        'orders.index' => 'Danh sách đơn', 'orders.show' => 'Chi tiết đơn', 'orders.status' => 'Cập nhật đơn',
        'sales.report' => 'Doanh thu', 'payments.index' => 'Xem thanh toán', 'payments.record' => 'Ghi nhận thanh toán',
        'partners.reconcile' => 'Đối soát lô', 'payments.events' => 'Đối soát giao dịch', 'refunds.store' => 'Hoàn tiền',
        'inventory.alerts' => 'Hạn dùng', 'inventory.balances' => 'Tồn kho',
        'inventory.stock_counts.index' => 'Xem kiểm kê', 'inventory.stock_counts.store' => 'Lập kiểm kê', 'inventory.stock_counts.approve' => 'Duyệt kiểm kê',
        'inventory.documents.index' => 'Xem chứng từ', 'inventory.documents.store' => 'Lập chứng từ', 'inventory.documents.post' => 'Ghi sổ kho',
        'inventory.transfers.index' => 'Xem điều chuyển', 'inventory.transfers.store' => 'Lập điều chuyển',
        'inventory.transfers.dispatch' => 'Xuất điều chuyển', 'inventory.transfers.receive' => 'Nhận điều chuyển', 'inventory.transfers.cancel' => 'Hủy điều chuyển', 'inventory.transfers.resolve' => 'Xử lý thiếu hàng điều chuyển',
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Chỉ dùng tài khoản mẫu ở local hoặc testing.');
        }
        $file = storage_path('app/branch-qa.md');
        $createdFile = false;
        try {
            DB::transaction(function () use ($file, &$createdFile) {
                $rows = $this->provision();
                if (! $rows || app()->environment('testing')) {
                    return;
                }
                $content = "# Tài khoản kiểm thử FreshMart trên máy này\n\n[Đăng nhập](http://127.0.0.1:5173/tai-khoan) rồi mở [Admin](http://127.0.0.1:5173/admin). Đăng xuất trước khi đổi tài khoản. Chỉ dùng với dữ liệu mẫu local. Không chia sẻ tệp này.\n\n";
                $content .= "| Chi nhánh | Vai trò | Email | Mật khẩu |\n|---|---|---|---|\n";
                foreach ($rows as [$branch,$role,$email,$password]) {
                    $content .= "| $branch | $role | ".$email.' | '.chr(96).$password.chr(96)." |\n";
                }
                if (file_exists($file)) {
                    throw new RuntimeException('Đã có danh sách mật khẩu. Không ghi đè.');
                }
                $stream = fopen($file, 'xb');
                if (! $stream) {
                    throw new RuntimeException('Không thể lưu danh sách local.');
                }
                $createdFile = true;
                try {
                    if (fwrite($stream, $content) !== strlen($content)) {
                        throw new RuntimeException('Không ghi đủ dữ liệu.');
                    }
                } finally {
                    fclose($stream);
                }
            });
        } catch (\Throwable $e) {
            if ($createdFile) {
                unlink($file);
            }
            throw $e;
        }
        if ($createdFile) {
            $this->command?->info('Danh sách đăng nhập lưu tại storage/app/branch-qa.md');
        }
    }

    private function provision(): array
    {
        $branches = Branch::whereIn('code', ['FM01', 'FM02', 'FM03'])->orderBy('code')->get()->keyBy('code');
        if ($branches->count() !== 3) {
            throw new RuntimeException('Cần đủ ba chi nhánh StoreSampleSeeder.');
        }
        $orders = ['orders.index', 'orders.show'];
        $stock = ['inventory.balances', 'inventory.alerts', 'inventory.stock_counts.index', 'inventory.documents.index'];
        $cash = ['payments.index', 'payments.events'];
        $transfer = ['inventory.transfers.index', 'inventory.transfers.store', 'inventory.transfers.dispatch', 'inventory.transfers.receive', 'inventory.transfers.cancel'];
        $profiles = [
            'quanly' => ['Quản lý chi nhánh', array_diff(array_keys(self::LABELS), ['partners.reconcile'])],
            'xem' => ['Chỉ đọc', [...$orders, ...$stock, ...$cash, 'inventory.transfers.index', 'sales.report']],
            'don' => ['Xử lý đơn', [...$orders, 'orders.status']],
            'kho' => ['Nhập kho và lập kiểm kê', [...$stock, 'inventory.stock_counts.store', 'inventory.documents.store', 'inventory.documents.post']],
            'duyet' => ['Duyệt kiểm kê', [...$stock, 'inventory.stock_counts.approve']],
            'thungan' => ['Thu ngân', [...$cash, 'payments.record']],
            'hoan' => ['Hoàn tiền', [...$cash, 'refunds.store']],
            'doisoat' => ['Đối soát', [...$cash,'partners.reconcile']],
            'baocao' => ['Doanh thu', ['sales.report']],
            'shipper' => ['Giao hàng được phân công', []],
            'chuyen' => ['Điều chuyển kho', ['inventory.balances', ...$transfer]],
        ];
        foreach (self::LABELS as $key => $name) {
            $code = 'admin.'.$key;
            if (! in_array($code, StaffAccess::BRANCH_ACTIONS, true)) {
                throw new RuntimeException($code);
            }
            $permissions[$key] = Permission::firstOrCreate(['code' => $code], ['name' => $name])->id;
        }
        foreach ($profiles as $key => [$name,$codes]) {
            $code = $key === 'shipper' ? 'shipper' : 'qa_'.$key;
            $role = Role::firstOrCreate(['code' => $code], ['scope_type' => 'branch', 'name' => 'Mẫu · '.$name]);
            $ids = array_map(fn ($action) => $permissions[$action], $codes);
            // Upgrade only the exact two legacy sample profiles, preserving custom roles.
            $old = array_diff($ids, [$permissions['partners.reconcile']]);
            $existing = array_diff($old, [$permissions['deliveries.assign'], $permissions['cod_settlements.store']]);
            $prior = array_diff($existing, [$permissions['inventory.transfers.resolve']]);
            $legacy = array_diff($prior, [$permissions['inventory.transfers.dispatch'], $permissions['inventory.transfers.receive'], $permissions['inventory.transfers.cancel']]);
            $upgrade = in_array($key, ['chuyen', 'quanly','doisoat'], true) && $role->scope_type === 'branch' && $role->name === 'Mẫu · '.$name
                && in_array($role->permissions()->pluck('permissions.id')->sort()->values()->all(), [collect($old)->sort()->values()->all(),collect($existing)->sort()->values()->all(), collect($legacy)->sort()->values()->all(), collect($prior)->sort()->values()->all()], true);
            if ($role->wasRecentlyCreated || $upgrade) {
                $role->permissions()->sync($ids);
            }
            if ($role->scope_type !== 'branch' || collect($role->permissions()->pluck('permissions.id'))->sort()->values()->all() !== collect($ids)->sort()->values()->all()) {
                throw new RuntimeException("Vai trò $code đã có cấu hình khác. Giữ nguyên.");
            }
            $roles[$key] = $role;
        }
        foreach ($branches as $code => $branch) {
            foreach (array_keys($profiles) as $key) {
                if ($key !== 'chuyen') {
                    $accounts[$key.'.'.strtolower($code)] = [$code => $key];
                }
            }
        }
        $accounts['kiemnhiem'] = ['FM01' => 'quanly', 'FM02' => 'xem'];
        $accounts['chuyenkho'] = ['FM01' => 'chuyen', 'FM02' => 'chuyen'];
        $rows = [];
        foreach ($accounts as $login => $assignments) {
            $email = $login.'@freshmart.test';
            $label = implode(' / ', array_map(fn ($code) => $branches[$code]->name, array_keys($assignments)));
            $position = implode(' / ', array_map(fn ($key) => $profiles[$key][0], array_unique($assignments)));
            $user = User::where('email', $email)->first();
            if (! $user) {
                $password = Str::random(18);
                $user = User::create(['name' => 'QA '.implode('+', array_keys($assignments)).' · '.$position, 'email' => $email, 'password_hash' => $password, 'status' => 'active']);
                $rows[] = [$label, $position, $email, $password];
            } elseif ($user->globalRoles()->exists() || $user->branchUsers()->count() !== count($assignments)) {
                throw new RuntimeException("Trùng tài khoản $email. Giữ nguyên.");
            }
            foreach ($assignments as $code => $key) {
                $branch = $branches[$code];
                $employee = 'QA-'.$code.'-'.strtoupper(explode('.', $login)[0]);
                if ($user->wasRecentlyCreated) {
                    $staff = BranchUser::create(['branch_id' => $branch->id, 'user_id' => $user->id, 'employee_code' => $employee, 'status' => 'active', 'joined_at' => now()]);
                    $staff->roles()->attach($roles[$key]->id);
                } else {
                    $staff = $user->branchUsers()->where('branch_id', $branch->id)->where('employee_code', $employee)->first();
                    if (! $staff || $staff->roles()->pluck('roles.id')->all() !== [$roles[$key]->id]) {
                        throw new RuntimeException("Phân công $email đã khác. Giữ nguyên.");
                    }
                }
            }
        }

        return $rows;
    }
}
