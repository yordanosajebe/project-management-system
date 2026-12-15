<?php
// ============================================
//  Model: Task
//  Represents a row in the `task` table
// ============================================
class Task {
    public int    $task_id;
    public string $task_name;
    public string $description;
    public ?string $deadline;
    public string $status;
    public int    $project_id;
    public ?int   $assigned_to;
    public string $created_at;

    public static function getStatuses(): array {
        return ['todo', 'in_progress', 'done'];
    }

    public static function statusLabel(string $status): string {
        return match($status) {
            'todo'        => 'To Do',
            'in_progress' => 'In Progress',
            'done'        => 'Done',
            default       => ucfirst($status),
        };
    }
}
