<?php

declare(strict_types=1);

namespace Core;

use InvalidArgumentException;

/**
 * Tính phân trang từ tổng số bản ghi, cỡ trang và trang được yêu cầu.
 *
 * Quy ước: trang hiển thị cho người dùng luôn bắt đầu từ 1. offset() là nơi
 * DUY NHẤT đổi trang (1-based) sang vị trí bản ghi (0-based) cho câu SQL.
 *
 * Đối tượng bất biến: mỗi lần bộ lọc, tổng số hay cỡ trang thay đổi thì tạo
 * Paginator mới, tổng số trang được tính lại và trang hiện tại được kẹp vào
 * khoảng [1, totalPages].
 */
final class Paginator
{
    public readonly int $total;
    public readonly int $perPage;
    public readonly int $totalPages;
    /** Trang hiện tại (1-based) sau khi kẹp. */
    public readonly int $page;
    /** Trang người dùng yêu cầu, trước khi kẹp. */
    public readonly int $requestedPage;

    public function __construct(int $total, int $perPage, int $requestedPage = 1)
    {
        if ($perPage < 1) {
            throw new InvalidArgumentException('perPage phải lớn hơn hoặc bằng 1.');
        }

        $this->total = max(0, $total);
        $this->perPage = $perPage;
        $this->totalPages = max(1, (int) ceil($this->total / $perPage));
        $this->requestedPage = $requestedPage;
        $this->page = min(max(1, $requestedPage), $this->totalPages);
    }

    /**
     * Số bản ghi bỏ qua (0-based) cho LIMIT/OFFSET.
     */
    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /** Thứ tự (1-based) của bản ghi đầu trang, 0 nếu không có bản ghi. */
    public function from(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    /** Thứ tự (1-based) của bản ghi cuối trang. */
    public function to(): int
    {
        return min($this->offset() + $this->perPage, $this->total);
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages;
    }

    /** Trang yêu cầu nằm ngoài khoảng hợp lệ và đã bị kẹp lại. */
    public function wasClamped(): bool
    {
        return $this->page !== $this->requestedPage;
    }

    /**
     * Các số trang cần hiển thị; null là dấu "…" thay cho dải trang bị thu gọn.
     * Luôn có trang đầu, trang cuối và $radius trang mỗi bên trang hiện tại.
     * Khoảng trống chỉ gồm 1 trang thì hiện luôn số trang đó thay vì "…".
     *
     * Ví dụ trang 5/10 => [1, null, 4, 5, 6, null, 10].
     *
     * @return list<?int>
     */
    public function pages(int $radius = 1): array
    {
        $visible = [1, $this->totalPages];
        for ($i = $this->page - $radius; $i <= $this->page + $radius; $i++) {
            if ($i >= 1 && $i <= $this->totalPages) {
                $visible[] = $i;
            }
        }
        $visible = array_values(array_unique($visible));
        sort($visible);

        $pages = [];
        $previous = null;
        foreach ($visible as $page) {
            if ($previous !== null) {
                $gap = $page - $previous - 1;
                if ($gap === 1) {
                    $pages[] = $previous + 1;
                } elseif ($gap > 1) {
                    $pages[] = null;
                }
            }
            $pages[] = $page;
            $previous = $page;
        }

        return $pages;
    }
}
