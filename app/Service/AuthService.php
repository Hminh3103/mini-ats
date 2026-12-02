<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\CandidateProfile;
use App\Model\Company;
use App\Model\User;
use Core\Database;
use PDOException;

final class AuthService
{
    public const INDUSTRIES = [
        'Công nghệ thông tin', 'Thương mại', 'Tài chính - Ngân hàng', 'Giáo dục', 'Sản xuất', 'Khác',
    ];

    public function __construct(
        private readonly User $users = new User(),
        private readonly CandidateProfile $profiles = new CandidateProfile(),
        private readonly Company $companies = new Company(),
    ) {
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Kiểm tra dữ liệu đăng ký ứng viên (không cần DB).
     *
     * @return array{0: array<string, string>, 1: array} [lỗi, dữ liệu đã chuẩn hóa]
     */
    public static function validateCandidateRegistration(array $input): array
    {
        $data = [
            'full_name' => self::cleanText($input['full_name'] ?? ''),
            'email' => self::normalizeEmail(self::cleanText($input['email'] ?? '')),
        ];
        $errors = self::validateNameAndEmail($data['full_name'], $data['email']);
        $errors += PasswordPolicy::validate(self::str($input['password'] ?? ''), self::str($input['password_confirmation'] ?? ''));
        if (($input['terms'] ?? '') !== '1') {
            $errors['terms'] = 'Bạn cần đồng ý với điều khoản để tạo tài khoản.';
        }

        return [$errors, $data];
    }

    /** @return array{0: array<string, string>, 1: array} */
    public static function validateCompanyRegistration(array $input): array
    {
        $data = [
            'company_name' => self::cleanText($input['company_name'] ?? ''),
            'industry' => self::cleanText($input['industry'] ?? ''),
            'company_phone' => self::cleanText($input['company_phone'] ?? ''),
            'address' => self::cleanText($input['address'] ?? ''),
            'full_name' => self::cleanText($input['full_name'] ?? ''),
            'email' => self::normalizeEmail(self::cleanText($input['email'] ?? '')),
        ];

        $errors = [];
        if ($data['company_name'] === '') {
            $errors['company_name'] = 'Vui lòng nhập tên công ty.';
        } elseif (mb_strlen($data['company_name']) > 150) {
            $errors['company_name'] = 'Tên công ty tối đa 150 ký tự.';
        }
        if ($data['industry'] !== '' && !in_array($data['industry'], self::INDUSTRIES, true)) {
            $errors['industry'] = 'Lĩnh vực không hợp lệ.';
        }
        if ($data['company_phone'] !== '' && !preg_match('/^[0-9+().\s-]{8,30}$/', $data['company_phone'])) {
            $errors['company_phone'] = 'Số điện thoại không hợp lệ.';
        }
        if (mb_strlen($data['address']) > 255) {
            $errors['address'] = 'Địa chỉ tối đa 255 ký tự.';
        }
        $errors += self::validateNameAndEmail($data['full_name'], $data['email']);
        $errors += PasswordPolicy::validate(self::str($input['password'] ?? ''), self::str($input['password_confirmation'] ?? ''));
        if (($input['terms'] ?? '') !== '1') {
            $errors['terms'] = 'Bạn cần đồng ý với điều khoản sử dụng.';
        }

        return [$errors, $data];
    }

    /** Tạo tài khoản ứng viên kèm hồ sơ ứng viên; trả về dòng user để đăng nhập ngay. */
    public function registerCandidate(array $input): array
    {
        [$errors, $data] = self::validateCandidateRegistration($input);
        $this->assertEmailAvailable($data['email'], $errors);

        $userId = $this->runUniqueEmail(fn () => Database::transaction(function () use ($data, $input): int {
            $userId = $this->users->create([
                'email' => $data['email'],
                'password_hash' => PasswordPolicy::hash(self::str($input['password'])),
                'full_name' => $data['full_name'],
                'role' => 'candidate',
            ]);
            $this->profiles->create($userId);

            return $userId;
        }));

        return $this->users->findForSession($userId);
    }

    /** Tạo công ty (chờ Admin xác minh) và tài khoản công ty đại diện. */
    public function registerCompany(array $input): void
    {
        [$errors, $data] = self::validateCompanyRegistration($input);
        $this->assertEmailAvailable($data['email'], $errors);

        $this->runUniqueEmail(fn () => Database::transaction(function () use ($data, $input): void {
            $companyId = $this->companies->create([
                'name' => $data['company_name'],
                'email' => $data['email'],
                'phone' => $data['company_phone'] ?: null,
                'address' => $data['address'] ?: null,
                'industry' => $data['industry'] ?: null,
            ]);
            $this->users->create([
                'email' => $data['email'],
                'password_hash' => PasswordPolicy::hash(self::str($input['password'])),
                'full_name' => $data['full_name'],
                'role' => 'company',
                'company_id' => $companyId,
            ]);
        }));
    }

    /**
     * Kiểm tra thông tin đăng nhập. Lỗi trạng thái tài khoản chỉ báo khi mật khẩu đúng,
     * để người lạ không dò được email nào đang tồn tại.
     */
    public function authenticate(string $email, string $password): array
    {
        $email = self::normalizeEmail($email);
        if ($email === '' || $password === '') {
            throw new ServiceException('Vui lòng nhập email và mật khẩu.');
        }

        $user = $this->users->findByEmail($email);
        // So sánh với hash giả khi không có tài khoản để thời gian phản hồi tương đương.
        $hash = $user['password_hash'] ?? '$2y$12$ZSwIgYXWGCjiDyCYqRW0aO6SA5qye9zMTBU.cEfyecp.T56bzJRUq';
        if (!password_verify($password, $hash) || $user === null) {
            throw new ServiceException('Email hoặc mật khẩu không đúng.');
        }

        if ($user['status'] !== 'active') {
            throw new ServiceException('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
        }
        if (in_array($user['role'], ['company', 'hr'], true)) {
            if ($user['company_status'] === 'pending') {
                throw new ServiceException('Tài khoản công ty đang chờ quản trị viên xác minh.');
            }
            if ($user['company_status'] !== 'active') {
                throw new ServiceException('Công ty của bạn đang bị tạm ngừng hoạt động trên hệ thống.');
            }
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $user['password_hash'] = PasswordPolicy::hash($password);
            $this->users->updatePassword((int) $user['id'], $user['password_hash']);
        }
        $this->users->touchLastLogin((int) $user['id']);

        return $user;
    }

    /** Đổi mật khẩu khi đã đăng nhập; trả về hash mới để cập nhật phiên hiện tại. */
    public function changePassword(int $userId, string $current, string $new, string $confirmation): string
    {
        $user = $this->users->find($userId);
        if ($user === null) {
            throw new ServiceException('Tài khoản không tồn tại.');
        }

        $errors = [];
        if ($current === '' || !password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = 'Mật khẩu hiện tại không đúng.';
        }
        $errors += PasswordPolicy::validate($new, $confirmation);
        if (!isset($errors['password']) && $current !== '' && hash_equals($current, $new)) {
            $errors['password'] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $hash = PasswordPolicy::hash($new);
        $this->users->updatePassword($userId, $hash);

        return $hash;
    }

    private static function validateNameAndEmail(string $name, string $email): array
    {
        $errors = [];
        if ($name === '') {
            $errors['full_name'] = 'Vui lòng nhập họ và tên.';
        } elseif (mb_strlen($name) > 150) {
            $errors['full_name'] = 'Họ và tên tối đa 150 ký tự.';
        }
        if ($email === '') {
            $errors['email'] = 'Vui lòng nhập email.';
        } elseif (mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không hợp lệ.';
        }

        return $errors;
    }

    private function assertEmailAvailable(string $email, array $errors): void
    {
        if (!isset($errors['email']) && $this->users->emailExists($email)) {
            $errors['email'] = 'Email này đã được sử dụng.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
    }

    /** Hai request đăng ký cùng email đồng thời: UNIQUE trong DB chặn, báo lỗi thân thiện. */
    private function runUniqueEmail(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new ValidationException(['email' => 'Email này đã được sử dụng.']);
            }
            throw $e;
        }
    }

    /** Bỏ khoảng trắng thừa và ký tự điều khiển trong dữ liệu chữ một dòng. */
    private static function cleanText(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        return trim((string) preg_replace('/[\x00-\x1F\x7F]+|\s{2,}/u', ' ', $value));
    }

    /** Giá trị gửi lên dạng mảng (vd: password[]) được coi như rỗng thay vì gây lỗi. */
    private static function str(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
