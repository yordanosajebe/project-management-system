<?php
require_once __DIR__ . '/../config/database.php';

function getAllClients(): array {
    return getDB()->query(
        "SELECT c.*, COUNT(p.project_id) AS total_projects
         FROM client c
         LEFT JOIN project p ON p.client_id = c.client_id
         GROUP BY c.client_id ORDER BY c.client_name"
    )->fetchAll();
}

function getClientById(int $id): array|false {
    $stmt = getDB()->prepare("SELECT * FROM client WHERE client_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createClient(array $d): int {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO client (client_name, contact_person, email, phone, address)
         VALUES (:client_name,:contact_person,:email,:phone,:address)"
    );
    $stmt->execute([
        ':client_name'    => trim($d['client_name']),
        ':contact_person' => trim($d['contact_person'] ?? ''),
        ':email'          => trim($d['email']),
        ':phone'          => trim($d['phone'] ?? ''),
        ':address'        => trim($d['address'] ?? ''),
    ]);
    return (int)$pdo->lastInsertId();
}

function updateClient(int $id, array $d): bool {
    $stmt = getDB()->prepare(
        "UPDATE client SET client_name=:client_name, contact_person=:contact_person,
         email=:email, phone=:phone, address=:address WHERE client_id=:id"
    );
    return $stmt->execute([
        ':client_name'    => trim($d['client_name']),
        ':contact_person' => trim($d['contact_person'] ?? ''),
        ':email'          => trim($d['email']),
        ':phone'          => trim($d['phone'] ?? ''),
        ':address'        => trim($d['address'] ?? ''),
        ':id'             => $id,
    ]);
}

function deleteClient(int $id): bool {
    $stmt = getDB()->prepare("DELETE FROM client WHERE client_id = ?");
    return $stmt->execute([$id]);
}
