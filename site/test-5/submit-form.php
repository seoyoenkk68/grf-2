<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, bool $success, string $message): void
{
    http_response_code($status);
    echo json_encode(
        ['success' => $success, 'message' => $message],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, false, '잘못된 요청입니다.');
}

$formTypes = [
    'application' => '온라인 입사지원',
    'consultation' => '자산관리 상담 문의',
    'partnership' => '제휴·협업 및 F-OCEAN 문의',
];
$formType = trim((string)($_POST['formType'] ?? ''));
if (!isset($formTypes[$formType])) {
    respond(400, false, '문의 유형을 확인할 수 없습니다.');
}

$fields = [
    'name' => trim((string)($_POST['name'] ?? '')),
    'phone' => trim((string)($_POST['phone'] ?? '')),
    'email' => trim((string)($_POST['email'] ?? '')),
    'experience' => trim((string)($_POST['experience'] ?? '')),
    'organization' => trim((string)($_POST['organization'] ?? '')),
    'inquiryType' => trim((string)($_POST['inquiryType'] ?? '')),
    'message' => trim((string)($_POST['message'] ?? '')),
    'motivation' => trim((string)($_POST['motivation'] ?? '')),
];

if ($fields['name'] === '' || $fields['phone'] === '' || (string)($_POST['consent'] ?? '') !== 'on') {
    respond(422, false, '필수 항목과 개인정보 수집·이용 동의를 확인해 주세요.');
}
if ($formType === 'application' && ($fields['email'] === '' || $fields['experience'] === '' || $fields['motivation'] === '')) {
    respond(422, false, '필수 항목을 모두 입력해 주세요.');
}
if ($formType === 'consultation' && $fields['message'] === '') {
    respond(422, false, '상담 희망 내용을 입력해 주세요.');
}
if ($formType === 'partnership' && ($fields['email'] === '' || $fields['inquiryType'] === '' || $fields['message'] === '')) {
    respond(422, false, '필수 항목을 모두 입력해 주세요.');
}
if ($fields['email'] !== '' && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
    respond(422, false, '이메일 주소를 확인해 주세요.');
}

$labels = [
    'name' => '성함',
    'phone' => '연락처',
    'email' => '이메일',
    'experience' => '금융 영업 경력',
    'organization' => '회사명',
    'inquiryType' => '문의 유형',
    'message' => '문의 내용',
    'motivation' => '자기소개 및 포부',
];
$lines = ['접수 유형: ' . $formTypes[$formType]];
foreach ($labels as $key => $label) {
    if ($fields[$key] !== '') {
        $lines[] = $label . ': ' . $fields[$key];
    }
}
$lines[] = '개인정보 수집 및 이용 동의: 동의함';
$body = implode("\n\n", $lines);
$recipient = 'seoyeonkk68@gmail.com';
$subjectText = '[골든리본패밀리] ' . $formTypes[$formType];
$subject = '=?UTF-8?B?' . base64_encode($subjectText) . '?=';
$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'From: Golden Ribbon Family <no-reply@mother365.dothome.co.kr>',
];
if ($fields['email'] !== '') {
    $headers[] = 'Reply-To: ' . $fields['email'];
}

if (!mail($recipient, $subject, $body, implode("\r\n", $headers))) {
    respond(503, false, '메일 전송에 실패했습니다. 잠시 후 다시 시도하거나 이메일로 문의해 주세요.');
}

respond(200, true, '접수되었습니다. 확인 후 입력하신 연락처로 안내드리겠습니다.');
