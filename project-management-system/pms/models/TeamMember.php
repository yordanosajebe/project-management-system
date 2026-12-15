<?php
// ============================================
//  Model: TeamMember (Employee)
//  Represents a row in the `employee` table
// ============================================
class TeamMember {
    public int    $employee_id;
    public string $full_name;
    public string $email;
    public string $phone;
    public string $job_title;
    public string $role;
    public ?int   $dept_id;
    public ?int   $manager_id;
    public string $created_at;

    public static function getRoles(): array {
        return ['admin', 'manager', 'employee'];
    }
}
