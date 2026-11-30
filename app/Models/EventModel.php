<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table      = 'events';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    // Event yang sudah terbit, beserta harga termurahnya
    public function getPublished(): array
    {
        return $this->select('events.*, MIN(ticket_types.price) AS price_from')
            ->join('ticket_types', 'ticket_types.event_id = events.id', 'left')
            ->where('events.status', 'published')
            ->groupBy('events.id')
            ->orderBy('events.starts_at', 'ASC')
            ->findAll();
    }

    // Satu event terbit berdasarkan slug, atau null kalau tidak ada
    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)
            ->where('status', 'published')
            ->first();
    }
}