<?php
require_once 'config.php';

echo "<h2>Structure de la table examens_sessions</h2>";
$stmt = $pdo->query("DESCRIBE examens_sessions");
$columns = $stmt->fetchAll();

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th></tr>";
foreach ($columns as $col) {
    echo "<tr>";
    echo "<td>" . $col['Field'] . "</td>";
    echo "<td>" . $col['Type'] . "</td>";
    echo "<td>" . $col['Null'] . "</td>";
    echo "<td>" . $col['Key'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Structure de la table questions</h2>";
$stmt = $pdo->query("DESCRIBE questions");
$columns = $stmt->fetchAll();

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th></tr>";
foreach ($columns as $col) {
    echo "<tr>";
    echo "<td>" . $col['Field'] . "</td>";
    echo "<td>" . $col['Type'] . "</td>";
    echo "<td>" . $col['Null'] . "</td>";
    echo "<td>" . $col['Key'] . "</td>";
    echo "</tr>";
}
echo "</table>";
?>