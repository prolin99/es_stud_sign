<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-03-01
// $Id:$
// ------------------------------------------------------------------------- //

use XoopsModules\Tadtools\Utility;

/*-----------引入檔案區--------------*/
// 直接引入 cp_header.php 進行後台權限驗證，不輸出 HTML 頁首避免破壞 XLSX 二進位串流
require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
require_once dirname(__DIR__) . '/function.php';

if (isset($xoopsLogger) && is_object($xoopsLogger)) {
    $xoopsLogger->activated = false;
}

require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel.php';
require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php';

/*-----------產生 Excel--------------*/
$objPHPExcel = new \PHPExcel();
$objPHPExcel->setActiveSheetIndex(0);
$objActSheet = $objPHPExcel->getActiveSheet();
$objActSheet->setTitle('班級報名管理者');

$row = 1;
$objActSheet
    ->setCellValue('A' . $row, '班級代號')
    ->setCellValue('B' . $row, '填報人完整email')
    ->setCellValue('C' . $row, '填報人姓名');

$sql    = 'SELECT `class_id`, `user_email`, `user_name` FROM `' . $xoopsDB->prefix('sign_manager') . '` ORDER BY `class_id`, `user_email`';
$result = Utility::query($sql);
if ($result) {
    while ($stud = $xoopsDB->fetchArray($result)) {
        ++$row;
        $objActSheet->setCellValueExplicit('A' . $row, es_stud_sign_safe_excel_cell($stud['class_id'] ?? ''), \PHPExcel_Cell_DataType::TYPE_STRING);
        $objActSheet->setCellValueExplicit('B' . $row, es_stud_sign_safe_excel_cell($stud['user_email'] ?? ''), \PHPExcel_Cell_DataType::TYPE_STRING);
        $objActSheet->setCellValueExplicit('C' . $row, es_stud_sign_safe_excel_cell($stud['user_name'] ?? ''), \PHPExcel_Cell_DataType::TYPE_STRING);
    }
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="manager' . date('mdHi') . '.xlsx"');
header('Cache-Control: max-age=0');

$objWriter = \PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');
exit;
