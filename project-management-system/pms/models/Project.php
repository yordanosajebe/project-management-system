<?php
// ============================================
//  Model: Project
//  Represents a row in the `project` table
// ============================================
class Project {
    public int    $project_id;
    public string $project_name;
    public string $description;
    public float  $budget;
    public ?string $start_date;
    public ?string $end_date;
    public string $status;
    public ?int   $client_id;
    public string $created_at;

    // All valid status values
    public static function getStatuses(): array {
        return ['planning', 'active', 'on_hold', 'completed', 'cancelled'];
    }

    // Human-readable label
    public static function statusLabel(string $status): string {
        return match($status) {
            'planning'  => 'Planning',
            'active'    => 'Active',
            'on_hold'   => 'On Hold',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            default     => ucfirst($status),
        };
    }
}
