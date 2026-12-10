<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Settings shared by the whole application, such as the stock alert threshold of products sold by the roll.
 */
class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'rollAlertThreshold' => Setting::rollAlertThreshold(),
            'rollProductsCount' => Product::query()->soldByTheRoll()->count(),
        ]);
    }

    /**
     * Save the roll alert threshold and apply it to every product sold by the roll.
     */
    public function update(SettingsRequest $request): RedirectResponse
    {
        $threshold = $request->integer('roll_alert_threshold');

        $updatedCount = DB::transaction(function () use ($threshold): int {
            Setting::store(Setting::ROLL_ALERT_THRESHOLD, (string) $threshold);

            return Product::query()->soldByTheRoll()->update(['alert_threshold' => $threshold]);
        });

        return redirect()->route('admin.settings.edit')
            ->with('success', "Seuil d'alerte des rouleaux réglé à {$threshold} : appliqué à {$updatedCount} produit(s).");
    }
}
