<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Fallback business details. The live values are edited by admins at /company-profile
 * (table company_profile) and read with company(); these are used only if that row is
 * missing or the database is down (e.g. on the error pages).
 */
class Company extends BaseConfig
{
    public string $name      = 'Koisa Board Masters Limited';
    public string $shortName = 'KBM';
    public string $address   = 'Warehouse No. 3, Khim Business Park, Imara Daima, Nairobi';
    public string $phone     = '0713 307 307';
    public string $email     = 'boardmastersk@gmail.com';
    public string $website   = '';

    /** Built-in logos, used until an admin uploads one. Web: with the tagline. Documents: transparent PNG. */
    public string $defaultWebLogo = 'assets/images/logo.jpeg';
    public string $defaultDocLogo = 'assets/images/logo.png';

    /** Uploaded logos are re-encoded to PNG and stored here (under public/). */
    public string $uploadDir = 'uploads/brand';
}
