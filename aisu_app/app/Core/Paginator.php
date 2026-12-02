<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Simple offset pagination.
 */
final class Paginator
{
    public static function make(string $countSql, string $rowsSql, array $params, int $page, int $perPage = 20): array
    {
        $perPage = max(1, min($perPage, 200));
        $total = (int) Database::value($countSql, $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll($rowsSql . ' LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);

        return [
            'items'    => $rows,
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'per_page' => $perPage,
            'from'     => $total === 0 ? 0 : $offset + 1,
            'to'       => min($total, $offset + $perPage),
        ];
    }
}
