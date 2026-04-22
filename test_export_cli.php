<?php
// Mock GET params
$_GET['start_date'] = '';
$_GET['end_date'] = '';
$_GET['limit'] = 5; // The script uses this? No, it uses fetchAll. 

// Clean output buffer to capture HTML
ob_start();
try {
    require __DIR__ . '/admin/api/reservation/export_excel.php';
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
$html = ob_get_clean();

// Parse or just dump specific parts
// Find rows
preg_match_all('/<tr>(.*?)<\/tr>/s', $html, $matches);

foreach ($matches[1] as $row) {
    // Strip tags to see content
    $cols = explode('</td>', $row);
    foreach ($cols as &$c) {
        $c = trim(strip_tags($c));
    }
    // Filter out empty
    $cols = array_filter($cols, function($v){ return $v !== ''; });
    
    // Print interesting columns: Date(1), Name(2), Phone(3), Slot(7) -> index based on order
    // Order: ID, Date, Name, Phone, Group, Count, Breakdown, Slot, Amount, Status, Memo, CreatedAt
    // Index: 0, 1, 2, 3, 4, 5, 6, 7, ...
    
    if (count($cols) > 8) {
        echo "Date: " . ($cols[1] ?? '?') . "\n";
        echo "Slot: " . ($cols[7] ?? '?') . "\n";
        echo "Phone: " . ($cols[3] ?? '?') . "\n";
        echo "----------------\n";
    }
}
