<?php
declare(strict_types=1);

// แสดงข้อความในหน้าเว็บอย่างปลอดภัย ป้องกันการฝังแท็ก HTML
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// อ่านข้อความจาก $_GET / $_POST (ค่าที่ส่งมาเป็น array จะกลายเป็นข้อความว่าง)
function text($value): string
{
    return trim((string) filter_var($value ?? ''));
}

function money(float $amount): string
{
    return number_format($amount, 2);
}

// 2026-12-27 20:58:40 -> 27 ธ.ค. 2569 20:58 น.
function thaiDate(string $datetime): string
{
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $parts = explode(' ', $datetime);
    $date = explode('-', $parts[0]);
    $result = (int) $date[2] . ' ' . $months[(int) $date[1]] . ' ' . ((int) $date[0] + 543);

    if (isset($parts[1])) {
        $result .= ' ' . substr($parts[1], 0, 5) . ' น.';
    }
    return $result;
}

// อ่านวันที่จาก URL เช่น ?day=2026-12-27 ถ้าไม่มีหรือรูปแบบผิดให้ใช้ $default
function dayFromUrl(string $key, string $default): string
{
    $day = text($_GET[$key] ?? '');
    $parts = explode('-', $day);
    $isNumber = filter_var(str_replace('-', '', $day), FILTER_VALIDATE_INT) !== false;

    if (strlen($day) !== 10 || count($parts) !== 3 || !$isNumber) {
        return $default;
    }
    if ($parts[1] < 1 || $parts[1] > 12 || $parts[2] < 1 || $parts[2] > 31) {
        return $default;
    }
    return $day;
}

function paymentLabel(string $payment): string
{
    switch ($payment) {
        case 'cash':
            return 'เงินสด';
        case 'transfer':
            return 'โอนเงิน';
        default:
            return '-';
    }
}

// ไปหน้าอื่นพร้อมข้อความแจ้งผล ($type: success หรือ error)
function redirect(string $url, string $message = '', string $type = 'success'): void
{
    if ($message !== '') {
        $_SESSION['message'] = ['text' => $message, 'type' => $type];
    }
    header('Location: ' . $url);
    exit;
}
