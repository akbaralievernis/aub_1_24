<?php
declare(strict_types=1);

enum UserRole: string
{
    case Student = 'student';
    case Teacher = 'teacher';
    case Admin   = 'admin';

    public function label(): string
    {
        return match($this) {
            self::Student => 'Студент',
            self::Teacher => 'Преподаватель',
            self::Admin   => 'Администратор',
        };
    }

    public function isStaff(): bool
    {
        return match($this) {
            self::Student            => false,
            self::Teacher, self::Admin => true,
        };
    }

    public function redirectTarget(): string
    {
        return match($this) {
            self::Student            => 'dashboard.php',
            self::Teacher, self::Admin => 'teacher_dashboard.php',
        };
    }

    public function badgeColor(): string
    {
        return match($this) {
            self::Student => '#3b82f6',
            self::Teacher => '#8b5cf6',
            self::Admin   => '#e50914',
        };
    }

    public function badgeBg(): string
    {
        return match($this) {
            self::Student => 'rgba(59,130,246,0.1)',
            self::Teacher => 'rgba(139,92,246,0.1)',
            self::Admin   => 'rgba(229,9,20,0.1)',
        };
    }

    public function badge(): string
    {
        $label = $this->label();
        $color = $this->badgeColor();
        $bg    = $this->badgeBg();
        return "<span style=\"padding:5px 12px;border-radius:20px;font-size:12px;font-weight:700;color:{$color};background:{$bg}\">{$label}</span>";
    }
}
