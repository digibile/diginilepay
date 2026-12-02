<?php use App\Modules\Lending\TicketController as T; /** @var list<array> $customers @var int $pre */ ?>
<section class="card">
    <div class="card__head"><h2>تیکت جدید</h2></div>
    <form class="form" method="post" enctype="multipart/form-data" action="/tickets"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="t_cu">مشتری (اختیاری)</label><select class="input" id="t_cu" name="customer_id"><option value="0">—</option>
                <?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) old('customer_id', (string) $pre) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['full_name']) ?> — <?= e($c['national_code']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="t_cat">دسته</label><select class="input" id="t_cat" name="category"><?php foreach (T::CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= old('category') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="t_pri">اولویت</label><select class="input" id="t_pri" name="priority"><?php foreach (T::PRIORITIES as $k => $l): ?><option value="<?= e($k) ?>"<?= (old('priority') ?: 'normal') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="field"><label for="t_sub">موضوع</label><input class="input" id="t_sub" name="subject" maxlength="160" value="<?= e(old('subject')) ?>" required></div>
        <div class="field"><label for="t_body">شرح</label><textarea class="input" id="t_body" name="body" rows="5" maxlength="4000" required><?= e(old('body')) ?></textarea></div>
            <?php \App\Core\View::partial('ai-assist', ['target' => '#t_body', 'purpose' => 'ticket_new', 'label' => 'شرح تیکت', 'max' => 800]); ?>
        <div class="field"><label for="t_files">پیوست (اختیاری؛ حداکثر 3 فایل، هرکدام تا 2 مگابایت)</label><input class="input" id="t_files" type="file" name="files[]" multiple accept="image/png,image/jpeg,image/webp,application/pdf"></div>
        <button class="btn btn--primary" type="submit">ثبت تیکت</button>
    </form>
</section>
