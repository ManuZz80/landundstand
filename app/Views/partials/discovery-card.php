<?php if (!empty($stand['closed'])): ?><div class="stand-status-actions"><span class="closure-warning"><?= e($stand['operation_label']) ?></span></div><?php endif; ?>
<?php if (!empty($stand['award_label'])): ?><div class="discovery-actions"><a class="activity-badge" href="/stand-des-monats"><?= e($stand['award_label']) ?></a></div><?php endif; ?>
