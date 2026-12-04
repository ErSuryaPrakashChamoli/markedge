<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * Fills in the Google Tag Manager container on sites that already hold settings, so it goes live with
 * the deployment. A container saved in the admin is kept. Fresh installs get it from SettingSeeder.
 */
return new class extends Migration
{
    private const string KEY = 'tracking.gtm_container_id';

    public function up(): void
    {
        if (Setting::query()->doesntExist() || filled(Setting::valueOf(self::KEY))) {
            return;
        }

        Setting::query()->updateOrCreate(['key' => self::KEY], [
            'group' => 'tracking',
            'type' => 'text',
            'value' => 'GTM-PRHV6W78',
        ]);
    }

    /**
     * Not reversed: the admin may have changed the container since, and removing it would stop tracking.
     */
    public function down(): void
    {
        //
    }
};
