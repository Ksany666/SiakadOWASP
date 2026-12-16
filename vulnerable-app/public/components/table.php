<?php
/**
 * Vulnerable App - Data Table Component
 * 
 * INSECURE: Direct output of data without escaping
 */

// Expected variables:
// $data = [], $columns = [], $actions = [], $emptyMessage = 'Tidak ada data'

// $columns: ['field_name' => 'Label', ...]
// $actions: ['edit' => ['url' => '/edit.php?id=', 'icon' => 'bi-pencil'], 'delete' => ...]
?>
<div class="table-responsive">
    <table class="table table-hover table-striped align-middle mb-0">
        <thead class="table-light">
            <tr>
                <?php foreach ($columns as $field => $label): ?>
                    <th><?= $label ?></th>
                <?php endforeach; ?>
                <?php if ($actions): ?>
                    <th class="text-center" style="width: 120px;">Aksi</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
                <tr>
                    <td colspan="<?= count($columns) + ($actions ? 1 : 0) ?>" class="text-center py-4 text-muted">
                        <?= $emptyMessage ?? 'Tidak ada data' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <?php foreach ($columns as $field => $label): ?>
                            <td><?= $row[$field] ?? '' ?></td> <!-- VULNERABLE: Direct output -->
                        <?php endforeach; ?>
                        <?php if ($actions): ?>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <?php foreach ($actions as $actionName => $action): 
                                        $url = $action['url'] . ($row[$action['id_field'] ?? 'id'] ?? '');
                                        $icon = $action['icon'] ?? 'bi-gear';
                                        $class = $action['class'] ?? 'btn-outline-primary';
                                        $confirm = $action['confirm'] ?? null;
                                    ?>
                                    <a href="<?= $url ?>" class="btn <?= $class ?>"
                                       <?= $confirm ? "onclick=\"return confirm('" . addslashes($confirm) . "')\"" : '' ?>>
                                        <i class="bi <?= $icon ?>"></i>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($pagination)): ?>
<nav aria-label="Pagination">
    <ul class="pagination justify-content-center">
        <?php 
        $page = $pagination['page'] ?? 1;
        $lastPage = $pagination['last_page'] ?? 1;
        $baseUrl = $pagination['base_url'] ?? '?page=';
        ?>
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $baseUrl . ($page - 1) ?>">Previous</a>
        </li>
        <?php for ($i = max(1, $page - 2); $i <= min($lastPage, $page + 2); $i++): ?>
            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= $baseUrl . $i ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $lastPage ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $baseUrl . ($page + 1) ?>">Next</a>
        </li>
    </ul>
</nav>
<?php endif; ?>