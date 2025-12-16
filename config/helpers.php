<?php

function safeEcho($text, $flags = ENT_QUOTES) {
    return htmlspecialchars($text, $flags, 'UTF-8');
}
?>

