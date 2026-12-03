<?php

/**
 * @file
 * Read-only list of this project's Default From Query queries.
 *
 * Lets project designers see the SQL that @DEFAULT-FROM-QUERY fields use,
 * which the module configuration dialog hides from non-admins. Editing stays
 * admin-only via the module configuration.
 */

namespace UF_CTSI\DefaultFromQuery;

use Form;

/** @var DefaultFromQuery $module */

$user = $module->getUser();
$is_super_user = $user->isSuperUser();
if (!$is_super_user && !$user->hasDesignRights()) {
    echo '<div class="alert alert-danger">You need Project Design and Setup rights to view this page.</div>';
    return;
}

$project_id = (int) $module->getProjectId();
$queries = $module->getSubSettings('queries', $project_id);

// Map each query name to the fields that reference it.
$fields_by_query = [];
$metadata = (new \Project($project_id))->metadata;
foreach ($metadata as $field_name => $field) {
    $query_name = Form::getValueInQuotesActionTag($field['misc'] ?? '', '@DEFAULT-FROM-QUERY');
    if ($query_name !== '' && $query_name !== null) {
        $fields_by_query[$query_name][] = $field_name;
    }
}

$e = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES);
};

?>
<h4 style="margin-top: 0;"><i class="fas fa-database"></i> Default From Query: Queries</h4>

<p style="max-width: 800px;">
    These are the queries this project's <code>@DEFAULT-FROM-QUERY</code> fields use.
    This page is read-only. Only REDCap administrators can change a query's SQL or allow it on survey pages,
    via <b>External Modules &rarr; Default From Query &rarr; Configure</b>.
</p>

<?php if (empty($queries)) : ?>
    <div class="alert alert-info" style="max-width: 800px;">No queries are configured for this project.</div>
<?php endif; ?>

<?php foreach ($queries as $query) :
    $name = (string) ($query['query_name'] ?? '');
    $allowed = !empty($query['allow_on_surveys']);
    if (!$allowed) {
        $status = '<span class="badge bg-secondary">Not allowed</span>';
    } elseif ($module->isApprovedForSurveys($query, $project_id)) {
        $status = '<span class="badge bg-success">Approved</span>';
    } else {
        $status = '<span class="badge bg-warning text-dark">Pending administrator approval</span>';
    }
    $fields = $fields_by_query[$name] ?? [];
    ?>
    <div class="card mb-3" style="max-width: 800px;">
        <div class="card-header"><b><?= $e($name) ?></b></div>
        <div class="card-body">
            <pre style="white-space: pre-wrap; background: #f8f9fa; padding: 8px; border: 1px solid #dee2e6;"><?= $e($query['query_sql'] ?? '') ?></pre>
            <table class="table table-sm mb-0">
                <?php foreach (['pid1' => '[pid-1]', 'pid2' => '[pid-2]', 'pid3' => '[pid-3]'] as $key => $label) :
                    $pid = $query[$key] ?? null;
                    if (empty($pid)) {
                        continue;
                    }
                    try {
                        $title = $module->getProject($pid)->getTitle();
                    } catch (\Throwable $ex) {
                        $title = '(project not found)';
                    }
                    ?>
                    <tr><th style="width: 200px;"><?= $e($label) ?></th><td>PID <?= $e($pid) ?>: <?= $e($title) ?></td></tr>
                <?php endforeach; ?>
                <tr><th style="width: 200px;">Survey pages</th><td><?= $status ?></td></tr>
                <tr>
                    <th style="width: 200px;">Used by fields</th>
                    <td><?= empty($fields) ? '<i>none</i>' : implode(', ', array_map(function ($f) use ($e) {
                        return '<code>' . $e($f) . '</code>';
                    }, $fields)) ?></td>
                </tr>
            </table>
        </div>
    </div>
<?php endforeach; ?>
