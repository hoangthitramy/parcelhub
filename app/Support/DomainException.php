<?php

namespace App\Support;

use RuntimeException;

/**
 * Lỗi nghiệp vụ: thao tác không hợp lệ với trạng thái hiện tại.
 * Web hiển thị thành thông báo lỗi, API trả về 422.
 */
class DomainException extends RuntimeException {}
