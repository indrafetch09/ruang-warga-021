<?php
// Pakai: <?php require base_path('views/partials/flash.php'); 

$__sukses = \Core\Session::get('sukses');
$__error = \Core\Session::get('error');
$__errors = \Core\Session::get('errors');
?>
<?php if (!empty($__sukses)): ?>
    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold rounded-xl shadow-sm"><?= e($__sukses) ?></div>
<?php endif; ?>
<?php if (!empty($__error)): ?>
    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 text-sm font-bold rounded-xl shadow-sm"><?= e($__error) ?></div>
<?php endif; ?>
<?php if (!empty($__errors)): ?>
    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 text-sm rounded-xl shadow-sm">
        <ul class="list-disc list-inside text-xs space-y-1">
            <?php foreach ((array) $__errors as $__e): ?><li><?= e($__e) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
