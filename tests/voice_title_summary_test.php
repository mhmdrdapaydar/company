<?php
declare(strict_types=1);
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/Jalali.php';
require __DIR__ . '/../includes/PersianVoiceParser.php';
require __DIR__ . '/../includes/AiService.php';
date_default_timezone_set(APP_TIMEZONE);
function checkTitle(bool $ok, string $message): void { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$users=[['id'=>1,'full_name'=>'علی رضایی'],['id'=>2,'full_name'=>'محمد حسینی']];
foreach ([[], $users] as $known) {
    $task = PersianVoiceParser::parseMultiple('ساعت ۴ تماس با آقای حسینی', $known, [], 1)[0] ?? [];
    checkTitle(($task['title'] ?? '') === 'تماس با حسینی', 'contact preserved: '.($task['title']??''));
    checkTitle(($task['due_time'] ?? null) === '16:00', 'time parsed from original');
    checkTitle(($task['assigned_to'] ?? null) === 1, 'contact not automatically assignee');
    checkTitle(str_contains($task['description'] ?? '', 'ساعت'), 'original description retained');
}
$task=PersianVoiceParser::parseMultiple('تهیه گزارش فروش ماهانه، شامل مقایسه فروش شعب و روند رشد', [], [], 1)[0] ?? [];
checkTitle(str_contains($task['description']??'', 'مقایسه فروش شعب') && count($task['subtasks'] ?? []) === 2, 'details retained in description and subtasks');
$extract = new ReflectionMethod(PersianVoiceParser::class, 'extractCleanTitle');
$phrase='گزارش مالی، یعنی مقایسه فروش شعب';
checkTitle(str_contains($extract->invoke(null, $phrase, $phrase, []), 'مقایسه فروش شعب'), 'do not cut explanatory title mechanically');
$task=PersianVoiceParser::parseMultiple('ساعت ۴ تماس با آقای حسینی برای علی رضایی', $users, [], 1)[0] ?? [];
checkTitle(($task['title']??'')==='تماس با حسینی', 'preserve contact while removing assignee: '.($task['title']??''));
$task=PersianVoiceParser::parseMultiple('فردا ساعت ۴ عصر تماس با آقای حسینی', $users, [], 1)[0] ?? [];
checkTitle(($task['due_date']??'')===date('Y-m-d', strtotime('+1 day')) && ($task['due_time']??'')==='16:00' && ($task['title']??'')==='تماس با حسینی', 'date and time from original, tidy contact');
$task=PersianVoiceParser::parseMultiple('فردا جلسه برای محمد حسینی', $users, [], 1)[0] ?? [];
checkTitle(($task['assigned_to']??null)===2, 'explicit assignee remains assigned');
$prompt = (new ReflectionMethod(AiService::class, 'buildSystemPrompt'))->invoke(null, [], [], 1);
checkTitle(str_contains($prompt, 'تماس با حسینی') && str_contains($prompt, 'متن کامل برای تشخیص زمان'), 'cloud prompt retains contact and full time input');
echo "Voice title preserves contact and meaning, original time and assignment: OK\n";
