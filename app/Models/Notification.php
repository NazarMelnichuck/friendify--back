<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Notification extends Model
{
    use HasFactory, Notifiable;

    // Дозволені для масового заповнення атрибути
    protected $fillable = [
        'notifiable_id',
        'notifiable_type',
        'type',
        'data',
        'read_at',
    ];

    // Приведення типів полів
    protected $casts = [
        'data' => 'array',       // Автоматичне перетворення JSON на PHP-асоціативний масив
        'read_at' => 'datetime', // Перетворення поля `read_at` на Carbon-об'єкт
    ];

    /**
     * Відношення до моделі, яка отримує сповіщення.
     */
    public function notifiable()
    {
        return $this->morphTo();
    }

    /**
     * Маркування сповіщення як прочитане.
     */
    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }

    /**
     * Перевірка, чи сповіщення прочитане.
     */
    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }

    /**
     * Перевірка, чи сповіщення непрочитане.
     */
    public function isUnread(): bool
    {
        return is_null($this->read_at);
    }
}
