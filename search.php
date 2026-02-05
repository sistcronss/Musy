<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

$state = strtoupper(trim((string)($_GET['state'] ?? '')));
$city = trim((string)($_GET['city'] ?? ''));
$instrument = trim((string)($_GET['instrument'] ?? ''));
$style = trim((string)($_GET['style'] ?? ''));
$level = (string)($_GET['level'] ?? '');

$where = ['u.is_active = 1'];
$params = [];

if ($state !== '') {
    $where[] = 'p.state = ?';
    $params[] = $state;
}
if ($city !== '') {
    $where[] = 'p.city LIKE ?';
    $params[] = '%' . $city . '%';
}
if ($instrument !== '') {
    $where[] = 'p.instrument LIKE ?';
    $params[] = '%' . $instrument . '%';
}
if ($style !== '') {
    $where[] = 'p.musical_style LIKE ?';
    $params[] = '%' . $style . '%';
}
if ($level !== '' && in_array($level, ['iniciante','intermediario','avancado'], true)) {
    $where[] = 'p.level = ?';
    $params[] = $level;
}

$sql = "
  SELECT u.id, p.artistic_name, p.city, p.state, p.musical_style, p.instrument, p.level, p.photo_path,
         (
            SELECT pl.slug
            FROM subscriptions s
            JOIN plans pl ON pl.id = s.plan_id
            WHERE s.user_id = u.id AND s.status='active' AND (s.ends_at IS NULL OR s.ends_at > NOW())
            ORDER BY s.id DESC
            LIMIT 1
         ) AS plan_slug
  FROM users u
  JOIN profiles p ON p.user_id = u.id
  WHERE " . implode(' AND ', $where) . "
  ORDER BY (plan_slug IN ('premium','destaque')) DESC, p.updated_at DESC, u.id DESC
  LIMIT 60
";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

render_header('Buscar');
?>

<h1 class="h1">Busca avançada</h1>
<p class="sub">Filtre por cidade/estado, instrumento, estilo musical e nível.</p>

<section class="card">
  <form method="get" class="grid grid--3">
    <div>
      <label class="label">Estado (UF)</label>
      <input class="input" name="state" maxlength="2" value="<?= e($state) ?>" placeholder="Ex: SP">
    </div>
    <div>
      <label class="label">Cidade</label>
      <input class="input" name="city" value="<?= e($city) ?>" placeholder="Ex: São Paulo">
    </div>
    <div>
      <label class="label">Instrumento</label>
      <input class="input" name="instrument" value="<?= e($instrument) ?>" placeholder="Ex: Guitarra">
    </div>
    <div>
      <label class="label">Estilo musical</label>
      <input class="input" name="style" value="<?= e($style) ?>" placeholder="Ex: Rock">
    </div>
    <div>
      <label class="label">Nível</label>
      <select class="input" name="level">
        <option value="" <?= $level===''?'selected':'' ?>>Todos</option>
        <option value="iniciante" <?= $level==='iniciante'?'selected':'' ?>>Iniciante</option>
        <option value="intermediario" <?= $level==='intermediario'?'selected':'' ?>>Intermediário</option>
        <option value="avancado" <?= $level==='avancado'?'selected':'' ?>>Avançado</option>
      </select>
    </div>
    <div style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap">
      <button class="btn btn-primary" type="submit">Buscar</button>
      <a class="btn btn-secondary" href="/search.php">Limpar</a>
    </div>
  </form>
</section>

<section style="margin-top:16px" class="card">
  <h2 class="card__title">Resultados (<?= count($results) ?>)</h2>

  <?php if (!$results): ?>
    <div class="alert">Nenhum perfil encontrado com esses filtros.</div>
  <?php else: ?>
    <div class="grid grid--3">
      <?php foreach ($results as $r): ?>
        <a class="card" href="/profile.php?id=<?= (int)$r['id'] ?>" style="display:flex;gap:12px;align-items:center">
          <img class="avatar" alt="Foto" src="<?= e((string)($r['photo_path'] ?: '/assets/images/default-avatar.svg')) ?>" onerror="this.src='/assets/images/default-avatar.svg'">
          <div style="min-width:0">
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <div style="font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e((string)$r['artistic_name']) ?></div>
              <?php if (in_array((string)($r['plan_slug'] ?? ''), ['destaque','premium'], true)): ?>
                <span class="badge">Destaque</span>
              <?php endif; ?>
            </div>
            <div class="sub" style="margin:4px 0 0"><?= e((string)$r['instrument']) ?> • <?= e((string)$r['musical_style']) ?></div>
            <div class="sub" style="margin:2px 0 0"><?= e((string)$r['city']) ?>/<?= e((string)$r['state']) ?> • <?= e((string)$r['level']) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php render_footer();
