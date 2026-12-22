<?php
/**
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @copyright    XOOPS Project (https://xoops.org)
 * @license      http://www.fsf.org/copyleft/gpl.html GNU public license
 * @since        2.5.0
 **/
require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';

$mod_dir = $xoopsModule->getVar('dirname');
xoops_loadLanguage('main', $mod_dir);

if (!isset($xoopsTpl) || !is_object($xoopsTpl)) {
    require_once XOOPS_ROOT_PATH . '/class/template.php';
    $xoopsTpl = new \XoopsTpl();
}

xoops_cp_header();

// Define Stylesheet
$bs        = (int) ($_SESSION['bootstrap'] ?? 5);
$adm_css_v = @filemtime(XOOPS_ROOT_PATH . "/modules/{$mod_dir}/css/admin.css") ?: 1;
if (isset($xoTheme) && is_object($xoTheme)) {
    if (file_exists(XOOPS_ROOT_PATH . "/modules/tadtools/css/xoops_adm{$bs}.css")) {
        $xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/css/xoops_adm{$bs}.css");
    }
    $xoTheme->addStylesheet(XOOPS_URL . "/modules/{$mod_dir}/css/admin.css?v={$adm_css_v}");
}
