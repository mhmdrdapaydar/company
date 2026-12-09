<?php
declare(strict_types=1);
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/Jalali.php';
require __DIR__ . '/../includes/PersianVoiceParser.php';
require __DIR__ . '/../includes/AiService.php';
date_default_timezone_set(APP_TIMEZONE);
function checkTitle(bool $ok, string $message): void { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$compact = new ReflectionMethod(PersianVoiceParser::class, 'compactTitle');
checkTitle($compact->invoke(null, 'تهیه گزارش فروش ماهانه، شامل مقایسه فروش شعب و روند رشد') === 'تهیه گزارش فروش ماهانه', 'remove explicit explanatory clause');
checkTitle($compact->invoke(null, 'بررسی قرارداد با مشتری ویژه') === 'بررسی قرارداد با مشتری ویژه', 'preserve essential details');
checkTitle($compact->invoke(null, 'جلسه') === 'جلسه', 'preserve short title');
checkTitle($compact->invoke(null, 'گزارش مالی، توضیحات: مقایسه فروش') === 'گزارش مالی', 'explanatory detail marker');
$prompt = (new ReflectionMethod(AiService::class, 'buildSystemPrompt'))->invoke(null, [], [], 1);
checkTitle(str_contains($prompt, 'ترجیحاً ۳ تا ۷ کلمه') && str_contains($prompt, 'جزئیات، علت و توضیحات را در description'), 'cloud prompt summarizes and retains details');
$original = 'تهیه گزارش فروش ماهانه، شامل مقایسه فروش شعب و روند رشد';
$task = PersianVoiceParser::parseMultiple($original, [], [], 1)[0] ?? [];
checkTitle(($task['title'] ?? '') === 'تهیه گزارش فروش ماهانه', 'offline preview title');
checkTitle(str_contains($task['description'] ?? '', 'مقایسه فروش شعب'), 'offline description retains detail');
echo "Voice title summary and retained details: OK\n";
