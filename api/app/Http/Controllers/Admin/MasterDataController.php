<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Admin\StoreBrandRequest;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\StoreMembershipTierRequest;
use App\Http\Requests\Admin\StoreUnitRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\MembershipTier;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class MasterDataController extends ApiController
{
    public function updateBrand(StoreBrandRequest $request, int $id): JsonResponse
    {
        $brand = Brand::findOrFail($id);
        $brand->update($request->validated());

        return $this->ok($brand->refresh());
    }

    public function updateMembershipTier(StoreMembershipTierRequest $request, int $id): JsonResponse
    {
        $tier = MembershipTier::findOrFail($id);
        $tier->update($request->validated());

        return $this->ok($tier->refresh());
    }

    public function updateCategory(StoreCategoryRequest $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $category = Category::lockForUpdate()->findOrFail($id);
            $parent = $request->validated('parent_id');
            $seen = [$id => true];
            while ($parent !== null) {
                abort_if(isset($seen[$parent]), 422, 'Không thể tạo vòng lặp ngành hàng.');
                $seen[$parent] = true;
                $parent = Category::lockForUpdate()->findOrFail($parent)->parent_id;
            }
            $category->update($request->validated());

            return $this->ok($category->refresh());
        }, 3);
    }

    public function updateUnit(StoreUnitRequest $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $unit = Unit::lockForUpdate()->findOrFail($id);
            $unit->fill($request->validated());
            abort_if($unit->isDirty('allows_fraction') && $unit->variants()->exists(), 422, 'Không thể đổi cách tính số lẻ khi đơn vị đã có SKU.');
            $unit->save();

            return $this->ok($unit->refresh());
        });
    }

    public function destroy(Request $request, int $id): Response
    {
        return DB::transaction(function () use ($request, $id) {
            [$model, $links] = match ($request->route()->getName()) {
                'admin.brands.destroy' => [Brand::class, ['products' => 'brand_id']],
                'admin.categories.destroy' => [Category::class, ['categories' => 'parent_id', 'product_categories' => 'category_id', 'promotion_categories' => 'category_id']],
                'admin.units.destroy' => [Unit::class, ['product_variants' => 'unit_id']],
                'admin.membership_tiers.destroy' => [MembershipTier::class, ['customer_memberships' => 'membership_tier_id', 'promotion_membership_tiers' => 'membership_tier_id']],
            };
            $record = $model::lockForUpdate()->findOrFail($id);
            foreach ($links as $table => $column) {
                abort_if(DB::table($table)->where($column, $id)->exists(), 422, 'Bản ghi đang được sử dụng. Hãy gỡ liên kết trước khi xóa.');
            }
            if ($record instanceof MembershipTier) {
                abort_if(DB::table('membership_history')->where('from_tier_id', $id)->orWhere('to_tier_id', $id)->exists(), 422, 'Hạng này đã có lịch sử thành viên.');
            }
            $record->delete();

            return $this->noContent();
        });
    }
}
