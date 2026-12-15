<?php
namespace App\Http\Controllers;
use App\Models\DeliverySetting;
use Illuminate\Http\Request;

class DeliverySettingController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DISPLAY DELIVERY SETTINGS
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        // Retrieve all settings from the database.
        $settings = DeliverySetting::pluck(
            'setting_value',
            'setting_key'
        );

        // HOLIDAY SETTINGS
        $holidays = $settings['holidays'] ?? '';

        // LIQUIDATED DAMAGES SETTINGS
        $ldBasis = $settings['ld_basis'] ?? 'daily';

        $ldRate = $settings['ld_rate'] ?? '0.1';

        $ldCap = $settings['ld_cap'] ?? '10';

        return view('settings.index', compact(
            'holidays',
            'ldBasis',
            'ldRate',
            'ldCap'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE DELIVERY SETTINGS
    |--------------------------------------------------------------------------
    */

    public function update(Request $request)
    {
        // VALIDATION
        $validated = $request->validate([

            'holidays' => 'nullable|string',
            'ld_basis' => 'required|in:daily,flat',
            'ld_rate' => 'required|numeric|min:0|max:100',
            'ld_cap' => 'required|numeric|min:0|max:100',
        ]);

        // SAVE ALL SETTINGS IN ONE DATABASE TRANSACTION
        DeliverySetting::query()->getConnection()->transaction(
            function () use ($validated) {

                // SAVE HOLIDAYS
                DeliverySetting::updateOrCreate(
                    ['setting_key' => 'holidays'],
                    [
                        'setting_value' => $validated['holidays'] ?? ''
                    ]
                );

                // SAVE LD COMPUTATION BASIS
                DeliverySetting::updateOrCreate(
                    ['setting_key' => 'ld_basis'],
                    [
                        'setting_value' => $validated['ld_basis']
                    ]
                );

                // SAVE LD RATE
                DeliverySetting::updateOrCreate(
                    ['setting_key' => 'ld_rate'],
                    [
                        'setting_value' => $validated['ld_rate']
                    ]
                );

                // SAVE LD MAXIMUM CAP
                DeliverySetting::updateOrCreate(
                    ['setting_key' => 'ld_cap'],
                    [
                        'setting_value' => $validated['ld_cap']
                    ]
                );

            }
        );

        return redirect()
            ->route('settings.index')
            ->with(
                'success',
                'Delivery and Liquidated Damages settings successfully updated!'
            );
    }
}
