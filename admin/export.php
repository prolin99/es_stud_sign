<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-05-01
// $Id:$
// ------------------------------------------------------------------------- //

use Xmf\Request;

/*-----------引入檔案區--------------*/
// 直接引入 cp_header.php 進行後台權限驗證，不輸出 HTML 頁首避免破壞 XLSX 二進位串流
require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
require_once dirname(__DIR__) . '/function.php';

if (isset($xoopsLogger) && is_object($xoopsLogger)) {
    $xoopsLogger->activated = false;
}

require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel.php';
require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php';

/*-----------執行動作判斷區----------*/
$mid = Request::getInt('mid', 0, 'GET');
if ($mid <= 0) {
    redirect_header('main.php', 3, '無效的報名項目編號！');
}

// 取得中文班名
$class_list_c = es_class_name_list_c('long');

// 取得報名表格式
$kind_get = get_sign_kind($mid);
if (empty($kind_get[$mid])) {
    redirect_header('main.php', 3, '找不到指定的報名項目！');
}
$kind = $kind_get[$mid];

// 取得報名學生資料
$sign_studs = get_sign_data($mid, 'all');

$objPHPExcel = new \PHPExcel();
$objPHPExcel->setActiveSheetIndex(0);
$objActSheet = $objPHPExcel->getActiveSheet();
$objActSheet->setTitle('校園報名');

$objActSheet->getDefaultRowDimension()->setRowHeight(15);

$row = 1;
// 標題行
$objActSheet
    ->setCellValue('A' . $row, 'NO.')
    ->setCellValue('B' . $row, '班級')
    ->setCellValue('C' . $row, '順位')
    ->setCellValue('D' . $row, '學生姓名');

// 擷取欄位標題
$col = 'D';
foreach ($kind['field_get'] as $v) {
    ++$col;
    $mystr = $DEF_SET['export'][$v] ?? $v;
    $objActSheet->setCellValueExplicit($col . $row, es_stud_sign_safe_excel_cell($mystr), \PHPExcel_Cell_DataType::TYPE_STRING);
}

// 輸入欄位標題
foreach ($kind['field_input'] as $v) {
    ++$col;
    $objActSheet->setCellValueExplicit($col . $row, es_stud_sign_safe_excel_cell($v[1] ?? ''), \PHPExcel_Cell_DataType::TYPE_STRING);
}

// 是否正取標題
++$col;
$objActSheet->setCellValue($col . $row, '錄取');

// 資料區
foreach ($sign_studs as $class_stud) {
    $stud_order = 0;
    foreach ($class_stud as $stud) {
        ++$row;
        ++$stud_order;

        $class_label = $class_list_c[$stud['class_id']] ?? (string) $stud['class_id'];
        $objActSheet->setCellValue('A' . $row, $row - 1);
        $objActSheet->setCellValueExplicit('B' . $row, es_stud_sign_safe_excel_cell($class_label), \PHPExcel_Cell_DataType::TYPE_STRING);
        $objActSheet->setCellValue('C' . $row, (int) $stud['order_pos']);
        $objActSheet->setCellValueExplicit('D' . $row, es_stud_sign_safe_excel_cell($stud['stud_name'] ?? ''), \PHPExcel_Cell_DataType::TYPE_STRING);

        // 擷取欄位
        $col = 'D';
        foreach ($kind['field_get'] as $v) {
            ++$col;
            $col_str = $col . $row;
            $my_data = (string) ($stud['get_field_2'][$v] ?? '');

            if ('birthday' === $v && '' !== $my_data) {
                $b_date = preg_split('/[-\/]/', $my_data);
                if (3 === count($b_date) && ctype_digit($b_date[0]) && ctype_digit($b_date[1]) && ctype_digit($b_date[2])) {
                    $date_formula = sprintf('=DATE(%d,%d,%d)', (int) $b_date[0], (int) $b_date[1], (int) $b_date[2]);
                    $objActSheet->setCellValue($col_str, $date_formula);
                    $objActSheet->getStyle($col_str)
                        ->getNumberFormat()
                        ->setFormatCode(\PHPExcel_Style_NumberFormat::FORMAT_DATE_YYYYMMDD2);
                } else {
                    $objActSheet->setCellValueExplicit($col_str, es_stud_sign_safe_excel_cell($my_data), \PHPExcel_Cell_DataType::TYPE_STRING);
                }
            } else {
                $objActSheet->setCellValueExplicit($col_str, es_stud_sign_safe_excel_cell($my_data), \PHPExcel_Cell_DataType::TYPE_STRING);
            }
        }

        // 輸入欄位
        foreach ($kind['field_input'] as $v) {
            ++$col;
            $col_str = $col . $row;
            $in_key  = 'in_' . ($v[0] ?? '');
            $my_data = (string) ($stud[$in_key] ?? '');
            $mode    = $v[2] ?? 's';

            if ('d' === $mode && '' !== $my_data) {
                $b_date = preg_split('/[-\/]/', $my_data);
                if (3 === count($b_date) && ctype_digit($b_date[0]) && ctype_digit($b_date[1]) && ctype_digit($b_date[2])) {
                    $date_formula = sprintf('=DATE(%d,%d,%d)', (int) $b_date[0], (int) $b_date[1], (int) $b_date[2]);
                    $objActSheet->setCellValue($col_str, $date_formula);
                    $objActSheet->getStyle($col_str)
                        ->getNumberFormat()
                        ->setFormatCode(\PHPExcel_Style_NumberFormat::FORMAT_DATE_YYYYMMDD2);
                    continue;
                }
            } elseif ('o' === $mode) {
                $opts    = $v[5] ?? [];
                $my_data = isset($opts[$my_data]) ? (string) $opts[$my_data] : $my_data;
            }

            $objActSheet->setCellValueExplicit($col_str, es_stud_sign_safe_excel_cell($my_data), \PHPExcel_Cell_DataType::TYPE_STRING);
        }

        // 是否正取
        ++$col;
        $status_text = ($stud_order <= (int) $kind['stud_get']) ? '正取' : '備取';
        $objActSheet->setCellValue($col . $row, $status_text);
    }
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="sign' . date('mdHi') . '.xlsx"');
header('Cache-Control: max-age=0');

$objWriter = \PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');
exit;
