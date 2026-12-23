<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\Branch;
use App\Models\BranchSetting;
use App\Models\CustomerAddress;
use Illuminate\Validation\ValidationException;

final class BranchCheckout
{
    public function check(Branch $branch, ?CustomerAddress $address): void
    {
        $policy = BranchSetting::where('branch_id', $branch->id)->where('key', 'checkout.policy')->first()?->value_json ?? [];
        if (($policy['paused'] ?? false) || ! $this->open($branch)) {
            throw ValidationException::withMessages(['branch_id' => ['Chi nhánh đang ngừng nhận đơn.']]);
        }
        if (! $address) {
            return;
        }
        $areas = array_map(fn ($area) => mb_strtolower(trim($area)), $policy['areas'] ?? []);
        if ($areas && ! in_array(mb_strtolower(trim((string) $address->administrative_area)), $areas, true)) {
            throw ValidationException::withMessages(['address_id' => ['Địa chỉ nằm ngoài vùng giao hàng.']]);
        }
        if (! empty($policy['radius_km'])) {
            if (in_array(null, [$branch->latitude, $branch->longitude, $address->latitude, $address->longitude], true)) {
                throw ValidationException::withMessages(['address_id' => ['Cần tọa độ chi nhánh và địa chỉ nhận hàng để kiểm tra bán kính.']]);
            }
            $h = sin(deg2rad($address->latitude - $branch->latitude) / 2) ** 2 + cos(deg2rad($branch->latitude)) * cos(deg2rad($address->latitude)) * sin(deg2rad($address->longitude - $branch->longitude) / 2) ** 2;
            if (12742 * asin(sqrt(min(1, $h))) > $policy['radius_km']) {
                throw ValidationException::withMessages(['address_id' => ['Địa chỉ vượt bán kính giao hàng.']]);
            }
        }
    }

    private function open(Branch $branch): bool
    {
        $now = now($branch->timezone ?: 'Asia/Ho_Chi_Minh');
        $time = $now->format('H:i:s');
        $hours = $branch->businessHours;
        $overrides = $branch->dateOverrides()->whereDate('date', '>=', $now->copy()->subDay())->whereDate('date', '<=', $now)->get()->keyBy(fn ($day) => $day->date->toDateString());
        foreach ([0, 1] as $offset) {
            $day = $now->copy()->subDays($offset);
            $special = $overrides->get($day->toDateString());
            if ($special?->is_closed) {
                return false;
            }
            if (! $offset && ! $special && $hours->isEmpty()) {
                return true;
            }
            $windows = $special ? $special->opening_windows_json : $hours->where('weekday', $day->isoWeekday());
            if ($special && ! $windows) {
                return ! $offset;
            }
            foreach ($windows as $window) {
                $next = $window['closes_next_day'] ?? false;
                if ($offset ? $next && $time < $window['closes_at'] : $time >= $window['opens_at'] && ($next || $time < $window['closes_at'])) {
                    return true;
                }
            }
            if ($special) {
                return false;
            }
        }

        return false;
    }
}
