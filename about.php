<?php
// The site is a single page now: this address forwards to the section on the home page.
require __DIR__ . '/includes/bootstrap.php';
header('Location: ' . url('#about'), true, 301);
exit;
