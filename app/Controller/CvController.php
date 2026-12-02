<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\CvService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Storage;

final class CvController extends Controller
{
    public function __construct(private readonly CvService $cvs = new CvService())
    {
    }

    public function index(Request $request): Response
    {
        return $this->view('candidate/cvs', [
            'title' => 'Quản lý CV',
            'cvs' => $this->cvs->listForCandidate($this->userId()),
            'maxCount' => CvService::maxCount(),
            'maxBytes' => CvService::maxBytes(),
            // Sau khi tải CV từ trang ứng tuyển, quay lại đúng tin đang ứng tuyển.
            'returnTo' => Request::safePath($request->query('return'), ''),
        ]);
    }

    public function store(Request $request): Response
    {
        $returnTo = Request::safePath($request->input('return'), '');
        try {
            $this->cvs->upload(
                $this->userId(),
                $request->input('title'),
                $request->file('cv_file'),
                $request->input('is_default') === '1',
            );
        } catch (ValidationException $e) {
            Session::flashInput($e->errors, $request->all() + ['_form' => 'upload']);
            Session::flash('error', $e->getMessage());

            return $this->redirect('/candidate/cvs', ['return' => $returnTo]);
        } catch (ServiceException $e) {
            Session::flash('error', $e->getMessage());

            return $this->redirect('/candidate/cvs', ['return' => $returnTo]);
        }

        Session::flash('success', 'Tải CV lên thành công.');

        return $returnTo !== '' && preg_match('#^/jobs/\d+/apply$#', $returnTo)
            ? $this->redirect($returnTo)
            : $this->redirect('/candidate/cvs');
    }

    public function update(Request $request): Response
    {
        $id = $this->intParam($request);
        try {
            $this->cvs->update($id, $this->userId(), $request->input('title'), $request->file('cv_file'));
        } catch (ValidationException $e) {
            // Ghi nhớ CV nào đang sửa để mở lại hộp thoại kèm lỗi.
            Session::flashInput($e->errors, $request->all() + ['_form' => 'edit-' . $id]);
            Session::flash('error', $e->getMessage());

            return $this->redirect('/candidate/cvs');
        } catch (ServiceException $e) {
            return $this->redirectWith('/candidate/cvs', 'error', $e->getMessage());
        }

        return $this->redirectWith('/candidate/cvs', 'success', 'Đã cập nhật CV.');
    }

    public function setDefault(Request $request): Response
    {
        try {
            $this->cvs->setDefault($this->intParam($request), $this->userId());
        } catch (ServiceException $e) {
            return $this->redirectWith('/candidate/cvs', 'error', $e->getMessage());
        }

        return $this->redirectWith('/candidate/cvs', 'success', 'Đã đặt CV mặc định.');
    }

    public function destroy(Request $request): Response
    {
        try {
            $this->cvs->delete($this->intParam($request), $this->userId());
        } catch (ServiceException $e) {
            return $this->redirectWith('/candidate/cvs', 'error', $e->getMessage());
        }

        return $this->redirectWith('/candidate/cvs', 'success', 'Đã xóa CV.');
    }

    public function download(Request $request): Response
    {
        $cv = $this->cvs->findDownloadable($this->intParam($request), $this->userId());
        if ($cv === null) {
            throw new HttpException(404);
        }

        return Response::download(Storage::path($cv['file_path']), $cv['original_name'], $cv['mime_type']);
    }
}
