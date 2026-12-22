<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// AJAX 取得學生資料端點
// ------------------------------------------------------------------------- //

use Xmf\Request;

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';

// 關閉 XOOPS 除錯輸出，確保回傳純 JSON
if (isset($xoopsLogger) && is_object($xoopsLogger)) {
    $xoopsLogger->activated = false;
}
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// 必須登入才能查詢學生資料
if (!isset($xoopsUser) || !is_object($xoopsUser)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => '需要登入才能查詢資料'], JSON_UNESCAPED_UNICODE);
    exit;
}

$class_id     = trim(Request::getString('class_id'));
$class_sit_id = Request::getInt('class_sit_id', 0);
$tid          = trim(Request::getString('tid'));
$fi           = trim(Request::getString('fi'));

// 參數基本驗證
if ('' === $class_id || $class_sit_id <= 0 || !preg_match('/^sitid_\d+$/', $tid)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => '查詢參數不正確'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 權限控管：非管理員僅可查詢自己負責的班級
if (!$isAdmin) {
    $my_class_id = get_my_class_id();
    if ('' === $my_class_id || $my_class_id !== $class_id) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => '無權限查詢此班級資料'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$student_data = get_student_data_array($class_id, $class_sit_id, $tid, $fi);
if (!$student_data) {
    echo json_encode(['ok' => false, 'message' => '查無此座號學生資料'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'ok'        => true,
    'name'      => $student_data['name'],
    'html'      => $student_data['html'],
    'hide_data' => $student_data['hide_data'],
], JSON_UNESCAPED_UNICODE);
exit;
