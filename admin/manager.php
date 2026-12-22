<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

use Xmf\Request;
use XoopsModules\Tadtools\Utility;

/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'esss_adm_manager_tpl.html';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------初始化變數--------------*/
$message = '';
$data    = [];

/*-----------執行動作判斷區----------*/
if ('POST' === ($_SERVER['REQUEST_METHOD'] ?? '') && '' !== Request::getString('do_key', '', 'POST')) {
    Utility::xoops_security_check();
    $message = import_data();
}

/**
 * 匯入班級填報人 XLSX 檔
 *
 * @return string
 */
function import_data(): string
{
    if (empty($_FILES['userdata']) || !isset($_FILES['userdata']['error'])) {
        return '請選擇要上傳的 XLSX 檔案。';
    }

    if (UPLOAD_ERR_OK !== (int) $_FILES['userdata']['error']) {
        return '檔案上傳失敗，請重新嘗試。';
    }

    $tmp_name  = (string) ($_FILES['userdata']['tmp_name'] ?? '');
    $orig_name = (string) ($_FILES['userdata']['name'] ?? '');

    if ('' === $tmp_name || !is_uploaded_file($tmp_name)) {
        return '無效的上傳檔案。';
    }

    // 嚴格檢查副檔名，禁止任意檔案寫入 uploads 目錄
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    if ('xlsx' !== $ext) {
        return '僅接受 .xlsx 格式的 Excel 檔案。';
    }

    // 複製至安全隨機暫存檔，並於匯入完成後確保刪除
    $safe_tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'esss_mgr_' . bin2hex(random_bytes(8)) . '.xlsx';
    if (!move_uploaded_file($tmp_name, $safe_tmp)) {
        return '無法處理上傳檔案。';
    }

    try {
        return import_excel($safe_tmp);
    } catch (\Throwable $e) {
        return '匯入過程發生錯誤：' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    } finally {
        if (file_exists($safe_tmp)) {
            @unlink($safe_tmp);
        }
    }
}

/**
 * 解析 XLSX 並同步至 sign_manager 資料表
 *
 * @param string $file_up
 * @return string
 */
function import_excel(string $file_up): string
{
    global $xoopsDB;

    require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel.php';
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php';

    $reader     = \PHPExcel_IOFactory::createReader('Excel2007');
    $PHPExcel   = $reader->load($file_up);
    $sheet      = $PHPExcel->getSheet(0);
    $highestRow = (int) $sheet->getHighestRow();

    // 先解析所有資料列，確認可正常讀取後再清空重建
    $rows_to_insert = [];
    for ($row = 2; $row <= $highestRow; ++$row) {
        $class_id   = trim((string) $sheet->getCellByColumnAndRow(0, $row)->getCalculatedValue());
        $user_email = trim((string) $sheet->getCellByColumnAndRow(1, $row)->getCalculatedValue());
        $user_name  = trim((string) $sheet->getCellByColumnAndRow(2, $row)->getCalculatedValue());

        if ('' !== $class_id && '' !== $user_email) {
            $rows_to_insert[] = [$class_id, $user_email, $user_name];
        }
    }

    // 清空資料表
    $sql = 'TRUNCATE TABLE `' . $xoopsDB->prefix('sign_manager') . '`';
    $xoopsDB->queryF($sql) or redirect_header($_SERVER['PHP_SELF'], 3, $xoopsDB->error());

    $update_ok_num = 0;
    $insert_sql    = 'INSERT INTO `' . $xoopsDB->prefix('sign_manager') . '` (`class_id`, `user_email`, `user_name`) VALUES (?, ?, ?)';
    foreach ($rows_to_insert as $item) {
        Utility::query($insert_sql, 'sss', [$item[0], $item[1], $item[2]]);
        ++$update_ok_num;
    }

    return "匯入完成，共同步 {$update_ok_num} 筆班級填報人資料。";
}

$sql    = 'SELECT `class_id`, `user_email`, `user_name` FROM `' . $xoopsDB->prefix('sign_manager') . '` ORDER BY `class_id`, `user_email`';
$result = Utility::query($sql);
if ($result) {
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[] = [
            'class_id'   => (string) ($row['class_id'] ?? ''),
            'user_email' => (string) ($row['user_email'] ?? ''),
            'user_name'  => (string) ($row['user_name'] ?? ''),
        ];
    }
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('message', $message);
$xoopsTpl->assign('XOOPS_TOKEN', $GLOBALS['xoopsSecurity']->getTokenHTML());

require_once __DIR__ . '/footer.php';
