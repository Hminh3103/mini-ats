<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Management;
use App\Model\User;
use PDOException;

final class CompanyService
{
    public const FIELDS = [
        'name' => 150, 'email' => 190, 'phone' => 30, 'website' => 255, 'address' => 255,
        'industry' => 100, 'company_size' => 50, 'description' => 5000,
    ];

    public function __construct(
        private readonly Management $data = new Management(),
        private readonly User $users = new User(),
        private readonly NotificationService $notifier = new NotificationService(),
    ) {
    }

    public function profile(int $companyId): array
    {
        return $this->data->company($companyId) ?? throw new ServiceException('Không tìm thấy công ty.');
    }

    /** @return array{0: array<string, string>, 1: array} */
    public static function validateProfile(array $input): array
    {
        $errors = [];
        $d = [];
        foreach (self::FIELDS as $key => $max) {
            $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            if (mb_strlen($value) > $max) {
                $errors[$key] = "Tối đa $max ký tự.";
            }
            $d[$key] = $value !== '' ? $value : null;
        }
        if ($d['name'] === null) {
            $errors['name'] = 'Vui lòng nhập tên công ty.';
        }
        if ($d['email'] !== null && filter_var($d['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        if ($d['website'] !== null && !preg_match('#^https?://[^\s]+$#i', $d['website'])) {
            $errors['website'] = 'Website phải bắt đầu bằng http:// hoặc https://.';
        }

        return [$errors, $d];
    }

    public function updateProfile(int $companyId, array $input): void
    {
        [$errors, $d] = self::validateProfile($input);
        if ($errors) {
            throw new ValidationException($errors);
        }
        $this->data->updateCompany($companyId, $d);
    }

    public function hrList(int $companyId): array
    {
        return $this->data->hrList($companyId);
    }

    public function createHr(int $companyId, array $input): void
    {
        $str = static fn (string $k): string => is_string($input[$k] ?? null) ? $input[$k] : '';
        $name = trim($str('full_name'));
        $email = AuthService::normalizeEmail($str('email'));
        $phone = trim($str('phone'));

        $errors = PasswordPolicy::validate($str('password'), $str('password_confirmation'));
        if ($name === '' || mb_strlen($name) > 150) {
            $errors['full_name'] = 'Vui lòng nhập họ tên (tối đa 150 ký tự).';
        }
        if (mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không hợp lệ.';
        } elseif ($this->users->emailExists($email)) {
            $errors['email'] = 'Email này đã được sử dụng.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+().\s-]{8,30}$/', $phone)) {
            $errors['phone'] = 'Số điện thoại không hợp lệ.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        try {
            $this->users->create([
                'email' => $email, 'password_hash' => PasswordPolicy::hash($str('password')), 'full_name' => $name,
                'phone' => $phone !== '' ? $phone : null, 'role' => 'hr', 'company_id' => $companyId,
            ]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new ValidationException(['email' => 'Email này đã được sử dụng.']);
            }
            throw $e;
        }
    }

    public function setHrStatus(int $hrId, int $companyId, string $status): void
    {
        if (!in_array($status, ['active', 'locked'], true) || !$this->data->setHrStatus($hrId, $companyId, $status)) {
            throw new ServiceException('Không đổi được trạng thái tài khoản này.');
        }
    }

    public function companies(string $status): array
    {
        return $this->data->companies(in_array($status, ['pending', 'active', 'suspended'], true) ? $status : null);
    }

    /** approve: pending -> active; suspend: active -> suspended; restore: suspended -> active. */
    public function moderate(int $companyId, string $action, int $adminId): void
    {
        [$from, $to] = [
            'approve' => ['pending', 'active'],
            'suspend' => ['active', 'suspended'],
            'restore' => ['suspended', 'active'],
        ][$action] ?? [null, null];
        if ($from === null || !$this->data->setCompanyStatus($companyId, $from, $to, $adminId)) {
            throw new ServiceException('Không thực hiện được thao tác này với công ty.');
        }
        if ($to === 'active') {
            $this->notifier->notifyCompany($companyId, 'company_approved', 'Công ty đã được kích hoạt',
                'Công ty của bạn đang hoạt động trên hệ thống.', '/company/dashboard');
        }
    }
}
