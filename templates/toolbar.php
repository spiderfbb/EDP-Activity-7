<?php
/**
 * templates/toolbar.php
 * Reusable, configuration-driven Data Toolbar Component for BarangayHub.
 * Renders a unified responsive layout matching SaaS aesthetics.
 */

// Safety check for user session role (defaults to Barangay Secretary if not set)
$userRole = isset($_SESSION['role_name']) ? $_SESSION['role_name'] : 'Barangay Secretary';

// Helper function to check if user has access to a specific action
if (!function_exists('hasToolbarAccess')) {
    function hasToolbarAccess($requiredRole, $currentRole) {
        if (!$requiredRole) return true;
        if (is_array($requiredRole)) {
            return in_array($currentRole, $requiredRole);
        }
        return $requiredRole === $currentRole;
    }
}

$module_id = isset($config['id']) ? htmlspecialchars($config['id']) : 'module';
$title = isset($config['title']) ? htmlspecialchars($config['title']) : 'Records';
$count_label = isset($config['count_label']) ? htmlspecialchars($config['count_label']) : 'records';
$icon = isset($config['icon']) ? $config['icon'] : '';
$description = isset($config['description']) ? htmlspecialchars($config['description']) : 'Manage and monitor ' . strtolower($title) . ' details';

// Search Config
$search = isset($config['search']) ? $config['search'] : null;
$search_id = isset($search['id']) ? htmlspecialchars($search['id']) : $module_id . '-search';
$search_placeholder = isset($search['placeholder']) ? htmlspecialchars($search['placeholder']) : 'Search...';

// Filters Config
$filters = isset($config['filters']) ? $config['filters'] : [];

// Sorting Config
$sorting = isset($config['sorting']) ? $config['sorting'] : null;

// Actions Config
$actions = isset($config['actions']) ? $config['actions'] : [];
$add_action = isset($actions['add']) ? $actions['add'] : null;
$export_action = isset($actions['export']) ? $actions['export'] : null;
?>

<div class="unified-toolbar" id="toolbar-<?php echo $module_id; ?>" data-module="<?php echo $module_id; ?>">
  <!-- Row 1: Title Section -->
  <div class="toolbar-title-row">
    <div class="toolbar-title-left">
      <?php if ($icon): ?>
        <div class="toolbar-icon-wrapper">
          <?php echo $icon; ?>
        </div>
      <?php endif; ?>
      <div class="toolbar-title-group">
        <h2 class="toolbar-title"><?php echo $title; ?></h2>
        <p class="toolbar-subtitle"><?php echo $description; ?></p>
      </div>
    </div>
    <div class="toolbar-title-right">
      <?php if (!isset($config['hide_count']) || !$config['hide_count']): ?>
        <span class="toolbar-count-badge" id="toolbar-count-<?php echo $module_id; ?>">0 <?php echo $count_label; ?></span>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!isset($config['hide_controls_row']) || !$config['hide_controls_row']): ?>
  <!-- Row 2: Controls Section -->
  <div class="toolbar-controls-row">
    <div class="toolbar-controls-left">
      <?php if ($search): ?>
        <div class="toolbar-search-box">
          <svg viewBox="0 0 24 24" width="16" height="16" class="search-icon">
            <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z" fill="currentColor"/>
          </svg>
          <input 
            type="text" 
            id="<?php echo $search_id; ?>" 
            placeholder="<?php echo $search_placeholder; ?>" 
            class="toolbar-search-input"
            autocomplete="off"
          />
          <button type="button" class="search-clear-btn" id="<?php echo $search_id; ?>-clear" style="display: none;">&times;</button>
        </div>
      <?php endif; ?>

      <div class="toolbar-filters-group">
        <?php foreach ($filters as $f): ?>
          <?php 
          $f_id = isset($f['id']) ? htmlspecialchars($f['id']) : '';
          $f_label = isset($f['default_label']) ? htmlspecialchars($f['default_label']) : 'Filter';
          $f_options = isset($f['options']) ? $f['options'] : [];
          ?>
          <select id="<?php echo $f_id; ?>" class="toolbar-select filter-trigger">
            <option value=""><?php echo $f_label; ?></option>
            <?php foreach ($f_options as $opt): ?>
              <?php 
              if (is_array($opt)) {
                  $val = isset($opt['value']) ? htmlspecialchars($opt['value']) : '';
                  $lbl = isset($opt['label']) ? htmlspecialchars($opt['label']) : '';
              } else {
                  $val = htmlspecialchars($opt);
                  $lbl = htmlspecialchars($opt);
              }
              ?>
              <option value="<?php echo $val; ?>"><?php echo $lbl; ?></option>
            <?php endforeach; ?>
          </select>
        <?php endforeach; ?>

        <?php if ($sorting): ?>
          <?php 
          $s_id = isset($sorting['id']) ? htmlspecialchars($sorting['id']) : '';
          $s_options = isset($sorting['options']) ? $sorting['options'] : [];
          ?>
          <select id="<?php echo $s_id; ?>" class="toolbar-select sort-trigger">
            <?php foreach ($s_options as $val => $lbl): ?>
              <option value="<?php echo htmlspecialchars($val); ?>"><?php echo htmlspecialchars($lbl); ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
    </div>

    <div class="toolbar-controls-right">
      <!-- Refresh Button -->
      <?php if (!isset($config['hide_refresh']) || !$config['hide_refresh']): ?>
      <button type="button" class="toolbar-btn toolbar-btn-neutral btn-refresh" title="Refresh data">
        <svg viewBox="0 0 24 24" width="16" height="16">
          <path d="M17.65 6.35C16.2 4.9 14.21 4 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08c-.82 2.33-3.04 4-5.65 4-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z" fill="currentColor"/>
        </svg>
      </button>
      <?php endif; ?>

      <!-- Bulk Actions Sub-Group (hidden by default, revealed dynamically by JS) -->
      <div class="toolbar-bulk-group" style="display: none;">
        <select class="toolbar-select bulk-action-select">
          <option value="">Bulk Actions</option>
          <option value="delete">Delete Selected</option>
          <option value="status_active">Set Active</option>
          <option value="status_inactive">Set Inactive</option>
        </select>
        <button type="button" class="toolbar-btn toolbar-btn-danger btn-bulk-apply">Apply</button>
      </div>

      <!-- Export Action (Excel/CSV) -->
      <?php if ($export_action && hasToolbarAccess(isset($export_action['role_required']) ? $export_action['role_required'] : null, $userRole)): ?>
        <?php 
        $export_url = isset($export_action['url']) ? htmlspecialchars($export_action['url']) : '#'; 
        ?>
        <a href="<?php echo $export_url; ?>" class="toolbar-btn toolbar-btn-secondary btn-export" data-export-type="<?php echo $module_id; ?>" title="Export current list to Excel">
          <svg viewBox="0 0 24 24" width="16" height="16">
            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor" />
          </svg>
          <span>Export</span>
        </a>
      <?php endif; ?>

      <!-- Custom Actions -->
      <?php 
      $custom_actions = isset($actions['custom']) ? $actions['custom'] : []; 
      foreach ($custom_actions as $ca):
          if (hasToolbarAccess(isset($ca['role_required']) ? $ca['role_required'] : null, $userRole)):
              $ca_label = htmlspecialchars($ca['label']);
              $ca_onclick = isset($ca['onclick']) ? htmlspecialchars($ca['onclick']) : '';
              $ca_class = isset($ca['class']) ? htmlspecialchars($ca['class']) : 'toolbar-btn-secondary';
              $ca_icon = isset($ca['icon']) ? $ca['icon'] : '';
      ?>
              <button type="button" class="toolbar-btn <?php echo $ca_class; ?>" onclick="<?php echo $ca_onclick; ?>">
                <?php echo $ca_icon; ?>
                <span><?php echo $ca_label; ?></span>
              </button>
      <?php 
          endif;
      endforeach; 
      ?>

      <!-- Primary Add Action -->
      <?php if ($add_action && hasToolbarAccess(isset($add_action['role_required']) ? $add_action['role_required'] : null, $userRole)): ?>
        <?php 
        $add_label = isset($add_action['label']) ? htmlspecialchars($add_action['label']) : 'Add New';
        $add_onclick = isset($add_action['onclick']) ? htmlspecialchars($add_action['onclick']) : '';
        ?>
        <button type="button" class="toolbar-btn toolbar-btn-primary btn-add-new" onclick="<?php echo $add_onclick; ?>">
          <svg viewBox="0 0 24 24" width="16" height="16">
            <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" fill="currentColor"/>
          </svg>
          <span><?php echo $add_label; ?></span>
        </button>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
