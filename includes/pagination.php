<?php
// Calculate pagination metadata from query string
function pagination_from_request($total, $perPage = 12, $pageParam = "page")
{
    $total = max(0, (int) $total);
    $perPage = max(1, (int) $perPage);
    $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;

    $page = (int) ($_GET[$pageParam] ?? 1);
    if ($page < 1) $page = 1;
    if ($page > $totalPages) $page = $totalPages;

    return [
        "page" => $page,
        "per_page" => $perPage,
        "total" => $total,
        "total_pages" => $totalPages,
        "offset" => ($page - 1) * $perPage,
    ];
}

// Render simple pagination links
function render_pagination($basePath, array $pagination, $pageParam = "page")
{
    if ((int) $pagination["total_pages"] <= 1) {
        return "";
    }

    $params = $_GET;
    unset($params[$pageParam]);
    $qs = http_build_query($params);
    $join = str_contains($basePath, "?") ? "&" : "?";
    $prefix = $basePath . $join . ($qs !== "" ? $qs . "&" : "") . $pageParam . "=";

    $page = (int) $pagination["page"];
    $totalPages = (int) $pagination["total_pages"];

    $html = '<div style="margin-top:16px;display:flex;gap:8px;align-items:center;">';
    if ($page > 1) {
        $html .= '<a href="' . htmlspecialchars($prefix . ($page - 1), ENT_QUOTES, "UTF-8") . '">Previous</a>';
    }
    $html .= '<span>Page ' . $page . ' of ' . $totalPages . '</span>';
    if ($page < $totalPages) {
        $html .= '<a href="' . htmlspecialchars($prefix . ($page + 1), ENT_QUOTES, "UTF-8") . '">Next</a>';
    }
    $html .= '</div>';

    return $html;
}