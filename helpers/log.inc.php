<?php

enum LogLevel: int {
    case Disabled = -1;
    case Critical = 0;
    case Warning = 1;
    case Info = 2;
    case Debug = 3;
}

/* This log has NO effort at all
 * is only to avoid deleting useful echos for debuging
 * not a reference or anything */
class Log {
    static public function Debug(...$values) {
        if (LOG_LEVEL < LogLevel::Debug->value) return;
        error_log(implode(' ', $values));
    }

    static public function Warning(...$values) {
        if (LOG_LEVEL < LogLevel::Warning->value) return;
        error_log(implode(' ', $values));
    }
}
