<?php
/**
 * Site configuration.
 *
 * Every value can be overridden without editing this file by creating
 * includes/config.local.php that returns an array with only the keys you
 * want to change (it is merged on top of these defaults). Keep secrets such
 * as database passwords and Cloudinary keys in config.local.php or in
 * environment variables, not here.
 */
return [
    'debug' => false,

    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'crr_enterprises',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],

    // Leave null to auto-detect (works in sub-folders such as /aim/construction_website).
    // Set to e.g. 'https://www.yourcompany.com' in production.
    'base_url' => null,

    'timezone' => 'UTC',

    /*
     * Image storage.
     *  - 'local'      : optimized files are written to /uploads on this server.
     *  - 'cloudinary' : optimized files are pushed to Cloudinary (cloud storage + CDN).
     * If CLOUDINARY_URL (cloudinary://API_KEY:API_SECRET@CLOUD_NAME) is set in the
     * environment, Cloudinary is used automatically.
     */
    'storage' => [
        'driver' => getenv('CLOUDINARY_URL') ? 'cloudinary' : 'local',
        'local' => [
            'dir' => 'uploads',
        ],
        'cloudinary' => [
            'url'    => getenv('CLOUDINARY_URL') ?: '',
            'cloud_name' => '',
            'api_key'    => '',
            'api_secret' => '',
            'folder'     => 'crr-enterprises',
        ],
    ],

    'uploads' => [
        'max_mb'      => 15,     // per image, before optimization
        'max_width'   => 1920,   // large image width
        'thumb_width' => 720,    // grid thumbnail width
        'quality'     => 82,
    ],

    'company' => [
        'name'        => 'CRR Enterprises',
        'short_name'  => 'CRR',          // large word in the logo
        'brand_sub'   => 'Enterprises',  // small word under it
        'logo_tagline'=> 'Architecture · Interior · Planning · Product Design · Management',
        // Company logo (transparent PNGs made from assets/images/logo-original.jpg).
        // logo_image       = dark artwork, used on light backgrounds (sticky header, admin login)
        // logo_image_light = white artwork, used on dark backgrounds (hero header, footer, admin sidebar)
        // For the sharpest result, replace both with a high-resolution PNG or SVG of the logo.
        // Set both to null to fall back to the built-in vector monogram + company name.
        'logo_image'       => 'assets/images/logo.png',
        'logo_image_light' => 'assets/images/logo-white.png',
        'tagline'     => 'Building Excellence, Delivering Trust',
        'founded'     => 2003,           // used for "years of experience" — set your real founding year
        'description' => 'CRR Enterprises is a full-service design and build company delivering residential, commercial and civil projects with uncompromising quality, safety and transparency.',
        'phone'       => '+1 (555) 014-2290',
        'phone_href'  => '+15550142290',
        'whatsapp'    => '15550142290',  // international format, digits only
        'email'       => 'info@crr-enterprises.example',
        'address'     => '1250 Meridian Avenue, Suite 400, Austin, TX 78701',
        'map_query'   => '1250 Meridian Avenue, Austin, TX',
        'hours'       => 'Mon – Sat: 8:00 AM – 6:00 PM',
        'stats' => [
            'projects'     => 850,
            'team'         => 120,
            'satisfaction' => 98,
            'awards'       => 34,
        ],
        'founder' => [
            'name'  => 'J. Regan Jones Arnold',
            'title' => 'Founder',
            'photo' => null, // e.g. 'assets/images/team/founder.jpg' (portrait, about 600×720)
        ],
        // Leave a link empty to hide that icon.
        'socials' => [
            'instagram' => 'https://www.instagram.com/crr.enterprises/',
            'facebook'  => '',
            'linkedin'  => '',
            'youtube'   => '',
            'x'         => '',
        ],
    ],

    // Optional e-mail notification for new enquiries (uses PHP mail()).
    'mail' => [
        'notify' => false,
        'to'     => 'info@crr-enterprises.example',
        'from'   => 'no-reply@crr-enterprises.example',
    ],
];
