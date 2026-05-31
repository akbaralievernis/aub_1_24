<?php
declare(strict_types=1);

enum ProjectStatus: string
{
    case Draft     = 'draft';
    case Submitted = 'submitted';
    case Reviewing = 'reviewing';
    case Approved  = 'approved';
    case Rejected  = 'rejected';

    public function label(): string
    {
        return match($this) {
            self::Draft     => '🖊 Черновик',
            self::Submitted => '📤 На проверке',
            self::Reviewing => '🔍 Проверяется',
            self::Approved  => '✅ Принято',
            self::Rejected  => '❌ Отклонено',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Draft     => '#6b7280',
            self::Submitted => '#f59e0b',
            self::Reviewing => '#3b82f6',
            self::Approved  => '#10b981',
            self::Rejected  => '#ef4444',
        };
    }

    public function bgColor(): string
    {
        return match($this) {
            self::Draft     => 'rgba(107,114,128,0.08)',
            self::Submitted => 'rgba(245,158,11,0.1)',
            self::Reviewing => 'rgba(59,130,246,0.1)',
            self::Approved  => 'rgba(16,185,129,0.1)',
            self::Rejected  => 'rgba(239,68,68,0.1)',
        };
    }

    public function badge(): string
    {
        $label = $this->label();
        $color = $this->color();
        $bg    = $this->bgColor();
        return "<span style=\"display:inline-flex;align-items:center;gap:4px;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:700;color:{$color};background:{$bg}\">{$label}</span>";
    }

    /** Create from DB string, with null-safe fallback */
    public static function fromDb(?string $value): self
    {
        return self::tryFrom($value ?? '') ?? self::Draft;
    }
}
