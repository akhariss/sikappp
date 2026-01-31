<?php
// Deny access to upload directory
http_response_code(403);
echo "Access denied.";
exit();
?>
