<?php

namespace App\Support;

/**
 * Country names by ISO code, in English and Arabic (list in country-names.php).
 */
class Countries
{
    /** International dial code => country code (+1 is taken as the US, +7 as Russia except +76/+77 Kazakhstan) */
    private const DIAL_CODES = [
        '966' => 'SA', '971' => 'AE', '20' => 'EG', '965' => 'KW', '974' => 'QA', '973' => 'BH', '968' => 'OM', '962' => 'JO',
        '961' => 'LB', '964' => 'IQ', '967' => 'YE', '218' => 'LY', '216' => 'TN', '212' => 'MA', '213' => 'DZ', '249' => 'SD',
        '963' => 'SY', '252' => 'SO', '253' => 'DJ', '222' => 'MR', '970' => 'PS', '1' => 'US', '44' => 'GB', '61' => 'AU',
        '49' => 'DE', '33' => 'FR', '39' => 'IT', '34' => 'ES', '31' => 'NL', '32' => 'BE', '41' => 'CH', '43' => 'AT',
        '46' => 'SE', '47' => 'NO', '45' => 'DK', '358' => 'FI', '48' => 'PL', '420' => 'CZ', '353' => 'IE', '351' => 'PT',
        '30' => 'GR', '972' => 'IL', '90' => 'TR', '98' => 'IR', '92' => 'PK', '93' => 'AF', '91' => 'IN', '880' => 'BD',
        '94' => 'LK', '977' => 'NP', '975' => 'BT', '960' => 'MV', '60' => 'MY', '65' => 'SG', '62' => 'ID', '66' => 'TH',
        '84' => 'VN', '63' => 'PH', '95' => 'MM', '855' => 'KH', '856' => 'LA', '673' => 'BN', '86' => 'CN', '81' => 'JP',
        '82' => 'KR', '886' => 'TW', '852' => 'HK', '853' => 'MO', '976' => 'MN', '76' => 'KZ', '77' => 'KZ', '998' => 'UZ',
        '993' => 'TM', '992' => 'TJ', '996' => 'KG', '7' => 'RU', '380' => 'UA', '375' => 'BY', '373' => 'MD', '40' => 'RO',
        '359' => 'BG', '385' => 'HR', '386' => 'SI', '421' => 'SK', '36' => 'HU', '381' => 'RS', '387' => 'BA', '382' => 'ME',
        '389' => 'MK', '355' => 'AL', '383' => 'XK', '55' => 'BR', '52' => 'MX', '54' => 'AR', '56' => 'CL', '57' => 'CO',
        '51' => 'PE', '58' => 'VE', '593' => 'EC', '591' => 'BO', '595' => 'PY', '598' => 'UY', '592' => 'GY', '597' => 'SR',
        '594' => 'GF', '500' => 'FK', '27' => 'ZA', '234' => 'NG', '254' => 'KE', '251' => 'ET', '233' => 'GH', '255' => 'TZ',
        '256' => 'UG', '244' => 'AO', '258' => 'MZ', '260' => 'ZM', '263' => 'ZW', '265' => 'MW', '267' => 'BW', '264' => 'NA',
        '221' => 'SN', '225' => 'CI', '237' => 'CM', '241' => 'GA', '242' => 'CG', '243' => 'CD', '250' => 'RW', '257' => 'BI',
        '261' => 'MG', '230' => 'MU', '248' => 'SC', '269' => 'KM', '64' => 'NZ', '679' => 'FJ', '675' => 'PG', '677' => 'SB',
        '678' => 'VU', '687' => 'NC', '689' => 'PF', '685' => 'WS', '676' => 'TO', '686' => 'KI', '688' => 'TV', '674' => 'NR',
        '680' => 'PW', '691' => 'FM', '692' => 'MH',
    ];

    private static ?array $all = null;

    /** code => name for 'en' or 'ar' */
    public static function names(string $lang = 'en'): array
    {
        self::$all ??= require __DIR__ . '/country-names.php';

        return self::$all[$lang] ?? self::$all['en'];
    }

    /** code => name in the site's current language */
    public static function forCurrentLanguage(): array
    {
        $lang = \App\Helpers\TranslationHelper::getCurrentLanguage();

        return self::names(($lang && $lang->code === 'ar') ? 'ar' : 'en');
    }

    /** Full name for a stored code; anything that is not a known code comes back as it is */
    public static function name(?string $code, ?string $lang = null): ?string
    {
        if ($code === null || trim($code) === '') {
            return null;
        }
        $names = $lang ? self::names($lang) : self::forCurrentLanguage();

        return $names[strtoupper(trim($code))] ?? $code;
    }

    /**
     * Country code for a phone number in international form (+20..., 0020...),
     * or for an Egyptian mobile written locally (01xxxxxxxxx). Null when it can't be told.
     */
    public static function fromPhone(?string $phone): ?string
    {
        $p = preg_replace('/[\s\-().]/', '', (string) $phone);
        if (preg_match('/^01[0125]\d{8}$/', $p)) {
            return 'EG';
        }
        if (str_starts_with($p, '00')) {
            $p = '+' . substr($p, 2);
        }
        if (!preg_match('/^\+(\d{7,15})$/', $p, $m)) {
            return null;
        }
        for ($len = 3; $len >= 1; $len--) {
            $code = self::DIAL_CODES[substr($m[1], 0, $len)] ?? null;
            if ($code) {
                return $code;
            }
        }

        return null;
    }

    /** True for a code that is in the list */
    public static function isKnown(?string $code): bool
    {
        return $code !== null && isset(self::names('en')[strtoupper(trim($code))]);
    }
}
