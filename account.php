<?php
require 'lib.php'; need();
$repo = new \SweetCrumbs\Repositories\CakeRequestRepository($pdo);
$requests = $repo->listByUser((int)user()['id']);

top('Welcome, ' . user()['name']);
?>

<h2>My cake requests</h2>
<div class="php-card">
  <?php if (!$requests): ?>
    <p style="color:#8a7b70;margin:0;">You haven't requested a custom cake yet. Dream one up and we'll make it happen!</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Cake</th>
          <th>Date</th>
          <th>Status</th>
          <th>Price</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($requests as $c): ?>
          <tr>
            <td><?= e($c['id']) ?></td>
            <td><?= e($c['occasion'] . ', ' . $c['flavor'] . ', ' . $c['cake_size']) ?></td>
            <td><?= e($c['date_needed']) ?></td>
            <td><span class="status-pill"><?= e($c['status']) ?></span></td>
            <td><?= $c['price'] ? e($c['price']) . ' EGP' : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="php-actions">
  <a class="btn dark" href="custom.html">Request a cake ↗</a>
  <a class="text-link" href="orders.php">View orders ↗</a>
</div>

<?php bottom(); ?>