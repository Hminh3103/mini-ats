<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Company;
use App\Model\User;
use PDOException;

/** Tài khoản HR của công ty và việc Admin duyệt công ty. Hồ sơ công ty nằm ở CompanyProfileService. */
final class CompanyService
{
    public function __construct(
        private readonly Company $companies = new Company(),
        private readonly User $users = new User(),
        private readonly NotificationService $notifier = new NotificationService(),
    ) {
    }

    public function hrList(int $companyId): array
    {
        return $this->users->listHrOfCompany($companyId);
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
        if (!in_array($status, ['active', 'locked'], true) || !$this->users->setHrStatus($hrId, $companyId, $status)) {
            throw new ServiceException('Không đổi được trạng thái tài khoản này.');
        }
    }

    public function companies(string $status): array
    {
        return $this->companies->listForAdmin(in_array($status, ['pending', 'active', 'suspended'], true) ? $status : null);
    }

    public function pendingCount(): int
    {
        return $this->companies->countByStatus('pending');
    }

    /** approve: pending -> active; suspend: active -> suspended; restore: suspended -> active. */
    public function moderate(int $companyId, string $action, int $adminId): void
    {
        [$from, $to] = [
            'approve' => ['pending', 'active'],
            'suspend' => ['active', 'suspended'],
            'restore' => ['suspended', 'active'],
        ][$action] ?? [null, null];
        if ($from === null || !$this->companies->changeStatus($companyId, $from, $to, $adminId)) {
            throw new ServiceException('Không thực hiện được thao tác này với công ty.');
        }
        if ($to === 'active') {
            $this->notifier->notifyCompany($companyId, 'company_approved', 'Công ty đã được kích hoạt',
                'Công ty của bạn đang hoạt động trên hệ thống.', '/company/dashboard');
        }
    }
}
