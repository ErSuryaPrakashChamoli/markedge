<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * Fills in the Search Console code on sites that already hold settings, so the tag goes live with the
 * deployment. A code saved in the admin is kept. Fresh installs get the code from SettingSeeder.
 */
return new class extends Migration
{
    private const string KEY = 'tracking.google_site_verification';

    public function up(): void
    {
        if (Setting::query()->doesntExist() || filled(Setting::valueOf(self::KEY))) {
            return;
        }

        Setting::query()->updateOrCreate(['key' => self::KEY], [
            'group' => 'tracking',
            'type' => 'text',
            'value' => '67fd6kkIJHtWFICG09dxps4Ra5aqfJ3ah5rD0wmq6L8',
        ]);
    }

    /**
     * Not reversed: the admin may have changed the code since, and removing it would end the verification.
     */
    public function down(): void
    {
        //
    }
};
