<?php
/**
 * Cierre de Sesión
 * Proyecto: Guardian Go 24/7
 */
session_start();
session_unset();
session_destroy();

header("Location: login.php");
exit;