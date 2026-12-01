<?php if ($navigation['breadcrumbs']): ?>
<div class="breadcrumb-bar">
    <nav class="shell breadcrumbs" aria-label="Breadcrumb">
        <ol>
            <?php foreach ($navigation['breadcrumbs'] as $index => $crumb): ?><li>
                <?php if ($crumb['href'] !== null): ?><a href="<?= e($crumb['href']) ?>"<?= !empty($crumb['searchReturn']) ? ' data-search-return' : '' ?>><?= e($crumb['label']) ?></a><?php else: ?><span aria-current="page"><?= e($crumb['label']) ?></span><?php endif; ?>
            </li><?php endforeach; ?>
        </ol>
    </nav>
</div>
<?php endif; ?>
