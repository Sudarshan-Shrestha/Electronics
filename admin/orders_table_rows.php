<?php
/**
 * Expects $recentOrders to be set by the includer (dashboard.php or search_orders.php).
 * @var array $recentOrders
 */

$statusColors = [
    'processing' => ['bg' => '#FEF3C7', 'color' => '#92400E', 'label' => '⏳ Processing'],
    'packing'    => ['bg' => '#FDE68A', 'color' => '#78350F', 'label' => '📦 Packing'],
    'shipping'   => ['bg' => '#E0E7FF', 'color' => '#4338CA', 'label' => '🚚 Shipping'],
    'delivered'  => ['bg' => '#DBEAFE', 'color' => '#1D4ED8', 'label' => '✓ Delivered'],
    'cancelled'  => ['bg' => '#FEE2E2', 'color' => '#991B1B', 'label' => 'Cancelled'],
];
?>
<?php foreach ($recentOrders as $o): ?>
  <?php
    $isPaid = strtolower($o['payment_status']) === 'paid';
    if ($isPaid) {
        $payBg = '#dcfce7'; $payColor = '#166534';
    } else {
        $payBg = '#fef3c7'; $payColor = '#92400e';
    }

    $status = $o['status'];
    $info   = $statusColors[$status] ?? $statusColors['processing'];
    $rowClass = $status === 'delivered' ? 'row-delivered' : '';
  ?>
  <tr class="order-row <?= $rowClass ?>" data-order-id="<?= (int)$o['id'] ?>">
    <td class="mono">#<?= (int)$o['id'] ?> <span class="toggle-arrow">▶</span></td>
    <td>
      <strong><?= h($o['full_name']) ?></strong><br>
      <span style="font-size:12px;color:#6b7280;"><?= h($o['email']) ?></span>
    </td>
    <td><?= money($o['total_amount']) ?></td>
    <td>
      <?php if ($status !== 'cancelled' && $status !== 'delivered'): ?>
        <select class="status-dropdown" data-order-id="<?= (int)$o['id'] ?>" onclick="event.stopPropagation()"
                style="background:<?= $info['bg'] ?>;color:<?= $info['color'] ?>;">
          <option value="processing" <?= $status==='processing' ? 'selected' : '' ?>>⏳ Processing</option>
          <option value="packing"    <?= $status==='packing'    ? 'selected' : '' ?>>📦 Packing</option>
          <option value="shipping"   <?= $status==='shipping'   ? 'selected' : '' ?>>🚚 Shipping</option>
          <option value="delivered">✓ Mark as Delivered</option>
          <option value="cancelled">Cancel order</option>
        </select>
      <?php else: ?>
        <span class="pill-status" style="background:<?= $info['bg'] ?>;color:<?= $info['color'] ?>;">
          <?= $info['label'] ?>
        </span>
      <?php endif; ?>
    </td>
    <td>
      <span style="background:<?= $payBg ?>;color:<?= $payColor ?>;padding:5px 10px;border-radius:999px;font-size:12px;font-weight:600;">
        <?= ucfirst($o['payment_status']) ?>
      </span>
    </td>
    <td class="mono" style="font-size:12px;"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
  </tr>

  <tr class="order-detail-row <?= $rowClass ?>">
    <td colspan="6">
      <div class="order-detail-inner" id="detail-<?= (int)$o['id'] ?>">
        <div class="detail-grid">
          <div class="detail-cell">
            <div class="dc-label">Receiver</div>
            <div class="dc-value"><?= h($o['receiver_name'] ?: '—') ?></div>
          </div>
          <div class="detail-cell">
            <div class="dc-label">Phone</div>
            <div class="dc-value"><?= h($o['receiver_phone'] ?: '—') ?></div>
          </div>
          <div class="detail-cell">
            <div class="dc-label">Payment method</div>
            <div class="dc-value"><?= h(strtoupper($o['payment_method'])) ?></div>
          </div>

          <div class="detail-cell full">
            <div class="dc-label">Delivery address</div>
            <div class="dc-value">
              <?= h($o['delivery_address'] ?: '—') ?><?php if ($o['city']): ?>, <?= h($o['city']) ?><?php endif; ?><?php if ($o['postal_code']): ?> — <?= h($o['postal_code']) ?><?php endif; ?>
            </div>
          </div>

          <?php if ($o['payment_method'] !== 'cod' && ($o['ref_id'] || $o['transaction_uuid'])): ?>
            <div class="detail-cell">
              <div class="dc-label">Reference ID</div>
              <div class="dc-value"><?= h($o['ref_id'] ?: '—') ?></div>
            </div>
            <div class="detail-cell">
              <div class="dc-label">Transaction UUID</div>
              <div class="dc-value" style="font-size:12px;"><?= h($o['transaction_uuid'] ?: '—') ?></div>
            </div>
          <?php endif; ?>

          <div class="detail-cell">
            <div class="dc-label">Amount to collect</div>
            <div class="dc-value">
              <?= ($o['payment_method'] === 'cod' && !$isPaid) ? money($o['total_amount']) . ' (on delivery)' : 'Already paid' ?>
            </div>
          </div>
        </div>
      </div>
    </td>
  </tr>
<?php endforeach; ?>