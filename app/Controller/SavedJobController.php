<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\FavoriteJobService;
use App\Service\ServiceException;
use Core\Request;
use Core\Response;
use Core\Session;

final class SavedJobController extends Controller
{
    public function __construct(private readonly FavoriteJobService $favorites = new FavoriteJobService())
    {
    }

    public function index(Request $request): Response
    {
        return $this->view('candidate/saved-jobs', [
            'title' => 'Việc đã lưu',
            'jobs' => $this->favorites->listForCandidate($this->userId()),
        ]);
    }

    /** Lưu/bỏ lưu; hỗ trợ cả gửi form thường lẫn fetch (Accept: application/json). */
    public function toggle(Request $request): Response
    {
        $action = $request->input('action');
        $save = match ($action) {
            'save' => true,
            'unsave' => false,
            default => null,
        };

        try {
            $saved = $this->favorites->toggle($this->userId(), $this->intParam($request), $save);
        } catch (ServiceException $e) {
            if ($request->wantsJson()) {
                return Response::json(['message' => $e->getMessage()], 422);
            }

            return $this->redirectWith($request->previousPath(), 'error', $e->getMessage());
        }

        $message = $saved ? 'Đã lưu tin tuyển dụng.' : 'Đã bỏ lưu tin tuyển dụng.';
        if ($request->wantsJson()) {
            return Response::json(['saved' => $saved, 'message' => $message]);
        }
        Session::flash('success', $message);

        return $this->redirect($request->previousPath());
    }
}
