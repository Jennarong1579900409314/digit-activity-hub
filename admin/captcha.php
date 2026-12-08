<?php
require_once __DIR__ . '/../config/security.php';

// Simplify CAPTCHA to basic single-digit addition (e.g. 5 + 4 = ?)
$num1 = mt_rand(1, 9);
$num2 = mt_rand(1, 9);
$randomString = "{$num1}+{$num2}=?";
$sum = $num1 + $num2;

// Set the session variable used by login.php
$_SESSION['captcha_answer'] = (string)$sum;
// Keep sum just in case any old code relies on it
$_SESSION['captcha_sum'] = (string)$sum;

// Image dimensions
$width = 180;
$height = 50;
$image = imagecreatetruecolor($width, $height);

// Luxury Dark Navy & Gold Theme Colors
$bg = imagecolorallocate($image, 11, 19, 41);           // #0b1329 Deep Navy
$goldText = imagecolorallocate($image, 251, 191, 36);   // #fbbf24 Warm Gold
$whiteText = imagecolorallocate($image, 255, 255, 255); // #ffffff Brilliant White
$noiseGold = imagecolorallocate($image, 217, 119, 6);   // #d97706 Amber Line
$noiseBlue = imagecolorallocate($image, 30, 58, 138);   // #1e3a8a Navy Line

imagefilledrectangle($image, 0, 0, $width, $height, $bg);

// Add decorative security noise arcs
for ($i = 0; $i < 40; $i++) {
    $lineColor = ($i % 2 === 0) ? $noiseGold : $noiseBlue;
    imagearc($image, mt_rand(-30, $width + 30), mt_rand(-30, $height + 30), mt_rand(40, 250), mt_rand(40, 250), mt_rand(0, 360), mt_rand(0, 360), $lineColor);
}

// Add security speckle dots
for ($i = 0; $i < 150; $i++) {
    $dotColor = ($i % 2 === 0) ? $noiseGold : $noiseBlue;
    imagesetpixel($image, mt_rand(0, $width), mt_rand(0, $height), $dotColor);
}

// Detect TTF font for Windows or Linux server
$font = null;
$possibleFonts = [
    'C:\Windows\Fonts\arial.ttf',
    'C:\Windows\Fonts\tahoma.ttf',
    '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
    '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
    '/usr/share/fonts/truetype/freefont/FreeSans.ttf',
    '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf'
];
foreach ($possibleFonts as $pf) {
    if (file_exists($pf)) {
        $font = $pf;
        break;
    }
}

// Add text with dynamic even X-spacing
$length = strlen($randomString);
$x = 20;
$step = floor(($width - 40) / $length);

for ($i = 0; $i < $length; $i++) {
    $y = mt_rand(32, 42);
    $angle = mt_rand(-12, 12);
    $fontSize = mt_rand(18, 22);
    
    // Alternate gold and white colors
    $charColor = ($i % 2 === 0 || $randomString[$i] === '=' || $randomString[$i] === '?') ? $goldText : $whiteText;
    
    if ($font) {
        imagettftext($image, $fontSize, $angle, $x, $y, $charColor, $font, $randomString[$i]);
    } else {
        imagestring($image, 5, $x, 16, $randomString[$i], $charColor);
    }
    $x += $step;
}

header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
imagepng($image);
imagedestroy($image);
?>
