<?php
/**
 * Pagination Helper
 * Provides pagination functionality for large datasets
 */

/**
 * Calculate pagination values
 * 
 * @param int $totalItems Total number of items
 * @param int $itemsPerPage Items per page
 * @param int $currentPage Current page number
 * @return array Pagination data
 */
function getPagination($totalItems, $itemsPerPage = 20, $currentPage = 1) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;
    
    return [
        'total_items' => $totalItems,
        'items_per_page' => $itemsPerPage,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'prev_page' => $currentPage - 1,
        'next_page' => $currentPage + 1,
        'start_item' => $offset + 1,
        'end_item' => min($offset + $itemsPerPage, $totalItems)
    ];
}

/**
 * Render pagination HTML
 * 
 * @param array $pagination Pagination data from getPagination()
 * @param string $baseUrl Base URL for pagination links
 * @return void
 */
function renderPagination($pagination, $baseUrl = '') {
    if ($pagination['total_pages'] <= 1) {
        return; // No pagination needed
    }
    
    $current = $pagination['current_page'];
    $total = $pagination['total_pages'];
    
    // Parse existing query parameters
    $urlParts = parse_url($baseUrl);
    $queryParams = [];
    if (isset($urlParts['query'])) {
        parse_str($urlParts['query'], $queryParams);
    }
    $basePath = $urlParts['path'] ?? '';
    
    // Function to build URL with page parameter
    $buildUrl = function($page) use ($basePath, $queryParams) {
        $queryParams['page'] = $page;
        return $basePath . '?' . http_build_query($queryParams);
    };
    
    ?>
    <div class="pagination">
        <div class="pagination-info">
            Showing <?= $pagination['start_item'] ?> to <?= $pagination['end_item'] ?> of <?= $pagination['total_items'] ?> items
        </div>
        <div class="pagination-buttons">
            <?php if ($pagination['has_prev']): ?>
                <a href="<?= $buildUrl(1) ?>" class="pagination-btn" title="First page">«</a>
                <a href="<?= $buildUrl($pagination['prev_page']) ?>" class="pagination-btn" title="Previous page">‹</a>
            <?php else: ?>
                <span class="pagination-btn disabled">«</span>
                <span class="pagination-btn disabled">‹</span>
            <?php endif; ?>
            
            <?php
            // Show page numbers
            $start = max(1, $current - 2);
            $end = min($total, $current + 2);
            
            if ($start > 1): ?>
                <a href="<?= $buildUrl(1) ?>" class="pagination-btn">1</a>
                <?php if ($start > 2): ?>
                    <span class="pagination-btn disabled">...</span>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $start; $i <= $end; $i++): ?>
                <?php if ($i == $current): ?>
                    <span class="pagination-btn active"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= $buildUrl($i) ?>" class="pagination-btn"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($end < $total): ?>
                <?php if ($end < $total - 1): ?>
                    <span class="pagination-btn disabled">...</span>
                <?php endif; ?>
                <a href="<?= $buildUrl($total) ?>" class="pagination-btn"><?= $total ?></a>
            <?php endif; ?>
            
            <?php if ($pagination['has_next']): ?>
                <a href="<?= $buildUrl($pagination['next_page']) ?>" class="pagination-btn" title="Next page">›</a>
                <a href="<?= $buildUrl($total) ?>" class="pagination-btn" title="Last page">»</a>
            <?php else: ?>
                <span class="pagination-btn disabled">›</span>
                <span class="pagination-btn disabled">»</span>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
    .pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 24px;
        padding: 16px 0;
        border-top: 1px solid var(--border);
    }
    
    .pagination-info {
        font-size: 14px;
        color: var(--text-muted);
    }
    
    .pagination-buttons {
        display: flex;
        gap: 4px;
    }
    
    .pagination-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        height: 36px;
        padding: 0 12px;
        background: white;
        border: 1px solid var(--border);
        border-radius: 6px;
        color: var(--text);
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s;
        cursor: pointer;
    }
    
    .pagination-btn:hover:not(.disabled):not(.active) {
        background: var(--light);
        border-color: var(--primary);
        color: var(--primary);
    }
    
    .pagination-btn.active {
        background: var(--primary);
        border-color: var(--primary);
        color: white;
        cursor: default;
    }
    
    .pagination-btn.disabled {
        background: var(--light);
        color: var(--gray);
        cursor: not-allowed;
        opacity: 0.5;
    }
    
    @media (max-width: 768px) {
        .pagination {
            flex-direction: column;
            gap: 12px;
        }
        
        .pagination-info {
            font-size: 12px;
        }
        
        .pagination-btn {
            min-width: 32px;
            height: 32px;
            font-size: 13px;
        }
    }
    </style>
    <?php
}
?>
