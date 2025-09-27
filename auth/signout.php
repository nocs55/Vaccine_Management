<?php
session_start();
session_destroy();
echo "<script>window.location.href='/Vaccine_Management/page';</script>";
exit();