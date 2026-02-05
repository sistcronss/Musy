<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

$meId = current_user_id();

// Selecionar plano (estrutura preparada para pagamento futuro)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'choose_plan') {
    require_login();
    require_csrf();

    $planId = (int)($_POST['plan_id'] ?? 0);

    $stmt = db()->prepare('SELECT id, slug, is_active FROM plans WHERE id = ? LIMIT 1');
    $stmt->execute([$planId]);
    $plan = $stmt->fetch();

    if (!$plan || !(int)$plan['is_active']) {
        flash_set('error', 'Plano inválido.');
        header('Location: /plans.php');
        exit;
    }

    // Marca assinaturas ativas anteriores como expiradas (somente se for trocar)
    $stmt = db()->prepare("UPDATE subscriptions SET status='expired', ends_at=NOW(), updated_at=NOW()
                           WHERE user_id = ? AND status='active' AND plan_id <> ?");
    $stmt->execute([$meId, $planId]);

    if ($plan['slug'] === 'basico') {
        $stmt = db()->prepare("INSERT INTO subscriptions (user_id, plan_id, status, started_at) VALUES (?, ?, 'active', NOW())");
        $stmt->execute([$meId, $planId]);
        flash_set('success', 'Você está no plano Básico.');
        header('Location: /plans.php');
        exit;
    }

    // Pagamento futuro: cria assinatura pendente
    $stmt = db()->prepare("INSERT INTO subscriptions (user_id, plan_id, status, created_at) VALUES (?, ?, 'pending', NOW())");
    $stmt->execute([$meId, $planId]);

    flash_set('warn', 'Assinatura criada como PENDENTE. Integração de pagamento será adicionada futuramente.');
    header('Location: /plans.php');
    exit;
}

$plans = db()->query('SELECT id, slug, name, price_cents, is_active FROM plans WHERE is_active = 1 ORDER BY price_cents ASC')->fetchAll();

$currentPlan = null;
if (is_logged_in()) {
    $currentPlan = active_plan_for_user((int)$meId);
}

render_header('Planos');
?>

<section class="pricing-hero">
  <div class="pricing-hero__inner">
    <div>
      <h1 class="h1">Planos de divulgação</h1>
      <p class="sub">Comece grátis e evolua para ganhar visibilidade: selo de destaque, presença na página inicial e melhor posição na busca.</p>
    </div>
    <div class="pricing-hero__note">
      <div class="badge badge--muted">Cobrança mensal</div>
      <div class="sub" style="margin:10px 0 0">Integração de pagamento será adicionada futuramente (PIX/cartão). Por enquanto, planos pagos ficam como <strong>PENDENTE</strong> ao selecionar.</div>
      <div class="divider"></div>
      <div class="billing">
        <div class="sub" style="margin:0 0 10px">Exibição de preço</div>
        <div class="billing-toggle" data-billing-toggle>
          <button type="button" class="billing-toggle__btn is-active" data-billing="monthly">Mensal</button>
          <button type="button" class="billing-toggle__btn" data-billing="yearly">Anual</button>
        </div>
        <div class="sub" style="margin:10px 0 0">Anual é uma simulação: <strong>12×</strong> o valor mensal (sem desconto).</div>
      </div>
    </div>
  </div>
</section>


<?php if ($currentPlan): ?>
  <div class="alert alert--success">Seu plano atual: <strong><?= e((string)$currentPlan['name']) ?></strong></div>
<?php elseif (is_logged_in()): ?>
  <div class="alert">Você ainda não tem um plano ativo.</div>
<?php else: ?>
  <div class="alert">Entre na sua conta para escolher um plano.</div>
<?php endif; ?>

<section class="pricing-grid">
  <?php foreach ($plans as $p): ?>
    <?php
      $price = (int)$p['price_cents'] === 0 ? 'Grátis' : 'R$ ' . number_format(((int)$p['price_cents'])/100, 2, ',', '.');
      $slug = (string)$p['slug'];
      $isFeatured = ($slug === 'destaque');
      $isPremium = ($slug === 'premium');
      $monthlyCents = (int)$p['price_cents'];
    ?>
    <div class="plan-card <?= $isFeatured ? 'plan-card--featured' : '' ?>" data-price-monthly-cents="<?= $monthlyCents ?>">
      <div class="plan-card__top">
        <div class="plan-card__name"><?= e((string)$p['name']) ?></div>
        <?php if ($isFeatured): ?>
          <div class="plan-card__badge">Mais escolhido</div>
        <?php elseif ($isPremium): ?>
          <div class="plan-card__badge plan-card__badge--alt">Máxima visibilidade</div>
        <?php endif; ?>
      </div>

      <div class="plan-card__price">
        <span class="plan-card__amount" data-price-amount><?= e($price) ?></span>
        <span class="plan-card__period" data-price-period><?= $monthlyCents === 0 ? '' : '/mês' ?></span>
      </div>

      <div class="plan-card__desc">
        <?php if ($slug === 'basico'): ?>
          Ideal para começar, montar rede e conversar com músicos.
        <?php elseif ($slug === 'destaque'): ?>
          Para aparecer mais: selo de destaque, home e melhor posição na busca.
        <?php else: ?>
          Para quem quer o máximo de alcance e prioridade na plataforma.
        <?php endif; ?>
      </div>

      <div class="plan-card__features">
        <?php if ($slug === 'basico'): ?>
          <div>Perfil público completo</div>
          <div>Busca avançada</div>
          <div>Mensagens privadas</div>
          <div>Comunidade (postar/curtir/comentar)</div>
        <?php elseif ($slug === 'destaque'): ?>
          <div>Selo “Destaque” no perfil</div>
          <div>Aparece na página inicial</div>
          <div>Maior visibilidade na busca</div>
          <div>Mensagens privadas</div>
        <?php else: ?>
          <div>Tudo do Destaque</div>
          <div>Prioridade máxima na busca</div>
          <div>Melhor posição em destaques</div>
          <div>Maior alcance contínuo</div>
        <?php endif; ?>
      </div>

      <?php if (is_logged_in()): ?>
        <form method="post" style="margin-top:14px">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="choose_plan">
          <input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>">
          <button class="btn <?= $isFeatured ? 'btn-primary' : 'btn-secondary' ?>" type="submit" style="width:100%">
            <?= $slug === 'basico' ? 'Começar grátis' : 'Selecionar plano' ?>
          </button>
        </form>
      <?php else: ?>
        <div style="margin-top:14px">
          <a class="btn btn-primary" href="/login.php" style="width:100%;justify-content:center">Entrar para selecionar</a>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>

<section class="grid grid--2" style="margin-top:16px">
  <div class="card">
    <div class="card__title">O que muda ao assinar?</div>
    <p class="sub" style="margin:0">Planos pagos aumentam sua visibilidade na home e na busca, com selo de destaque e prioridade de exibição.</p>
  </div>
  <div class="card">
    <div class="card__title">Transparência</div>
    <p class="sub" style="margin:0">Seleção de plano já está pronta. A cobrança automática será adicionada na etapa de integração com provedor de pagamentos.</p>
  </div>
</section>

<?php render_footer();
