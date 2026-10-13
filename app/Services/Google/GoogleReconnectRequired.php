<?php

namespace App\Services\Google;

use RuntimeException;

/**
 * Google rejected the stored credentials (revoked or expired refresh token).
 */
class GoogleReconnectRequired extends RuntimeException {}
