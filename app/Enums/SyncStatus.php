<?php

namespace App\Enums;

enum SyncStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    /** Google rejected the stored credentials; the user must reconnect. */
    case Reconnect = 'reconnect';
}
