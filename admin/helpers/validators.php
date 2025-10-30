<?php
function is_email(string $v): bool {
    return (bool) filter_var($v, FILTER_VALIDATE_EMAIL);
}

function clean(string $v): string {
    return trim($v);
}
