<head>    <link rel="icon" href="logo.png" type="image/png">
</head>
<?php
// Deny access to animation directory
http_response_code(403);
echo "Access denied.";
exit();
?>
