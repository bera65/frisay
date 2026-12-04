<?php
define('IN_SCRIPT', true);
require_once __DIR__ . '/config/settings.php';

header('Content-Type: text/plain; charset=utf-8');
echo Seo::robotsText();
