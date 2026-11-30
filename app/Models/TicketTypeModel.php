<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketTypeModel extends Model
{
    protected $table      = 'ticket_types';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function getByEvent(int $eventId): array
    {
        return $this->where('event_id', $eventId)
            ->orderBy('price', 'ASC')
            ->findAll();
    }
}