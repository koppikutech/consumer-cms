<?php

if (! function_exists('thSortClass')) {
    /**
     * For highlighting of keywords only.
     *
     * @param null string $field
     *
     * @return \Illuminate\Foundation\Application|mixed
     */
    function thSortClass($field) {
        if (request('sort_by') === $field) {
            return request('sort_direction') === 'asc' ? 'sorting_asc' : 'sorting_desc';
        }
        return 'sorting';
    }
}

if (! function_exists('thSortUrl')) {
    /**
     * For highlighting of keywords only.
     *
     * @param null string $field
     *
     * @return \Illuminate\Foundation\Application|mixed
     */
    function thSortUrl($field) {
        $direction = (request('sort_by') === $field && request('sort_direction') === 'asc') ? 'desc' : 'asc';
        return request()->fullUrlWithQuery(['sort_by' => $field, 'sort_direction' => $direction]);
    }
}

if (!function_exists('custom_flash')) {
    /**
     * @param null $title
     * @param null $message
     * @return \Illuminate\Foundation\Application|mixed
     * For the flash messages.
     */
    function custom_flash($title = null, $message = null) {
        // Set variable $flash to fetch the Flash Class
        // in Flash.php
        $flash = app('App\Http\Flash');

        // If 0 parameters are passed in ($title, $message)
        // then just return the flash instance.
        if (func_num_args() == 0) {
            return $flash;
        }

        // Just return a regular flash->info message
        return $flash->info($title, $message);
    }
}

if (!function_exists('highlight_word')) {
    /**
     * For highlighting of words that matched the keywords.
     *
     * @param null $text
     * @param null $words
     *
     * @return \Illuminate\Foundation\Application|mixed
     */
    function highlight_word($text = null, $words = null) {
        return preg_replace("/\w*?" . preg_quote($text) . "\w*/i", "<b><i>$0</i></b>", $words);
    }
}

if (!function_exists('highlight_keyword')) {
    /**
     * For highlighting of keywords only.
     *
     * @param null $text
     * @param null $words
     *
     * @return \Illuminate\Foundation\Application|mixed
     */
    function highlight_keyword($text = null, $words = null) {
        $replace = '<b><i>' . $text . '</i></b>';
        $words = str_ireplace($text, $replace, $words);
        return $words;
    }
}

if (!function_exists('add_http')) {
    /**
     * @param null string $url
     *
     * @return \Illuminate\Foundation\Application|mixed
     * Add http to url
     */
    function add_http($url = null)
    {
        if ($url) {
            if (!preg_match("~^(?:f|ht)tps?://~i", $url)) {
                $url = "http://" . $url;
            }
        }
        return $url;
    }
}

//Global Functions
if (!function_exists('CleanUrl')) {
    function CleanUrl($string) {
        $string = strtolower($string);
        $string = preg_replace("/[^a-z0-9_\s-]/", "", $string);
        $string = preg_replace("/[\s-]+/", " ", $string);
        $string = preg_replace("/[\s_]/", "-", $string);
        return $string;
    }
}

if (!function_exists('getAttachment')) {
    function getAttachment($id){
        $image = \App\Models\Attachment::find($id);
        return $image;
    }
}

if (!function_exists('systemSettings')) {
    function systemSettings($code){
        return \App\Models\SystemSetting::where('code', $code)->first();
    }
}

if (!function_exists('maskPhoneNumber')) {
    function maskPhoneNumber($number){
        $mask_number =  str_repeat("*", strlen($number)-5) . substr($number, -5);
        return $mask_number;
    }
}


if (!function_exists('otpGenerator')) {
    function otpGenerator($length = 4)
    {
        $characters = '123456789';
        $otp = '';

        for ($i = 0; $i < $length; $i++) {
            $otp .= $characters[rand(0, strlen($characters) - 1)];
        }

        return $otp;
    }
}

if (!function_exists('getSubModifierGroup')) {
    function getSubModifierGroup($id){
        return \App\Models\SubModifierGroup::where('id', $id)->first();
    }
}


if (!function_exists('getProducts')) {
    function getProducts(){
        return \App\Models\ProductItem::whereNull('deleted_at')->orderBy('name','ASC')->get();
    }
}

// if (!function_exists('generateOrderRefId')) {
//     function generateOrderRefId($prefix = 'KTEST'){
        // $lastOrder = \App\Models\Order::whereNull('deleted_at')
        //     ->orderBy('id', 'DESC')
        //     ->first();
            
        // $nextId = $lastOrder ? $lastOrder->id + 1 : 1;
//         return $prefix . str_pad($nextId, 4, '0', STR_PAD_LEFT);
//     }
// }

if (!function_exists('generateOrderRefId')) {
    function generateOrderRefId($in, $to_num = false, $pad_up = false) {
        $index = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ";
        $base  = strlen($index);

        if ($to_num) {
            // Convert from alphanumeric string to a number
            $out = 0;
            $len = strlen($in);
            for ($t = 0; $t < $len; $t++) {
                $out = $out * $base + strpos($index, $in[$t]);
            }
    
            if (is_numeric($pad_up) && $pad_up > 0) {
                $out -= pow($base, $pad_up - 1);
            }
    
            return $out;
        } else {
            // Ensure input is numeric for encoding
            if (!is_numeric($in)) {
                // If input is a string, try to extract numeric part or use a hash
                if (is_string($in)) {
                    // Extract only numeric characters
                    $numericPart = preg_replace('/[^0-9]/', '', $in);
                    if (!empty($numericPart)) {
                        $in = (int)$numericPart;
                    } else {
                        // If no numeric part, use a hash of the string
                        $in = crc32($in);
                    }
                } else {
                    // For other non-numeric types, use a default value
                    $in = time();
                }
            }
            
            // Convert from number to alphanumeric string
            if (is_numeric($pad_up) && $pad_up > 0) {
                $in += pow($base, $pad_up - 1);
            }
    
            $out = "";
            while ($in > 0) {
                $out = $index[$in % $base] . $out;
                $in = floor($in / $base);
            }
    
            return $out ?: "0"; // Return "0" if input is 0
        }
    }
}

if (!function_exists('getStateName')) {
    function getStateName($stateCode)
    {
        $states = [
            'KUL' => 'Kuala Lumpur',
            'SGR' => 'Selangor',
            'JHR' => 'Johor',
            'KDH' => 'Kedah',
            'KTN' => 'Kelantan',
            'MLK' => 'Melaka',
            'NSN' => 'Negeri Sembilan',
            'PHG' => 'Pahang',
            'PLS' => 'Perlis',
            'PNG' => 'Penang',
            'PRK' => 'Perak',
            'SBH' => 'Sabah',
            'SWK' => 'Sarawak',
            'TRG' => 'Terengganu',
        ];
    
        return $states[$stateCode] ?? $stateCode;
    }
}