<?php
/** UniCard Pro – error.php : صفحة الأخطاء (404 / 403 / 500) */
require __DIR__ . '/app/init.php';
$code = in_array(input_int('code'), [403, 404, 500], true) ? input_int('code') : 404;
View::error($code);
