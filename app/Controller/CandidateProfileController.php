<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\CandidateProfileService;
use App\Service\ValidationException;
use Core\HttpException;
use Core\Request;
use Core\Response;

final class CandidateProfileController extends Controller
{
    public function __construct(private readonly CandidateProfileService $profiles = new CandidateProfileService())
    {
    }

    public function show(Request $request): Response
    {
        $profile = $this->profiles->find($this->userId()) ?? throw new HttpException(404);

        return $this->view('candidate/profile', [
            'title' => 'Hồ sơ cá nhân',
            'profile' => $profile,
            'genders' => CandidateProfileService::GENDERS,
        ]);
    }

    public function update(Request $request): Response
    {
        try {
            $this->profiles->update($this->userId(), $request->all());
        } catch (ValidationException $e) {
            return $this->backWithErrors('/candidate/profile', $e, $request);
        }

        return $this->redirectWith('/candidate/profile', 'success', 'Đã cập nhật hồ sơ cá nhân.');
    }
}
