<?php
/**
 * Helper function for converting numeric currency amounts into Thai Baht text words.
 * Example: 250.00 -> สองร้อยห้าสิบบาทถ้วน
 *          101.00 -> หนึ่งร้อยเอ็ดบาทถ้วน
 *          1250.50 -> หนึ่งพันสองร้อยห้าสิบบาทห้าสิบสตางค์
 */
if (!function_exists('thai_baht_text')) {
    function thai_baht_text($amount) {
        if (!is_numeric($amount)) {
            return "ศูนย์บาทถ้วน";
        }
        
        $amount = round((float)$amount, 2);
        if ($amount == 0) {
            return "ศูนย์บาทถ้วน";
        }
        
        $is_negative = false;
        if ($amount < 0) {
            $is_negative = true;
            $amount = abs($amount);
        }
        
        $parts = explode('.', sprintf("%.2f", $amount));
        $baht = $parts[0];
        $satang = $parts[1] ?? '00';
        
        $num_words = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        $unit_words = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน'];
        
        $convert_group = function($num_str) use ($num_words, $unit_words) {
            $len = strlen($num_str);
            $res = '';
            for ($i = 0; $i < $len; $i++) {
                $digit = (int)$num_str[$i];
                $pos = $len - $i - 1;
                if ($digit !== 0) {
                    if ($pos === 1 && $digit === 1) {
                        $res .= 'สิบ';
                    } elseif ($pos === 1 && $digit === 2) {
                        $res .= 'ยี่สิบ';
                    } elseif ($pos === 0 && $digit === 1 && $len > 1) {
                        $res .= 'เอ็ด';
                    } else {
                        $res .= $num_words[$digit] . $unit_words[$pos];
                    }
                }
            }
            return $res;
        };
        
        $baht_text = '';
        if ((int)$baht === 0) {
            $baht_text = '';
        } else {
            $chunks = [];
            $temp = $baht;
            while (strlen($temp) > 0) {
                $chunk = substr($temp, -6);
                array_unshift($chunks, $chunk);
                $temp = substr($temp, 0, -6);
            }
            $num_chunks = count($chunks);
            foreach ($chunks as $idx => $chunk) {
                $chunk_text = $convert_group($chunk);
                if ($chunk_text !== '') {
                    $baht_text .= $chunk_text;
                    $level = $num_chunks - $idx - 1;
                    for ($l = 0; $l < $level; $l++) {
                        $baht_text .= 'ล้าน';
                    }
                }
            }
        }
        
        $res = $is_negative ? 'ลบ' : '';
        if ($baht_text !== '') {
            $res .= $baht_text . 'บาท';
        }
        if ((int)$satang === 0) {
            $res .= 'ถ้วน';
        } else {
            $satang_text = $convert_group($satang);
            $res .= $satang_text . 'สตางค์';
        }
        return $res;
    }
}
