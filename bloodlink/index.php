<?php
/**
 * Root entry redirect so visiting http://localhost/bloodlink/
 * automatically redirects to http://localhost/bloodlink/public/index.php.
 */
header('Location: public/index.php');
exit;
