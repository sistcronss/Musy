<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/header.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $planId = (int)($_POST['plan_id'] ?? 0);
    $priceCents = (int)($_POST['price_cents'] ?? 0);
    $isActive = (int)($_POST['is_active'] ?? 0) ? 1 : 0;

    if ($planId > 0) {
        $stmt = db()->prepare('UPDATE plans SET price_cents = ?, is_active = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$priceCents, $isActive, $planId]);
        flash_set('success', 'Plano atualizado.');
    }

    header('Location: /admin/plans.php');
    exit;
}

$plans = db()->query('SELECT id, slug, name, price_cents, is_active FROM plans ORDER BY price_cents ASC')->fetchAll();

render_header('Admin - Planos');
?>

<h1 class="h1">Planos</h1>
<p class="sub">Gerencie preços e disponibilidade. (Integração de pagamento será adicionada futuramente.)</p>

<section class="card">
  <table class="table">
    <thead>
      <tr>
        <th>Slug</th>
        <th>Nome</th>
        <th>Preço (centavos)</th>
        <th>Ativo</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($plans as $p): ?>
        <tr>
          <td><?= e((string)$p['slug']) ?></td>
          <td><?= e((string)$p['name']) ?></td>
          <td>
            <form method="post" style="margin:0;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>">
              <input class="input" type="number" name="price_cents" value="<?= (int)$p['price_cents'] ?>" min="0" step="10" style="max-width:160px">
              <label class="sub" style="display:flex;gap:8px;align-items:center">
                <input type="checkbox" name="is_active" value="1" <?= (int)$p['is_active'] ? 'checked' : '' ?>>
                Ativo
              </label>
              <button class="btn btn--ghost" type="submit">Salvar</button>
            </form>
          </td>
          <td><?= (int)$p['is_active'] ? 'Sim' : 'Não' ?></td>
          <td class="sub">R$ <?= e(number_format(((int)$p['price_cents'])/100, 2, ',', '.')) ?>/mês</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php render_footer();
