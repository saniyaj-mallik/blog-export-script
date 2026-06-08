<?php
/**
 * WordPress Blog Export Script
 * Place in WordPress root (same folder as wp-load.php)
 * DELETE from server after use.
 */

define('DOING_EXPORT', true);
@set_time_limit(0);
@ini_set('memory_limit', '256M');

require_once __DIR__ . '/wp-load.php';

// Must be after wp-load.php — WordPress resets error_reporting during boot
error_reporting(E_ERROR | E_WARNING | E_PARSE);

global $wpdb;

// ── Config ────────────────────────────────────────────────────────────────────
const BATCH_SIZE = 500;

$filename  = 'blog-export-' . gmdate('Y-m-d') . '.csv';
$statuses  = ['publish', 'draft', 'pending', 'private', 'future'];
$statusIn  = "'" . implode("','", $statuses) . "'";

$headers = [
    'Blog URL',
    'Title',
    'Meta Title',
    'Meta Description',
    'Published Date',
    'Updated Date',
    'Category',
    'Status',
];

// ── Open output ───────────────────────────────────────────────────────────────
if (php_sapi_name() === 'cli') {
    $out = fopen(__DIR__ . '/' . $filename, 'w');
} else {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache');
    header('X-Accel-Buffering: no');
    $out = fopen('php://output', 'w');
}

fputs($out, "\xEF\xBB\xBF");
fputcsv($out, $headers);

// ── Count total posts ─────────────────────────────────────────────────────────
$total = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts}
     WHERE post_type = 'post' AND post_status IN ({$statusIn})"
);

$processed = 0;
$offset    = 0;

if (php_sapi_name() === 'cli') {
    echo "Total posts to export: {$total}\n";
}

// ── Batch loop ────────────────────────────────────────────────────────────────
while ($offset < $total) {

    $posts = $wpdb->get_results(
        "SELECT ID, post_title, post_date, post_modified, post_status, post_name
         FROM {$wpdb->posts}
         WHERE post_type = 'post' AND post_status IN ({$statusIn})
         ORDER BY post_title ASC
         LIMIT " . BATCH_SIZE . " OFFSET {$offset}"
    );

    if (empty($posts)) break;

    $ids   = array_column($posts, 'ID');
    $idIn  = implode(',', $ids);

    // Yoast meta — 1 query for whole batch
    $metaRows = $wpdb->get_results(
        "SELECT post_id, meta_key, meta_value
         FROM {$wpdb->postmeta}
         WHERE post_id IN ({$idIn})
           AND meta_key IN ('_yoast_wpseo_title','_yoast_wpseo_metadesc')"
    );

    $meta = [];
    foreach ($metaRows as $m) {
        $meta[$m->post_id][$m->meta_key] = $m->meta_value;
    }

    // Categories — 1 query for whole batch
    $catRows = $wpdb->get_results(
        "SELECT tr.object_id, t.name
         FROM {$wpdb->term_relationships} tr
         INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
         INNER JOIN {$wpdb->terms} t           ON tt.term_id = t.term_id
         WHERE tr.object_id IN ({$idIn}) AND tt.taxonomy = 'category'"
    );

    $cats = [];
    foreach ($catRows as $c) {
        $cats[$c->object_id][] = $c->name;
    }

    // Write rows
    foreach ($posts as $post) {
        fputcsv($out, [
            get_permalink($post->ID),
            $post->post_title,
            $meta[$post->ID]['_yoast_wpseo_title']    ?? '',
            $meta[$post->ID]['_yoast_wpseo_metadesc']  ?? '',
            $post->post_date,
            $post->post_modified,
            isset($cats[$post->ID]) ? implode(', ', $cats[$post->ID]) : '',
            $post->post_status,
        ]);
    }

    $wpdb->flush();
    unset($posts, $metaRows, $catRows, $meta, $cats);

    $processed += count($ids);
    $offset    += BATCH_SIZE;

    if (php_sapi_name() === 'cli') {
        echo "  {$processed}/{$total} processed...\r";
    }

    if (ob_get_level()) ob_flush();
    flush();
}

fclose($out);

if (php_sapi_name() === 'cli') {
    echo "\nDone. Exported {$processed} posts → " . __DIR__ . '/' . $filename . "\n";
}
