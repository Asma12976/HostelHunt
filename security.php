<?php

// 🔐 Clean input (form data safe banane ke liye)
function cleanInput($data) {
    return trim($data);
}

// 🔐 XSS protection (output safe banane ke liye)
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

?>