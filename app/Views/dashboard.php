<?php
$monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$expenseCategories = array_values(array_filter(
    $report['categories'],
    static fn (array $category): bool => $category['kind'] === 'expense'
));
$maxExpense = 0.0;
foreach ($expenseCategories as $category) {
    $maxExpense = max($maxExpense, (float) $category['total']);
}
$expenseCategories = array_slice($expenseCategories, 0, 6);
$copAccounts = array_values(array_filter($activeAccounts, static fn (array $account): bool => $account['currency'] === 'COP'));
$comparisonMax = max(0.0, (float) $report['income_total'], (float) $report['expense_total']);
$hasComparisonActivity = (float) $report['income_total'] !== 0.0 || (float) $report['expense_total'] !== 0.0;
$selectedSpaceName = 'Personal';
foreach ($households as $household) {
    if ($report['household_id'] === (int) $household['id']) {
        $selectedSpaceName = $household['name'];
        break;
    }
}
$reportQuery = http_build_query([
    'year' => $report['year'],
    'month' => $report['month'],
    'household_id' => $report['household_id'] ?? 'personal',
]);
?>

<div class="dashboard">
<section class="welcome dashboard-welcome">
  <div>
    <p class="eyebrow">TU DINERO, CON CLARIDAD</p>
    <h1>Hola, <?= e($currentUser['name']) ?></h1>
    <p class="muted">Este es el resumen de tus finanzas. Cada paso cuenta.</p>
  </div>
  <a class="button button-primary dashboard-create" href="/transactions"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo movimiento</a>
</section>

<section class="panel dashboard-filters">
  <div class="panel-heading">
    <div class="dashboard-period"><span class="dashboard-heading-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><div><h2><?= e($monthNames[$report['month'] - 1]) ?> <?= (int) $report['year'] ?></h2><p><?= e($selectedSpaceName) ?> <span aria-hidden="true">·</span> Resumen en COP</p></div></div>
    <a class="dashboard-report-link" href="/reports?<?= e($reportQuery) ?>">Ver informe <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
  </div>
  <form method="get" action="/" class="report-filters">
    <label>Mes
      <select name="month">
        <?php for ($number = 1; $number <= 12; $number++): ?>
          <option value="<?= $number ?>" <?= $number === $report['month'] ? 'selected' : '' ?>><?= e($monthNames[$number - 1]) ?></option>
        <?php endfor; ?>
      </select>
    </label>
    <label>Año
      <input type="number" name="year" min="2000" max="2100" value="<?= (int) $report['year'] ?>" required>
    </label>
    <label>Espacio
      <select name="household_id">
        <option value="personal" <?= $report['household_id'] === null ? 'selected' : '' ?>>Personal</option>
        <?php foreach ($households as $household): ?>
          <option value="<?= (int) $household['id'] ?>" <?= $report['household_id'] === (int) $household['id'] ? 'selected' : '' ?>><?= e($household['name']) ?> · Familiar</option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="button button-secondary" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Aplicar filtros</button>
  </form>
</section>

<section class="report-summary dashboard-metrics" aria-label="Totales del período en COP">
  <article class="report-card metric-income">
    <div class="metric-heading"><span>Ingresos</span><i class="bi bi-arrow-down-left metric-icon" aria-hidden="true"></i></div>
    <strong><?= e(\App\Support\DecimalAmount::format($report['income_total'])) ?> <small>COP</small></strong>
    <p>Entradas durante el período</p>
  </article>
  <article class="report-card metric-expense">
    <div class="metric-heading"><span>Gastos</span><i class="bi bi-arrow-up-right metric-icon" aria-hidden="true"></i></div>
    <strong><?= e(\App\Support\DecimalAmount::format($report['expense_total'])) ?> <small>COP</small></strong>
    <p>Consumos e intereses del período</p>
  </article>
  <article class="report-card metric-net">
    <div class="metric-heading"><span>Balance del período</span><i class="bi bi-wallet2 metric-icon" aria-hidden="true"></i></div>
    <strong><?= e(\App\Support\DecimalAmount::format($report['net_total'])) ?> <small>COP</small></strong>
    <p>Ingresos menos gastos, no saldo disponible</p>
  </article>
</section>

<div class="dashboard-insights section-gap">
<section class="panel">
  <div class="panel-heading"><div><p class="eyebrow">BALANCE MENSUAL</p><h2>Ingresos frente a gastos</h2></div><i class="bi bi-bar-chart dashboard-panel-icon" aria-hidden="true"></i></div>
  <?php if (!$hasComparisonActivity): ?>
    <div class="empty-state dashboard-empty">
      <span class="empty-state-icon"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span>
      <strong>Tu mes empieza aquí</strong>
      <p>Aún no hay ingresos ni gastos netos en este período. Tus movimientos darán forma al gráfico.</p>
      <a href="/transactions">Registrar un movimiento <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
  <?php else: ?>
  <div class="category-chart">
    <?php foreach (['income_total' => 'Ingresos', 'expense_total' => 'Gastos'] as $key => $label): ?>
      <?php $comparisonValue = $comparisonMax > 0 ? max(0, min(100, (int) round((float) $report[$key] / $comparisonMax * 100))) : 0; ?>
      <div class="category-chart-row">
        <div class="category-chart-label"><span><?= e($label) ?></span><strong><?= e(\App\Support\DecimalAmount::format($report[$key])) ?> COP</strong></div>
        <progress class="category-chart-progress <?= $key === 'income_total' ? 'chart-income' : 'chart-expense' ?>" value="<?= $comparisonValue ?>" max="100" aria-label="<?= e($label) ?>: <?= e($report[$key]) ?> COP"><?= $comparisonValue ?>%</progress>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="field-help section-gap">Valores en COP, con anulaciones según su fecha efectiva. Las barras representan importes positivos.</p>
  <?php endif; ?>
</section>

<section class="panel">
  <div class="panel-heading"><div><p class="eyebrow">DISTRIBUCIÓN DE GASTOS</p><h2>¿En qué se fue tu dinero?</h2></div><i class="bi bi-pie-chart dashboard-panel-icon" aria-hidden="true"></i></div>
  <?php if (!$expenseCategories): ?>
    <div class="empty-state dashboard-empty">
      <span class="empty-state-icon"><i class="bi bi-pie-chart" aria-hidden="true"></i></span>
      <strong>Cada gasto tiene su lugar</strong><p>Cuando registres gastos, aquí verás las categorías más importantes del período.</p>
      <a href="/categories">Ver categorías <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
  <?php else: ?>
    <div class="category-chart" aria-label="Gastos por categoría">
      <?php foreach ($expenseCategories as $category): ?>
        <?php $barWidth = $maxExpense > 0 ? max(0, min(100, (int) round(((float) $category['total'] / $maxExpense) * 100))) : 0; ?>
        <div class="category-chart-row">
          <div class="category-chart-label"><span><?= e($category['name']) ?></span><strong><?= e(\App\Support\DecimalAmount::format($category['total'])) ?></strong></div>
          <progress class="category-chart-progress" value="<?= $barWidth ?>" max="100" aria-label="<?= e($category['name']) ?>: <?= e(\App\Support\DecimalAmount::format($category['total'])) ?>"><?= $barWidth ?>%</progress>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
</div>

<section class="panel section-gap">
  <div class="panel-heading">
    <div><p class="eyebrow">PARA TENER EN CUENTA</p><h2>Vencimientos y alertas</h2></div>
    <span class="dashboard-count"><?= count($financialAlerts) ?> avisos</span>
  </div>
  <?php if (!$financialAlerts): ?>
    <div class="dashboard-all-clear"><span class="empty-state-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><div><strong>Sin alertas próximas</strong><p>Aquí aparecerán los avisos de tus presupuestos, tarjetas y movimientos programados.</p></div></div>
  <?php else: ?>
    <div class="financial-alert-list">
      <?php foreach ($financialAlerts as $alert): ?>
        <article class="financial-alert financial-alert-<?= e($alert['severity']) ?>">
          <div><strong><?= e($alert['title']) ?></strong><p><?= e($alert['message']) ?> <span>· <?= e($alert['date']) ?></span></p></div>
          <a class="button button-quiet" href="<?= e($alert['href']) ?>">Revisar</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="panel section-gap">
  <div class="panel-heading"><div><p class="eyebrow">CUENTAS ACTIVAS EN COP</p><h2>Tus saldos en pesos</h2></div><a href="/accounts">Administrar cuentas</a></div>
  <?php if (!$copAccounts): ?>
    <div class="empty-state"><strong>No hay cuentas activas en COP en este espacio</strong><p>Las cuentas en USD y EUR se muestran por separado.</p><a class="button button-primary" href="/accounts">Crear cuenta</a></div>
  <?php else: ?>
    <div class="account-grid">
      <?php foreach ($copAccounts as $account): ?>
        <article class="account-card">
          <div class="account-card-heading"><h3><?= e($account['name']) ?></h3><span class="role"><?= $account['scope'] === 'household' ? 'Familiar' : 'Personal' ?></span></div>
          <p class="account-balance"><?= e(\App\Support\DecimalAmount::format((string) $account['current_balance'])) ?> <span><?= e($account['currency']) ?></span></p>
          <span class="account-detail"><?= e($account['type_name']) ?></span>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php if (!empty($foreignAccounts)): ?>
<section class="panel section-gap">
  <div class="panel-heading"><div><p class="eyebrow">OTRAS MONEDAS</p><h2>Cuentas en moneda extranjera</h2></div><a href="/currencies">Tasas</a></div>
  <p class="muted">Equivalente estimado con tasa manual; no se suma a los informes en COP.</p>
  <div class="account-grid">
    <?php foreach ($foreignAccounts as $account): ?>
      <article class="account-card">
        <div class="account-card-heading"><h3><?= e($account['name']) ?></h3><span class="role"><?= e($account['currency']) ?></span></div>
        <p class="account-balance"><?= e(\App\Support\DecimalAmount::format((string) $account['current_balance'])) ?> <span><?= e($account['currency']) ?></span></p>
        <span class="account-detail"><?= $account['estimated_cop'] !== null ? '≈ ' . e(\App\Support\DecimalAmount::format((string) $account['estimated_cop'])) . ' COP (estimado)' : 'Define una tasa para ver el equivalente' ?></span>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="panel section-gap">
  <div class="panel-heading">
    <div><p class="eyebrow">FINANZAS COMPARTIDAS</p><h2>Tus hogares</h2></div>
  </div>
  <?php if (!$households): ?>
    <p class="muted">Todavía no perteneces a un hogar compartido.</p>
  <?php else: ?>
    <div class="household-list">
      <?php foreach ($households as $household): ?>
        <article class="household-item">
          <div><strong><?= e($household['name']) ?></strong><span class="role"><?= e(ucfirst($household['role'])) ?></span></div>
          <?php if (in_array($household['role'], ['owner', 'admin'], true)): ?>
            <div class="household-management">
              <a class="button button-quiet" href="/households/members?household_id=<?= (int) $household['id'] ?>">Integrantes</a>
              <form method="post" action="/invitations" class="invite-form">
                <input type="hidden" name="_csrf" value="<?= e(\App\Security\Csrf::token()) ?>">
                <input type="hidden" name="household_id" value="<?= (int) $household['id'] ?>">
                <label class="sr-only" for="invite-email-<?= (int) $household['id'] ?>">Correo de la persona a invitar</label>
                <input id="invite-email-<?= (int) $household['id'] ?>" type="email" name="email" maxlength="254" placeholder="correo de tu pareja" required>
                <button class="button button-secondary" type="submit">Crear invitación</button>
              </form>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($invitationUrl)): ?>
    <div class="invite-result">
      <strong>Invitación lista</strong>
      <p>Comparte este enlace con la otra persona. Vence en 7 días y solo puede aceptarlo la cuenta del correo invitado.</p>
      <input type="text" readonly value="<?= e($invitationUrl) ?>" aria-label="Enlace de invitación">
    </div>
  <?php endif; ?>
</section>
</div>
