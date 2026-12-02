<?php use App\Core\Auth; ?>
<section class="card">
    <div class="card__head">
        <h2>طرح‌های تسهیلاتی</h2>
        <?php if (Auth::can('plans.manage')): ?>
            <a class="btn btn--primary btn--sm" href="/plans/create"><?= icon('plus', 16) ?><span>طرح جدید</span></a>
        <?php endif; ?>
    </div>
    <?php if (!$rows): ?>
        <p class="empty">هنوز طرحی تعریف نشده است.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead><tr><th>نام</th><th>اقساط</th><th>نرخ سالانه</th><th>کارمزد</th><th>جریمه روزانه</th><th>بازه مبلغ</th><th>دوره‌های مجاز</th><th>پیامک یادآوری</th><th>لیست معوق</th><th>وضعیت</th><th>عملیات</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['name']) ?></td>
                        <td><?= fa($r['months']) ?> ماه</td>
                        <td><?= fa(rtrim(rtrim(number_format((float) $r['annual_rate_percent'], 2), '0'), '.')) ?>٪</td>
                        <td><?= fa(rtrim(rtrim(number_format((float) $r['fee_percent'], 2), '0'), '.')) ?>٪</td>
                        <td><?= fa(rtrim(rtrim(number_format((float) $r['late_fee_daily_percent'], 2), '0'), '.') ?: '0') ?>٪</td>
                        <td><?= num((int) $r['min_amount']) ?> تا <?= money((int) $r['max_amount']) ?></td>
                        <td><?= fa(\App\Services\PlanRules::describe($r)) ?></td>
                        <td><?= (int) $r['remind_sms'] === 1 ? badge('فعال', 'ok') : badge('خاموش', 'muted') ?></td>
                        <td><?= (int) $r['show_overdue'] === 1 ? badge('نمایش', 'ok') : badge('مخفی', 'muted') ?></td>
                        <td><?= $r['is_active'] ? badge('فعال', 'ok') : badge('غیرفعال', 'muted') ?></td>
                        <td><div class="rbtns">
                            <?php if (Auth::can('plans.manage')): ?>
                                <a class="rbtn rbtn--edit" href="/plans/<?= (int) $r['id'] ?>/edit" title="ویرایش" aria-label="ویرایش"><?= icon('edit', 16) ?></a>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
