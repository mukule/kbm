<?php

use App\Libraries\CompanyProfile;
use App\Models\CompanyProfileModel;

if (! function_exists('company')) {
    /**
     * The business name, logo and contacts as set in the admin (Settings → Company Profile).
     * Read once per request; falls back to Config\Company if the database can't be read.
     */
    function company(bool $refresh = false): CompanyProfile
    {
        static $profile = null;

        if ($profile === null || $refresh) {
            $row = [];
            try {
                $row = (new CompanyProfileModel())->orderBy('id')->first() ?? [];
            } catch (\Throwable $e) {
                log_message('error', 'Company profile not readable: ' . $e->getMessage());
            }
            $profile = new CompanyProfile($row, config('Company'));
        }

        return $profile;
    }
}
