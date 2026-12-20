<?php

namespace Database\Seeders;

final class PartnerOfficeCatalog
{
    /**
     * Exact supplied partner office / agent names (preserved once for both TravelAgentSeeder & OtherOfficeSeeder).
     *
     * @return array<int, string>
     */
    public static function names(): array
    {
        $raw = [
            'APEX CHANDRA TRAVELS',
            'B.R. TRAVELS',
            'BHAIYA TRAVELS',
            'CHANDRA RAJ TRAVELS',
            'CHANAKYA TRAVELS',
            'CHOUDHARY TRAVELS',
            'DAUKIYA TRAVELS',
            'EAGLE TRAVELS',
            'GAJRAJ BUS SERVICE',
            'GAJRAJ TRAVELS',
            'GODARA TRAVELS',
            'HANS TRAVLS',
            'JAGDAMBA TRAVLS',
            'JAI BAJRANG TRAVELS',
            'JAI SHANKAR TRAVELS',
            'JAIN TRAVELS',
            'JAKHAR TRAVELS',
            'KALPANA TRAVELS',
            'LAXMI TRAVELS',
            'LAXMI WESTERN TRAVELS',
            'L.D. RAMAWAT TOUR & TRAVELS',
            'M.R. TRAVELS',
            'MAHADEV TRAVELS',
            'MAHADEV TRAVELS -2',
            'OM TRAVELS',
            'POOJA TRAVELS',
            'RAJAN TRAVELS',
            'RAJESWAR TRAVELS',
            'RATHORE TRAVELS',
            'SALASAR TRAVELS',
            'SALASAR VAISHNAV TRAVELS',
            'SARASWAT TRAVELS',
            'SHRI CHAR BHUJA TRAVELS',
            'SHRI DEVNARAYAN TRAVELS',
            'SHRI VISHWAKARMA TRAVELS',
            'SHRINATH TRAVELS',
            'TIGER TRAVELS',
            'V.K. JAIN TRAVELS',
            'ROPIN TRAVELS',
            'Shree Shanker travels',
            'New Ramdev travels',
            'Maharishi Gautam  travels',
            'S.R.Travels',
            'Pooja travels Jaipur',
            'shiv Shanker travels Jaipur',
            'Veena travels',
            'Ropia Mahaveer travel',
            'Jeetu bhai Laxmi',
        ];

        $unique = [];
        $seen = [];

        foreach ($raw as $entry) {
            $cleaned = preg_replace('/\s+/u', ' ', trim($entry)) ?? trim($entry);
            $key = mb_strtolower($cleaned);
            if ($cleaned === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $cleaned;
        }

        return $unique;
    }
}
