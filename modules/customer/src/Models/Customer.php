<?php

namespace Vietiso\Modules\Customer\Models;

use Vietiso\Core\Database\Attributes\Mutator;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Hashing\Facade\Hash;

class Customer extends Model
{
    protected string $table = 'customers';

    protected ?string $primaryKey = 'id';

    protected array $hidden = ['password'];

    /**
     * Tự động hash khi set password.
     * - Bỏ qua nếu null/rỗng
     * - Chỉ hash nếu chưa phải là bcrypt hoặc cần rehash
     */
    #[Mutator('password')]
    public function setPasswordAttribute(string $password): string
    {
        if (is_null($password) || $password === '') {
            return $password; // không thay đổi password nếu không truyền
        }

        // Nếu chưa hash hoặc cần rehash → hash
        if (!str_starts_with((string)$password, '$2y$') || Hash::needsRehash((string)$password)) {
            return Hash::make($password);
        } else {
            // Đã là bcrypt hợp lệ → gán nguyên (dùng khi import sẵn hash)
            return $password;
        }
    }

}